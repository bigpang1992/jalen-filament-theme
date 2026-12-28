<?php

namespace Tests\Feature;

use App\Models\Forum\ForumDraft;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumPostRevision;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumTag;
use App\Models\Forum\ForumThread;
use App\Models\Shop\Customer;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumContent;
use App\Support\Forum\ForumFeed;
use App\Support\Forum\ForumSettings;
use Tests\ForumTestCase;

class ForumContentTest extends ForumTestCase
{
    public function test_draft_lifecycle_and_ownership(): void
    {
        $author = $this->member('drafter');
        $other = $this->member('snoop');
        $board = ForumBoards::findBySlug('lounge');

        $this->login($author);
        $this->get('/forum/new')->assertOk()->assertSee('formnovalidate', false);
        $this->post('/forum/drafts', ['board_id' => $board->id])->assertSessionHasErrors('forum');
        $this->post('/forum/drafts', ['board_id' => $board->id, 'title' => '草稿标题', 'body' => '草稿正文', 'tags' => '草稿标签'])->assertSessionHasNoErrors();
        $draft = ForumDraft::query()->where('customer_id', $author->id)->firstOrFail();

        $this->get('/forum/my/drafts')->assertOk()->assertSee('草稿标题')->assertDontSee('forum_content.', false);
        $this->get('/forum/new?draft='.$draft->id)->assertOk()
            ->assertSee('草稿标题')->assertSee('草稿正文')->assertSee('草稿标签')
            ->assertViewHas('board', fn ($b) => (int) $b->id === (int) $board->id);

        $this->post('/forum/drafts', ['draft_id' => $draft->id, 'board_id' => $board->id, 'title' => '更新草稿', 'body' => '新正文'])->assertSessionHasNoErrors();
        $this->assertSame('更新草稿', $draft->fresh()->title);

        $this->login($other);
        $this->get('/forum/new?draft='.$draft->id)->assertNotFound();
        $this->post('/forum/drafts', ['draft_id' => $draft->id, 'title' => '篡改'])->assertNotFound();
        $this->post('/forum/drafts/'.$draft->id.'/delete')->assertNotFound();
        $this->post('/forum/new', ['board_id' => $board->id, 'title' => '冒用草稿', 'body' => 'x', 'draft_id' => $draft->id])->assertSessionHasErrors('forum');
        $this->assertNotNull($draft->fresh());

        $this->login($author);
        $payload = ['board_id' => $board->id, 'title' => '发布草稿', 'body' => '新正文', 'draft_id' => $draft->id];
        $this->post('/forum/new', $payload)->assertSessionHasNoErrors();
        $this->assertNull($draft->fresh());
        $this->post('/forum/new', [...$payload, 'title' => '再次发布'])->assertSessionHasErrors('forum');
    }

    public function test_draft_limit_and_delete(): void
    {
        ForumSettings::save(['draft_limit' => 1]);
        $author = $this->member('draftlimit');
        $this->login($author);
        $this->post('/forum/drafts', ['body' => '只有正文'])->assertSessionHasNoErrors();
        $this->post('/forum/drafts', ['body' => '第二份'])->assertSessionHasErrors('forum');
        $draft = ForumDraft::query()->where('customer_id', $author->id)->firstOrFail();
        $this->post('/forum/drafts/'.$draft->id.'/delete')->assertRedirect(route('front.forum.my.drafts'));
        $this->assertNull($draft->fresh());
    }

    public function test_tags(): void
    {
        $this->get('/forum/tags')->assertOk()->assertSee('桌面好物')->assertDontSee('forum_content.', false);
        $this->get('/forum')->assertOk()->assertSee(__('forum_content.hot_tags'))->assertDontSee('forum_content.', false);

        $author = $this->member('tagger');
        $this->login($author);
        $thread = $this->thread(['tags' => '测试甲, 测试乙，测试甲']);
        $a = ForumTag::query()->where('name', '测试甲')->firstOrFail();
        $b = ForumTag::query()->where('name', '测试乙')->firstOrFail();
        $this->assertSame(1, $a->thread_count);
        $this->assertSame(2, $thread->tags()->count());

        $this->get('/forum/t/'.$thread->id)->assertOk()->assertSee('#测试甲');
        $this->get('/forum/tags/'.$a->id)->assertOk()->assertSee($thread->title)->assertDontSee('forum_content.', false);

        $this->post('/forum/edit/'.$thread->id, ['title' => $thread->title, 'body' => '改', 'tags' => '测试乙'])->assertSessionHasNoErrors();
        $this->assertSame(0, $a->fresh()->thread_count);
        $this->assertSame(1, $b->fresh()->thread_count);

        $this->post('/forum/edit/'.$thread->id, ['title' => $thread->title, 'body' => '改二'])->assertSessionHasNoErrors();
        $this->assertSame(1, $thread->tags()->count());

        $this->post('/forum/edit/'.$thread->id, ['title' => $thread->title, 'body' => 'x', 'tags' => '1,2,3,4,5,6'])->assertSessionHasErrors('forum');

        $b->forceFill(['is_active' => false])->save();
        $this->get('/forum/tags/'.$b->id)->assertNotFound();
        $this->post('/forum/edit/'.$thread->id, ['title' => $thread->title, 'body' => 'x', 'tags' => '测试乙'])->assertSessionHasErrors('forum');
    }

    public function test_tag_list_respects_visibility(): void
    {
        $club = ForumThread::query()->where('board_id', ForumBoards::findBySlug('club')->id)->firstOrFail();
        $tag = ForumTag::query()->create(['name' => '私密标签', 'thread_count' => 1, 'is_active' => true]);
        $club->tags()->attach($tag->id);

        $this->get('/forum/tags')->assertOk()->assertDontSee('私密标签');
        $this->get('/forum/tags/'.$tag->id)->assertNotFound()->assertDontSee('私密标签')->assertDontSee($club->title);
    }

    public function test_hidden_content(): void
    {
        $author = $this->member('hider');
        $reader = $this->member('peeker');
        $this->login($author);
        $thread = $this->thread(['body' => "公开内容\n\n[hide]秘密甲[/hide]\n\n结尾\n\n[hide]秘密乙"]);

        $this->assertStringNotContainsString('秘密', (string) $thread->excerpt);
        $this->assertSame(0, ForumFeed::search(null, '秘密甲')->count());
        $this->assertStringNotContainsString('秘密', ForumContent::plain($thread->firstPost->body, 500));
        $this->assertStringNotContainsString('秘密', ForumContent::render($thread->firstPost->body));
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertSee('秘密甲')->assertSee('秘密乙');

        $this->login($reader);
        $this->get('/forum/t/'.$thread->id)->assertOk()
            ->assertSee('公开内容')->assertSee(__('forum_content.hidden_locked'))
            ->assertDontSee('秘密甲')->assertDontSee('秘密乙');

        $this->post('/forum/t/'.$thread->id.'/reply', ['body' => '我来回复', 'quote_id' => $thread->firstPost->id])->assertSessionHasNoErrors();
        $this->login($reader);
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertSee('秘密甲')->assertSee('秘密乙');

        auth('shop')->logout();
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertDontSee('秘密甲')->assertDontSee('秘密乙');

        ForumSettings::save(['hide_enabled' => false]);
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertDontSee('秘密甲');
        $this->login($author);
        $this->post('/forum/new', ['board_id' => $thread->board_id, 'title' => '关闭后', 'body' => '[hide]x[/hide]'])->assertSessionHasErrors('forum');
    }

    public function test_preview_never_leaks_hidden_content(): void
    {
        $author = $this->member('previewer');
        $this->login($author);
        $thread = $this->thread(['price' => 5, 'preview' => '免费部分[hide]预览秘密[/hide]']);
        $this->assertSame('免费部分', $thread->preview);

        $thread->forceFill(['preview' => '旧预览[hide]遗留秘密[/hide]'])->save();
        auth('shop')->logout();
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertSee('旧预览')->assertDontSee('遗留秘密');

        $this->login($author);
        $this->post('/forum/new', ['board_id' => $thread->board_id, 'title' => '空预览', 'body' => 'x', 'price' => 5, 'preview' => '[hide]y[/hide]'])->assertSessionHasErrors('forum');
    }

    public function test_read_exp(): void
    {
        $author = $this->member('reader_author');
        $reader = $this->member('low_reader');
        $this->setExp($author, 100);
        $this->login($author);
        $board = ForumBoards::findBySlug('lounge');
        $this->post('/forum/new', ['board_id' => $board->id, 'title' => '过高权限', 'body' => 'x', 'read_exp' => 101])->assertSessionHasErrors('forum');

        $thread = $this->thread(['body' => '受限正文内容', 'read_exp' => 80]);
        $this->assertSame(80, $thread->read_exp);
        $this->assertSame('', (string) $thread->excerpt);

        $this->login($reader);
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertSee(__('forum_content.read_locked_title'))->assertDontSee('受限正文内容')->assertDontSee('forum_content.', false);

        $this->setExp($reader, 80);
        $this->login($reader);
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertSee('受限正文内容');

        ForumSettings::save(['read_exp_enabled' => false]);
        $this->login($author);
        $this->post('/forum/edit/'.$thread->id, ['title' => $thread->title, 'body' => 'x', 'read_exp' => 50])->assertSessionHasErrors('forum');
        $this->post('/forum/edit/'.$thread->id, ['title' => $thread->title, 'body' => '放开', 'read_exp' => 0])->assertSessionHasNoErrors();
        $this->assertSame(0, $thread->fresh()->read_exp);
    }

    public function test_revisions(): void
    {
        ForumSettings::save(['revision_limit' => 2]);
        $author = $this->member('reviser');
        $other = $this->member('outsider');
        $this->login($author);
        $thread = $this->thread(['body' => '第一版']);
        $post = $thread->firstPost;

        foreach (['第二版', '第三版', '第四版'] as $i => $body) {
            $this->post('/forum/edit/'.$thread->id, ['title' => '标题'.$i, 'body' => $body])->assertSessionHasNoErrors();
        }
        $revisions = ForumPostRevision::query()->where('post_id', $post->id)->orderBy('id')->get();
        $this->assertSame(['第二版', '第三版'], $revisions->pluck('body')->all());
        $this->assertSame('标题0', $revisions[0]->title);

        $this->get('/forum/t/'.$thread->id)->assertOk()->assertSee('/forum/p/'.$post->id.'/revisions', false);
        $this->get('/forum/p/'.$post->id.'/revisions')->assertOk()->assertSee('第二版')->assertDontSee('forum_content.', false);

        $this->login($other);
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertDontSee('/revisions', false);
        $this->get('/forum/p/'.$post->id.'/revisions')->assertForbidden();

        $this->login($this->demo('linxi'));
        $this->get('/forum/p/'.$post->id.'/revisions')->assertOk()->assertSee('第三版');

        $this->login($other);
        $this->post('/forum/t/'.$thread->id.'/reply', ['body' => '回复旧版'])->assertSessionHasNoErrors();
        $reply = ForumPost::query()->where('thread_id', $thread->id)->where('is_first', false)->firstOrFail();
        $this->post('/forum/edit/post/'.$reply->id, ['body' => '回复新版'])->assertSessionHasNoErrors();
        $this->assertSame('回复旧版', ForumPostRevision::query()->where('post_id', $reply->id)->value('body'));
    }

    public function test_language_keys_match(): void
    {
        $keys = array_keys(require lang_path('zh_CN/forum_content.php'));
        foreach (['zh_TW', 'en', 'es', 'fr', 'de', 'ja', 'ar'] as $locale) {
            $this->assertSame($keys, array_keys(require lang_path($locale.'/forum_content.php')), $locale);
        }
    }

    private function thread(array $extra = []): ForumThread
    {
        $title = '内容主题'.ForumThread::query()->count();
        $this->post('/forum/new', ['board_id' => ForumBoards::findBySlug('lounge')->id, 'title' => $title, 'body' => '正文', ...$extra])->assertSessionHasNoErrors();

        return ForumThread::query()->where('title', $title)->firstOrFail();
    }

    private function setExp(Customer $customer, int $exp): void
    {
        ForumProfile::query()->where('customer_id', $customer->id)->update(['exp' => $exp]);
    }
}
