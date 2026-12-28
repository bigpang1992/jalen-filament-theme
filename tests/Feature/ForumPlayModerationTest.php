<?php

namespace Tests\Feature;

use App\Models\Forum\ForumBoard;
use App\Models\Forum\ForumModerationLog;
use App\Models\Forum\ForumModerator;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Models\Forum\ForumThreadPurchase;
use App\Models\Shop\Customer;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumModeration;
use App\Support\Forum\ForumPosting;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\ForumThreadInput;
use Illuminate\Support\Once;
use Tests\ForumTestCase;

class ForumPlayModerationTest extends ForumTestCase
{
    public function test_trash_restore_and_purge(): void
    {
        $author = $this->member('trashed');
        $replier = $this->member('replier');
        $thread = $this->thread($author, '回收主题');
        $reply = ForumPosting::reply($this->profile($replier), $thread, '回收回复');
        $board = ForumBoard::query()->where('slug', 'lounge')->firstOrFail();
        $boardThreads = $board->thread_count;
        $boardPosts = $board->post_count;

        ForumModeration::delete($reply);
        ForumModeration::delete($thread->firstPost);

        $this->login($author)->get('/forum/moderate/trash')->assertForbidden();
        $this->post('/forum/moderate/trash/'.$reply->id, ['action' => 'restore'])->assertSessionHasErrors('forum');

        $mod = $this->demo('linxi');
        $this->login($mod);
        $this->get('/forum/moderate/trash')->assertOk()->assertSee('回收主题', false)->assertDontSee('forum_play.', false);
        $this->get('/forum/moderate/trash?tab=replies')->assertOk()->assertSee('回收回复', false);

        $this->post('/forum/moderate/trash/'.$reply->id, ['action' => 'restore'])->assertSessionHasNoErrors();
        $this->post('/forum/moderate/trash/'.$thread->firstPost->id, ['action' => 'restore'])->assertSessionHasNoErrors();
        $this->post('/forum/moderate/trash/'.$thread->firstPost->id, ['action' => 'restore'])->assertSessionHasErrors('forum');

        $thread->refresh();
        $board->refresh();
        $this->assertSame(ForumThread::PUBLISHED, $thread->status);
        $this->assertSame(1, $thread->reply_count);
        $this->assertSame($boardThreads, $board->thread_count);
        $this->assertSame($boardPosts, $board->post_count);
        $this->assertSame(1, $this->profile($author)->thread_count);
        $this->assertSame(1, $this->profile($replier)->reply_count);
        $this->assertSame(2, ForumModerationLog::query()->where('action', 'restore')->count());
        $this->get('/forum/moderate')->assertOk()->assertSee('恢复', false)->assertDontSee('front.forum.', false);

        ForumModeration::delete($thread->firstPost);
        $firstId = $thread->firstPost->id;
        $this->post('/forum/moderate/trash/'.$firstId, ['action' => 'purge'])->assertSessionHasErrors('confirm');
        $this->post('/forum/moderate/trash/'.$firstId, ['action' => 'purge', 'confirm' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('forum_threads', ['id' => $thread->id]);
        $this->assertSame(0, $this->profile($replier)->reply_count);
    }

    public function test_paid_thread_with_purchases_cannot_be_purged(): void
    {
        $paid = ForumThread::query()->where('price', '>', 0)->firstOrFail();
        ForumThreadPurchase::query()->create(['thread_id' => $paid->id, 'customer_id' => $this->member('payer')->id, 'author_id' => $paid->customer_id, 'amount' => 9.9]);
        ForumModeration::delete($paid->firstPost);

        $this->login($this->demo('linxi'))
            ->post('/forum/moderate/trash/'.$paid->firstPost->id, ['action' => 'purge', 'confirm' => 1])
            ->assertSessionHasErrors('forum');
        $this->assertDatabaseHas('forum_threads', ['id' => $paid->id]);
    }

    public function test_bulk_moderation_checks_each_item(): void
    {
        $author = $this->member('bulker');
        $one = $this->thread($author, '批量一');
        $two = $this->thread($author, '批量二');
        $other = $this->thread($author, '别的版块', 'guides');

        $this->login($author)->get('/forum/b/lounge')->assertOk()->assertDontSee('id="jf-forum-bulk"', false);
        $this->post('/forum/moderate/bulk', ['ids' => [$one->id], 'action' => 'sticky'])->assertForbidden();

        $mod = $this->member('loungemod');
        $lounge = ForumBoard::query()->where('slug', 'lounge')->firstOrFail();
        ForumModerator::query()->create(['board_id' => $lounge->id, 'customer_id' => $mod->id]);
        $this->login($mod);
        $this->get('/forum/b/lounge')->assertOk()->assertSee('id="jf-forum-bulk"', false)->assertDontSee('forum_play.', false);

        $this->post('/forum/moderate/bulk', ['ids' => [$one->id, $other->id], 'action' => 'sticky'])->assertSessionHasErrors('forum');
        $this->assertFalse($one->fresh()->is_sticky);
        $this->post('/forum/moderate/bulk', ['ids' => range(1, 51), 'action' => 'sticky'])->assertSessionHasErrors('ids');
        $this->post('/forum/moderate/bulk', ['action' => 'sticky'])->assertSessionHasErrors('ids');
        $this->post('/forum/moderate/bulk', ['ids' => [$one->id], 'action' => 'move', 'target_board_id' => $other->board_id])->assertSessionHasErrors('forum');

        $this->post('/forum/moderate/bulk', ['ids' => [$one->id, $two->id], 'action' => 'digest', 'reason' => '好'])->assertSessionHasNoErrors();
        $this->assertTrue($one->fresh()->is_digest && $two->fresh()->is_digest);

        $this->login($this->demo('linxi'));
        $this->post('/forum/moderate/bulk', ['ids' => [$one->id], 'action' => 'move', 'target_board_id' => $other->board_id])->assertSessionHasNoErrors();
        $this->assertSame($other->board_id, $one->fresh()->board_id);
        $this->post('/forum/moderate/bulk', ['ids' => [$two->id], 'action' => 'delete'])->assertSessionHasNoErrors();
        $this->assertSame(ForumThread::DELETED, $two->fresh()->status);
    }

    public function test_bulk_review(): void
    {
        ForumSettings::save(['review_mode' => ForumSettings::REVIEW_THREADS]);
        $author = $this->member('pending');
        $a = $this->thread($author, '待审甲');
        $b = $this->thread($author, '待审乙');
        $c = $this->thread($author, '待审丙');

        $this->login($author)->post('/forum/moderate/review', ['ids' => [$a->firstPost->id], 'action' => 'approve'])->assertForbidden();

        $this->login($this->demo('linxi'));
        $this->get('/forum/moderate')->assertOk()->assertSee('id="jf-forum-review"', false)->assertDontSee('forum_play.', false);
        $this->post('/forum/moderate/review', ['ids' => [$a->firstPost->id, $b->firstPost->id], 'action' => 'approve'])->assertSessionHasNoErrors();
        $this->post('/forum/moderate/review', ['ids' => [$a->firstPost->id], 'action' => 'reject'])->assertSessionHasErrors('forum');
        $this->post('/forum/moderate/review', ['ids' => [$c->firstPost->id], 'action' => 'reject'])->assertSessionHasNoErrors();

        $this->assertSame(ForumThread::PUBLISHED, $a->fresh()->status);
        $this->assertSame(ForumThread::PUBLISHED, $b->fresh()->status);
        $this->assertSame(ForumThread::REJECTED, $c->fresh()->status);
        $this->assertSame(ForumThread::REJECTED, ForumPost::query()->find($c->firstPost->id)->status);
    }

    public function test_guide_tabs(): void
    {
        $this->get('/forum')->assertOk()->assertSee('jf-forum-guidebox', false)->assertDontSee('forum_play.', false);
        foreach (['latest', 'new', 'hot', 'digest', 'bounty', 'bogus'] as $tab) {
            $this->get('/forum/guide?tab='.$tab)->assertOk()->assertDontSee('forum_play.', false);
        }
        $digest = ForumThread::query()->where('is_digest', true)->firstOrFail();
        $plain = ForumThread::query()->where('is_digest', false)->firstOrFail();
        $this->get('/forum/guide?tab=digest')->assertSee($digest->title, false)->assertDontSee($plain->title, false);
        $this->get('/forum/guide?tab[]=x')->assertOk();
    }

    public function test_search_filters(): void
    {
        $author = $this->member('searcher');
        $thread = $this->thread($author, '搜索样例标题', 'lounge', '独特摘要词');
        $lounge = ForumBoard::query()->where('slug', 'lounge')->firstOrFail();
        $guides = ForumBoard::query()->where('slug', 'guides')->firstOrFail();
        $q = urlencode('独特摘要词');

        $this->get('/search?q='.$q)->assertOk()->assertSee('搜索样例标题', false)->assertDontSee('forum_play.', false);
        $this->get('/search?q='.$q.'&title_only=1')->assertOk()->assertDontSee('搜索样例标题', false);
        $this->get('/search?q='.$q.'&board='.$guides->id)->assertOk()->assertDontSee('搜索样例标题', false);
        $this->get('/search?q='.$q.'&board='.$lounge->id.'&author=searcher&range=day&sort=hot')->assertOk()->assertSee('搜索样例标题', false);
        $this->get('/search?q='.$q.'&author=linxi')->assertOk()->assertDontSee('搜索样例标题', false);
        $this->get('/search?q='.$q.'&digest=1')->assertOk()->assertDontSee('搜索样例标题', false);
        $this->get('/search?author=searcher')->assertOk()->assertSee('搜索样例标题', false);

        ForumThread::query()->whereKey($thread->id)->update(['created_at' => now()->subDays(40)]);
        $this->get('/search?q='.$q.'&range=month')->assertOk()->assertDontSee('搜索样例标题', false);
        $this->get('/search?q='.$q.'&range=year')->assertOk()->assertSee('搜索样例标题', false);

        $this->get('/search?q='.$q.'&board[]=1&sort=id;drop&range=x&author[]=y')->assertOk()->assertSee('搜索样例标题', false);
    }

    private function profile(Customer $customer): ForumProfile
    {
        return ForumProfile::query()->with('group')->where('customer_id', $customer->id)->firstOrFail();
    }

    private function thread(Customer $author, string $title, string $board = 'lounge', string $body = '正文内容'): ForumThread
    {
        Once::flush();

        return ForumPosting::createThread($this->profile($author), ForumBoards::findBySlug($board), new ForumThreadInput(title: $title, body: $body));
    }
}
