<?php

namespace Tests\Feature;

use App\Enums\Forum\ForumMedalCondition;
use App\Models\Forum\ForumBoard;
use App\Models\Forum\ForumGroup;
use App\Models\Forum\ForumMedal;
use App\Models\Forum\ForumNotification;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumRating;
use App\Models\Forum\ForumThread;
use App\Models\Forum\ForumUserMedal;
use App\Models\Shop\Customer;
use App\Support\Forum\ForumActor;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumModeration;
use App\Support\Forum\ForumPosting;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumRewards;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\ForumThreadInput;
use App\Support\Forum\Play\ForumMedals;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Once;
use Illuminate\Support\Str;
use Tests\ForumTestCase;

class ForumPlayTest extends ForumTestCase
{
    public function test_medals_are_granted_once_and_displayed(): void
    {
        $this->get('/forum/medals')->assertOk()->assertSee('初露锋芒', false)->assertDontSee('forum_play.', false);
        $this->get('/en/forum/medals')->assertOk()->assertSee('Rising Star', false)->assertDontSee('forum_play.', false);

        $user = $this->member('medalist');
        ForumRewards::awardExp($user->id, 120, ForumRewards::ADJUST, 'test-medal');
        $medal = ForumMedal::query()->where('name', '初露锋芒')->firstOrFail();
        $this->assertDatabaseHas('forum_user_medals', ['medal_id' => $medal->id, 'customer_id' => $user->id]);

        ForumMedals::evaluate($user->id);
        $this->assertSame(1, ForumUserMedal::query()->where('customer_id', $user->id)->count());
        $this->assertSame(1, ForumNotification::query()->where(['customer_id' => $user->id, 'type' => 'medal'])->count());

        $thread = $this->thread($user, '勋章展示');
        $this->login($user);
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertSee('jf-forum-medal--bronze', false)->assertDontSee('forum_play.', false);
        $this->get('/forum/u/'.$user->id)->assertOk()->assertSee('初露锋芒', false)->assertDontSee('forum_play.', false);
        $this->get('/forum/medals')->assertOk()->assertSee('已获得', false);

        $holding = ForumUserMedal::query()->where(['medal_id' => $medal->id, 'customer_id' => $user->id])->firstOrFail();
        ForumMedals::revoke($holding, 1);
        ForumMedals::evaluate($user->id);
        $this->assertNotNull($holding->fresh()->revoked_at);
        $this->assertFalse(ForumMedals::forUsers([$user->id])[$user->id]->contains('id', $medal->id));
    }

    public function test_medal_switch_and_batch_loading(): void
    {
        $thread = ForumThread::query()->where('is_digest', true)->firstOrFail();
        $queries = 0;
        DB::listen(function ($query) use (&$queries): void {
            if (str_contains($query->sql, 'from "forum_user_medals"')) {
                $queries++;
            }
        });
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertSee('jf-forum-medals', false);
        $this->assertSame(1, $queries);

        ForumSettings::save(['medals_enabled' => false]);
        $user = $this->member('nomedal');
        ForumRewards::awardExp($user->id, 500, ForumRewards::ADJUST, 'off');
        $this->assertDatabaseMissing('forum_user_medals', ['customer_id' => $user->id]);
        $this->get('/forum/medals')->assertNotFound();
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertDontSee('jf-forum-medals', false);
    }

    public function test_digest_medal_condition(): void
    {
        $user = $this->member('digester');
        $thread = $this->thread($user, '精华勋章');
        ForumModeration::applyToThread($thread, ForumModeration::DIGEST, new ForumActor(adminId: 1));
        $medal = ForumMedal::query()->where('condition', ForumMedalCondition::Digests->value)->firstOrFail();
        $this->assertDatabaseHas('forum_user_medals', ['medal_id' => $medal->id, 'customer_id' => $user->id]);
    }

    public function test_rating_transfers_credits_once(): void
    {
        $author = $this->member('rated');
        $rater = $this->rich('rater', 50);
        $thread = $this->thread($author, '评分主题');
        $post = $thread->firstPost;
        $before = ForumRewards::balance($author->id);

        $this->login($rater);
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertSee('jf-forum-rate', false);
        $this->post('/forum/p/'.$post->id.'/rate', ['score' => 5, 'reason' => '<b>好文</b>'])->assertSessionHasNoErrors();

        $this->assertSame(45, ForumRewards::balance($rater->id));
        $this->assertSame($before + 5, ForumRewards::balance($author->id));
        $post->refresh();
        $this->assertSame(5, $post->rating_total);
        $this->assertSame(1, $post->rating_count);
        $this->assertTrue(ForumNotification::query()->where(['customer_id' => $author->id, 'type' => 'rated'])->exists());

        $this->post('/forum/p/'.$post->id.'/rate', ['score' => 5])->assertSessionHasErrors('forum');
        $this->assertSame(1, ForumRating::query()->count());
        $this->assertSame(45, ForumRewards::balance($rater->id));

        $this->get('/forum/t/'.$thread->id)->assertOk()
            ->assertSee('jf-forum-ratings', false)
            ->assertSee('&lt;b&gt;好文&lt;/b&gt;', false)
            ->assertSee('已评分', false)
            ->assertDontSee('forum_play.', false);
    }

    public function test_rating_limits_and_permissions(): void
    {
        $author = $this->rich('author', 20);
        $rater = $this->rich('rater2', 30);
        $first = $this->thread($author, '评分一')->firstPost;
        $second = $this->thread($author, '评分二')->firstPost;

        $this->post('/forum/p/'.$first->id.'/rate', ['score' => 1])->assertRedirect();
        $this->assertSame(0, ForumRating::query()->count());

        $this->login($author)->post('/forum/p/'.$first->id.'/rate', ['score' => 1])->assertSessionHasErrors('forum');

        $this->login($rater);
        $this->post('/forum/p/'.$first->id.'/rate', ['score' => 0])->assertSessionHasErrors('score');
        $this->post('/forum/p/'.$first->id.'/rate', ['score' => 11])->assertSessionHasErrors('forum');

        ForumSettings::save(['rating_min_exp' => 100]);
        $this->login($rater)->post('/forum/p/'.$first->id.'/rate', ['score' => 1])->assertSessionHasErrors('forum');

        ForumSettings::save(['rating_min_exp' => 0]);
        ForumGroup::query()->update(['can_rate' => false]);
        $this->login($rater)->post('/forum/p/'.$first->id.'/rate', ['score' => 1])->assertSessionHasErrors('forum');
        ForumGroup::query()->update(['can_rate' => true]);

        $poor = $this->member('poor');
        $this->login($poor)->post('/forum/p/'.$first->id.'/rate', ['score' => 1])->assertSessionHasErrors('forum_credits');
        $this->assertSame(0, ForumRating::query()->count());
        $this->assertSame(0, $first->fresh()->rating_count);

        ForumSettings::save(['rating_daily_limit' => 1]);
        $this->login($rater)->post('/forum/p/'.$first->id.'/rate', ['score' => 1])->assertSessionHasNoErrors();
        $this->post('/forum/p/'.$second->id.'/rate', ['score' => 1])->assertSessionHasErrors('forum');

        ForumSettings::save(['rating_enabled' => false, 'rating_daily_limit' => 10]);
        $this->login($rater)->post('/forum/p/'.$second->id.'/rate', ['score' => 1])->assertSessionHasErrors('forum');

        ForumSettings::save(['rating_enabled' => true]);
        $paid = ForumThread::query()->where('price', '>', 0)->firstOrFail();
        $this->login($rater)->post('/forum/p/'.$paid->firstPost->id.'/rate', ['score' => 1])->assertNotFound();
    }

    public function test_bounty_hold_and_accept(): void
    {
        $owner = $this->rich('owner', 100);
        $helper = $this->member('helper');
        $board = ForumBoard::query()->where('slug', 'lounge')->firstOrFail();

        $this->login($owner);
        $this->get('/forum/new')->assertOk()->assertSee('name="bounty"', false)->assertDontSee('forum_play.', false);
        $this->post('/forum/new', ['board_id' => $board->id, 'title' => '超额悬赏', 'body' => 'x', 'bounty' => 501])->assertSessionHasErrors('bounty');
        $this->post('/forum/new', ['board_id' => $board->id, 'title' => '余额不足', 'body' => 'x', 'bounty' => 200])->assertSessionHasErrors('forum_credits');
        $this->assertDatabaseMissing('forum_threads', ['title' => '余额不足']);

        $this->post('/forum/new', ['board_id' => $board->id, 'title' => '悬赏求助', 'body' => '怎么做', 'bounty' => 40])->assertSessionHasNoErrors();
        $thread = ForumThread::query()->where('title', '悬赏求助')->firstOrFail();
        $this->assertSame(40, $thread->bounty);
        $this->assertSame(70, ForumRewards::balance($owner->id));

        $this->get('/forum/edit/'.$thread->id)->assertOk()->assertDontSee('name="bounty"', false);
        $this->post('/forum/edit/'.$thread->id, ['title' => '悬赏求助', 'body' => '怎么做呢', 'bounty' => 10])->assertSessionHasNoErrors();
        $this->assertSame(40, $thread->fresh()->bounty);

        $own = $this->reply($owner, $thread, '自己补充');
        $answer = $this->reply($helper, $thread, '这样做');
        $helperBefore = ForumRewards::balance($helper->id);

        $this->get('/forum/guide?tab=bounty')->assertOk()->assertSee('悬赏求助', false);
        $this->login($helper)->post('/forum/p/'.$answer->id.'/bounty')->assertSessionHasErrors('forum');
        $this->post('/forum/t/'.$thread->id.'/bounty/cancel')->assertSessionHasErrors('forum');

        $this->login($owner);
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertSee('采纳为最佳答案', false)->assertDontSee('forum_play.', false);
        $this->post('/forum/p/'.$own->id.'/bounty')->assertSessionHasErrors('forum');
        $this->post('/forum/p/'.$answer->id.'/bounty')->assertSessionHasNoErrors();
        $this->post('/forum/p/'.$answer->id.'/bounty')->assertSessionHasErrors('forum');
        $this->post('/forum/t/'.$thread->id.'/bounty/cancel')->assertSessionHasErrors('forum');

        $thread->refresh();
        $this->assertSame($answer->id, (int) $thread->bounty_post_id);
        $this->assertNotNull($thread->bounty_closed_at);
        $this->assertSame($helperBefore + 40, ForumRewards::balance($helper->id));
        $this->assertTrue(ForumNotification::query()->where(['customer_id' => $helper->id, 'type' => 'bounty'])->exists());
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertSee('最佳答案', false)->assertDontSee('forum_play.', false);
    }

    public function test_bounty_refunds_once(): void
    {
        $owner = $this->rich('refunder', 100);
        $board = ForumBoard::query()->where('slug', 'lounge')->firstOrFail();
        $this->login($owner);

        $this->post('/forum/new', ['board_id' => $board->id, 'title' => '取消悬赏', 'body' => 'x', 'bounty' => 20]);
        $cancel = ForumThread::query()->where('title', '取消悬赏')->firstOrFail();
        $held = ForumRewards::balance($owner->id);
        $this->post('/forum/t/'.$cancel->id.'/bounty/cancel')->assertSessionHasNoErrors();
        $this->post('/forum/t/'.$cancel->id.'/bounty/cancel')->assertSessionHasErrors('forum');
        $this->assertSame($held + 20, ForumRewards::balance($owner->id));

        $this->login($owner)->post('/forum/new', ['board_id' => $board->id, 'title' => '驳回悬赏', 'body' => 'x', 'bounty' => 30]);
        $rejected = ForumThread::query()->where('title', '驳回悬赏')->firstOrFail();
        $held = ForumRewards::balance($owner->id);
        $admin = new ForumActor(adminId: 1);
        ForumModeration::applyToThread($rejected, ForumModeration::REJECT, $admin);
        $this->assertSame($held + 30, ForumRewards::balance($owner->id));
        $this->assertNotNull($rejected->fresh()->bounty_closed_at);
        ForumModeration::applyToThread($rejected, ForumModeration::DELETE, $admin);
        $this->assertSame(1, DB::table('forum_credit_logs')->where('source_key', 'bounty:'.$rejected->id.':refund')->count());

        ForumSettings::save(['bounty_enabled' => false]);
        $this->login($owner)->post('/forum/new', ['board_id' => $board->id, 'title' => '关闭悬赏', 'body' => 'x', 'bounty' => 5])->assertSessionHasErrors('forum');
        $this->assertDatabaseMissing('forum_threads', ['title' => '关闭悬赏']);
    }

    private function rich(string $name, int $credit): Customer
    {
        $customer = $this->member($name);
        ForumRewards::changeCredit($customer->id, $credit, ForumRewards::ADJUST, 'test:'.Str::uuid());

        return $customer->fresh();
    }

    private function thread(Customer $author, string $title): ForumThread
    {
        Once::flush();
        $profile = ForumProfile::query()->with('group')->where('customer_id', $author->id)->firstOrFail();

        return ForumPosting::createThread($profile, ForumBoards::findBySlug('lounge'), new ForumThreadInput(title: $title, body: '正文内容'));
    }

    private function reply(Customer $author, ForumThread $thread, string $body): ForumPost
    {
        Once::flush();

        return ForumPosting::reply(ForumProfiles::for($author->fresh()), $thread->fresh(), $body);
    }
}
