<?php

namespace Tests\Feature;

use App\Models\Forum\ForumBoard;
use App\Models\Forum\ForumCreditLog;
use App\Models\Forum\ForumGroup;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumFeed;
use App\Support\Forum\ForumModeration;
use App\Support\Forum\ForumNotifier;
use App\Support\Forum\ForumPosting;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumRewards;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\ForumThreadInput;
use Illuminate\Support\Once;
use Illuminate\Validation\ValidationException;
use Tests\ForumTestCase;

class ForumHardeningTest extends ForumTestCase
{
    public function test_duplicate_posts_and_stale_state_are_rejected(): void
    {
        $board = ForumBoard::query()->where('slug', 'lounge')->firstOrFail();
        $author = $this->member('dupuser');
        $this->login($author);

        $payload = ['board_id' => $board->id, 'title' => '重复提交主题', 'body' => '正文'];
        $this->post('/forum/new', $payload)->assertSessionHasNoErrors();
        $this->post('/forum/new', $payload)->assertSessionHasErrors('forum');
        $this->assertSame(1, ForumThread::query()->where('title', '重复提交主题')->count());

        $thread = ForumThread::query()->where('title', '重复提交主题')->firstOrFail();
        $this->post('/forum/t/'.$thread->id.'/reply', ['body' => '同一条回复'])->assertSessionHasNoErrors();
        $this->post('/forum/t/'.$thread->id.'/reply', ['body' => '同一条回复'])->assertSessionHasErrors('forum');
        $this->assertSame(1, (int) $thread->fresh()->reply_count);

        $stale = $thread->fresh();
        ForumThread::query()->whereKey($thread->id)->update(['is_closed' => true]);
        $this->assertDenied(fn () => ForumPosting::reply(ForumProfiles::for($author->fresh()), $stale, '关闭后的回复'));

        $reply = ForumPost::query()->where('thread_id', $thread->id)->where('is_first', false)->firstOrFail();
        ForumThread::query()->whereKey($thread->id)->update(['is_closed' => false]);
        $reply->load('thread');
        ForumPost::query()->whereKey($reply->id)->update(['status' => ForumThread::DELETED]);
        $this->assertDenied(fn () => ForumPosting::editReply(ForumProfiles::for($author->fresh()), $reply, '复活'));
        $this->assertSame(ForumThread::DELETED, $reply->fresh()->status);
    }

    public function test_daily_limit_is_rechecked_under_lock(): void
    {
        $board = ForumBoard::query()->where('slug', 'lounge')->firstOrFail();
        $author = $this->member('limited');
        ForumGroup::query()->update(['daily_thread_limit' => 1]);
        $stale = ForumProfiles::for($author->fresh());
        ForumPosting::createThread($stale, $board, new ForumThreadInput(title: '第一帖', body: '一'));
        $this->assertDenied(fn () => ForumPosting::createThread($stale, $board, new ForumThreadInput(title: '第二帖', body: '二')));
        $this->assertSame(1, ForumThread::query()->where('customer_id', $author->id)->count());
    }

    public function test_credit_transfer_is_idempotent_and_rolls_back(): void
    {
        $from = $this->member('payer');
        $to = $this->member('payee');
        ForumRewards::changeCredit($from->id, 50, ForumRewards::ADJUST, 'seed:payer');

        $this->assertTrue(ForumRewards::transfer($from->id, $to->id, 30, ForumRewards::RATE, 'rate:1', 20));
        $this->assertFalse(ForumRewards::transfer($from->id, $to->id, 30, ForumRewards::RATE, 'rate:1', 20));
        $this->assertSame(20, ForumRewards::balance($from->id));
        $this->assertSame(20, ForumRewards::balance($to->id));

        $this->assertDenied(fn () => ForumRewards::transfer($from->id, $to->id, 100, ForumRewards::RATE, 'rate:2'));
        $this->assertSame(20, ForumRewards::balance($from->id));
        $this->assertSame(20, ForumRewards::balance($to->id));
        $this->assertFalse(ForumCreditLog::query()->where('source_key', 'like', 'rate:2%')->exists());
    }

    public function test_profile_text_and_moderation_guards(): void
    {
        $this->post('/register', [
            'name' => '某人',
            'username' => '违禁示例词',
            'email' => 'bad@example.com',
            'password' => 'Shop@1234',
        ])->assertSessionHasErrors('forum');
        $this->assertDatabaseMissing('customers', ['email' => 'bad@example.com']);

        $user = $this->member('signer');
        $this->login($user);
        $this->post('/account/profile', ['name' => 'signer', 'signature' => '签名违禁示例词'])->assertSessionHasNoErrors();
        $this->assertStringNotContainsString('违禁示例词', (string) ForumProfile::query()->where('customer_id', $user->id)->value('signature'));

        $moderator = $this->demo('linxi');
        ForumProfile::query()->where('customer_id', $moderator->id)->update(['status' => ForumProfile::MUTED]);
        $profile = ForumProfiles::for($moderator->fresh());
        $thread = ForumThread::query()->where('board_id', ForumBoard::query()->where('slug', 'lounge')->value('id'))->firstOrFail();
        $this->assertDenied(fn () => ForumModeration::moderateThread($profile, $thread, ForumModeration::CLOSE));
        $this->assertDenied(fn () => ForumProfiles::updateSignature($profile, '新签名'));
    }

    public function test_restricted_content_does_not_leak_through_side_channels(): void
    {
        $board = ForumBoard::query()->where('slug', 'lounge')->firstOrFail();
        $author = $this->member('writer');
        $thread = ForumPosting::createThread(ForumProfiles::for($author), $board, new ForumThreadInput(title: '受限主题', body: 'HIDDENEXCERPT'));
        $thread->forceFill(['read_exp' => 500])->save();

        $this->get('/forum/t/'.$thread->id)->assertOk()->assertDontSee('HIDDENEXCERPT', false);
        $this->assertSame(0, ForumFeed::search(null, 'HIDDENEXCERPT')->count());

        $reader = $this->member('watcher');
        ForumNotifier::send($reader->id, ForumNotifier::MENTION, $author->id, $thread->id);
        $club = ForumBoard::query()->where('slug', 'club')->firstOrFail();
        $club->forceFill(['is_visible' => false])->save();
        $thread->forceFill(['board_id' => $club->id])->save();
        $this->login($reader);
        $this->get('/forum/my/notifications')->assertOk()->assertDontSee('受限主题', false);
    }

    public function test_view_count_and_settings_bounds(): void
    {
        $thread = ForumThread::query()->published()->where('price', 0)->firstOrFail();
        $before = (int) $thread->view_count;
        $this->get('/forum/t/'.$thread->id)->assertOk();
        Once::flush();
        $this->get('/forum/t/'.$thread->id)->assertOk();
        $this->assertSame($before + 1, (int) $thread->fresh()->view_count);

        ForumSettings::save(['mention_limit' => 9999, 'tag_limit' => ['x'], 'code_refund_policy' => 'bogus']);
        $this->assertSame(20, ForumSettings::int('mention_limit'));
        $this->assertSame(ForumSettings::DEFAULTS['tag_limit'], ForumSettings::int('tag_limit'));
        $this->assertSame(ForumSettings::CODE_VOID, ForumSettings::string('code_refund_policy'));
    }

    private function assertDenied(callable $callback): void
    {
        try {
            $callback();
        } catch (ValidationException) {
            $this->addToAssertionCount(1);

            return;
        }
        $this->fail('Expected the operation to be rejected.');
    }
}
