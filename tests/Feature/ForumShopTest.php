<?php

namespace Tests\Feature;

use App\Mail\ShopPasswordResetMail;
use App\Models\Forum\ForumBoard;
use App\Models\Forum\ForumGroup;
use App\Models\Forum\ForumModerationLog;
use App\Models\Forum\ForumNotification;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Models\Shop\Customer;
use App\Support\AppModules;
use App\Support\Forum\ForumContent;
use App\Support\Forum\ForumImages;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumRewards;
use App\Support\Forum\ForumSettings;
use App\Support\FrontSkin;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Once;
use Tests\TestCase;

class ForumShopTest extends TestCase
{
    use RefreshDatabase;

    public function test_forum_shop_opens_portal_forum_and_store(): void
    {
        $this->becomeForumShop();

        $this->assertSame(['forum', 'shop'], AppModules::enabledList());
        $this->assertTrue(AppModules::hasStorefront());
        $this->assertSame(FrontSkin::FORUM, FrontSkin::currentSlug());
        $this->assertNotContains('forum', SiteKind::implemented());

        $this->get('/')->assertOk()
            ->assertSee('Jalen社区', false)
            ->assertSee('css/front-forum.css', false)
            ->assertSee('jf-skin-forum', false)
            ->assertSee('晒单测评', false)
            ->assertDontSee('front.forum.', false)
            ->assertDontSee('cdn.tailwindcss.com', false);

        $thread = ForumThread::query()->where('is_digest', true)->firstOrFail();
        $this->get('/forum')->assertOk()->assertDontSee('front.forum.', false);
        $this->get('/forum/b/reviews')->assertOk()->assertSee($thread->title, false)->assertDontSee('front.forum.', false);
        $this->get('/forum/b/market')->assertOk();
        $this->get('/forum/b/club')->assertForbidden();
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertSee('DiscussionForumPosting', false)->assertDontSee('front.forum.', false);
        $this->get('/forum/u/'.$thread->customer_id)->assertOk()->assertDontSee('muhe@example.com', false);
        $this->get('/forum/membership')->assertOk()->assertSee('VIP 月卡', false);

        $this->get('/shop')->assertOk()
            ->assertSee('css/front-mall.css', false)
            ->assertSee('jf-forum-mall jf-skin-mall', false)
            ->assertDontSee('<body class="jf-body jf-skin-mall"', false);
        $this->get('/products')->assertOk();
        $this->get('/products/desk-lamp')->assertOk()->assertSee($thread->title, false);
        $this->get('/products/forum-gift-code')->assertOk();
        $this->get('/about')->assertOk();
        $this->get('/cart')->assertOk();
        $this->get('/register')->assertOk()->assertSee('name="username"', false);

        $this->get('/search?q='.urlencode('台灯'))->assertOk()->assertSee($thread->title, false);
        $this->get('/search?type=products&q='.urlencode('台灯'))->assertOk()->assertSee('护眼台灯', false)->assertSee('jf-forum-searchtabs', false);
        $this->get('/search')->assertOk();

        $this->get('/sitemap.xml')->assertOk()
            ->assertSee('/forum/b/reviews', false)
            ->assertSee('/forum/t/'.$thread->id, false)
            ->assertDontSee('/forum/b/club', false);

        $this->get('/en')->assertOk()->assertSee('Jalen Community', false)->assertSee('Reviews', false);
    }

    public function test_other_kinds_hide_forum_and_shop_stays_pure(): void
    {
        $this->get('/forum')->assertNotFound();
        $this->get('/shop')->assertNotFound();

        $this->becomeForumShop();
        SiteRuntime::setKind(SiteKind::SHOP);
        Once::flush();
        AppModules::applyRuntimeConfig();

        $this->assertFalse(AppModules::hasForum());
        $this->get('/forum')->assertNotFound();
        $this->get('/forum/b/reviews')->assertNotFound();
        $this->get('/shop')->assertNotFound();
        $this->get('/')->assertOk()->assertSee('jf-skin-mall', false)->assertDontSee('front-forum.css', false);
        $this->get('/products')->assertOk()->assertDontSee('forum-ebook', false);
        $this->get('/register')->assertOk()->assertDontSee('name="username"', false);
    }

    public function test_member_pages_and_registration(): void
    {
        $this->becomeForumShop();

        $this->post('/register', [
            'name' => '新朋友',
            'username' => 'newbie',
            'email' => 'newbie@example.com',
            'password' => 'Shop@1234',
        ])->assertRedirect('/account');
        $this->assertDatabaseHas('forum_profiles', ['username' => 'newbie']);

        foreach (['/account', '/account/profile', '/forum/new', '/forum/my/posts', '/forum/my/posts?tab=replies', '/forum/my/favorites', '/forum/my/notifications', '/forum/my/purchases', '/forum/my/credits'] as $path) {
            $this->get($path)->assertOk()->assertDontSee('front.forum.', false);
        }

        $this->post('/account/profile', ['name' => '新朋友', 'signature' => '你好'])->assertRedirect();
        $this->assertDatabaseHas('forum_profiles', ['username' => 'newbie', 'signature' => '你好']);
    }

    public function test_guest_customer_cannot_be_claimed_without_email(): void
    {
        Mail::fake();
        $this->becomeForumShop();
        $guest = Customer::query()->create(['name' => '游客', 'email' => 'guest@example.com']);

        $this->get('/forum/u/'.$guest->id)->assertNotFound();
        $this->post('/register', ['name' => '冒领', 'email' => 'guest@example.com', 'password' => 'Shop@1234'])->assertRedirect();

        $this->assertFalse($guest->fresh()->isMember());
        $this->assertGuest('shop');
        Mail::assertQueued(ShopPasswordResetMail::class);
    }

    public function test_posting_replying_and_permissions(): void
    {
        $this->becomeForumShop();
        $board = ForumBoard::query()->where('slug', 'lounge')->firstOrFail();

        $this->post('/forum/new', ['board_id' => $board->id, 'title' => '游客', 'body' => 'x'])->assertRedirect();
        $this->assertDatabaseMissing('forum_threads', ['title' => '游客']);

        $author = $this->member('author1');
        $this->actingAs($author, 'shop');
        $this->post('/forum/new', ['board_id' => $board->id, 'title' => '测试主题', 'body' => '**你好** 违禁示例词'])->assertRedirect();

        $thread = ForumThread::query()->where('title', '测试主题')->firstOrFail();
        $this->assertSame(ForumThread::PUBLISHED, $thread->status);
        $this->assertStringContainsString('***', str_replace('**你好**', '', $thread->firstPost->body));
        $this->assertSame(10, ForumRewards::balance($author->id));

        $reader = $this->member('reader1');
        $this->actingAs($reader, 'shop');
        $this->post('/forum/t/'.$thread->id.'/reply', ['body' => '回复一下', 'quote_id' => $thread->firstPost->id])->assertRedirect();
        $this->assertSame(1, $thread->fresh()->reply_count);
        $this->assertTrue(ForumNotification::query()->where('customer_id', $author->id)->where('type', 'quote')->exists());

        $this->post('/forum/p/'.$thread->firstPost->id.'/like')->assertRedirect();
        $this->post('/forum/t/'.$thread->id.'/favorite')->assertRedirect();
        $this->post('/forum/checkin')->assertRedirect();
        $this->assertSame(1, $thread->fresh()->like_count);
        $this->assertSame(1, $thread->fresh()->favorite_count);
        $this->assertSame(7, ForumRewards::balance($reader->id));

        $this->get('/forum/edit/'.$thread->id)->assertForbidden();
        $this->post('/forum/p/'.$thread->firstPost->id.'/delete')->assertSessionHasErrors('forum');

        ForumGroup::query()->update(['can_reply' => false]);
        $this->actingAs($reader->fresh(), 'shop');
        $this->post('/forum/t/'.$thread->id.'/reply', ['body' => '再回复'])->assertSessionHasErrors('forum');

        ForumProfile::query()->where('customer_id', $author->id)->update(['status' => ForumProfile::MUTED]);
        $this->actingAs($author->fresh(), 'shop');
        $this->post('/forum/new', ['board_id' => $board->id, 'title' => '禁言主题', 'body' => 'x'])->assertSessionHasErrors('forum');

        ForumProfile::query()->where('customer_id', $author->id)->update(['status' => ForumProfile::ACTIVE]);
        $this->actingAs($author->fresh(), 'shop');
        $this->post('/forum/p/'.$thread->firstPost->id.'/delete')->assertRedirect('/forum/b/lounge');
        $this->assertSame(ForumThread::DELETED, $thread->fresh()->status);
        $this->assertSame(0, ForumRewards::balance($author->id));
    }

    public function test_moderator_permissions_and_review_queue(): void
    {
        $this->becomeForumShop();
        ForumSettings::save(['review_mode' => ForumSettings::REVIEW_THREADS]);
        $board = ForumBoard::query()->where('slug', 'lounge')->firstOrFail();

        $author = $this->member('author2');
        $this->actingAs($author, 'shop');
        $this->post('/forum/new', ['board_id' => $board->id, 'title' => '待审主题', 'body' => '内容'])->assertRedirect();
        $thread = ForumThread::query()->where('title', '待审主题')->firstOrFail();
        $this->assertSame(ForumThread::PENDING, $thread->status);

        $this->get('/forum/moderate')->assertForbidden();
        $this->post('/forum/moderate/t/'.$thread->id, ['action' => 'approve'])->assertSessionHasErrors('forum');

        $moderator = Customer::query()->where('email', 'linxi@example.com')->firstOrFail();
        $this->actingAs($moderator, 'shop');
        $this->get('/forum/moderate')->assertOk()->assertSee('待审主题', false);
        $this->get('/forum/t/'.$thread->id)->assertOk();
        $this->post('/forum/moderate/t/'.$thread->id, ['action' => 'approve'])->assertSessionHasNoErrors();
        $this->post('/forum/moderate/t/'.$thread->id, ['action' => 'sticky', 'reason' => '重要'])->assertSessionHasNoErrors();

        $thread->refresh();
        $this->assertSame(ForumThread::PUBLISHED, $thread->status);
        $this->assertTrue($thread->is_sticky);
        $this->assertTrue(ForumModerationLog::query()->where('thread_id', $thread->id)->where('action', 'sticky')->exists());
    }

    public function test_content_rendering_is_restricted(): void
    {
        $html = ForumContent::render("<script>alert(1)</script>\n\n![x](https://evil.example/a.png)\n\n![y](/storage/forum/a.png)\n\n[z](javascript:alert(1))");

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('evil.example', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringContainsString('/storage/forum/a.png', $html);
    }

    public function test_poll_and_edit_flow(): void
    {
        $this->becomeForumShop();
        $board = ForumBoard::query()->where('slug', 'lounge')->firstOrFail();
        $author = $this->member('poller');
        $this->actingAs($author, 'shop');
        $this->post('/forum/new', ['board_id' => $board->id, 'title' => '投票主题', 'body' => '选一个', 'poll' => "A\nB"])->assertRedirect();
        $thread = ForumThread::query()->where('title', '投票主题')->firstOrFail();
        $option = $thread->pollOptions()->firstOrFail();
        $this->post('/forum/t/'.$thread->id.'/vote', ['option_id' => $option->id])->assertSessionHasNoErrors();
        $this->assertSame(1, (int) $option->fresh()->votes);
        $this->get('/forum/t/'.$thread->id)->assertOk();

        Storage::fake(ForumImages::DISK);
        $this->post('/forum/t/'.$thread->id.'/reply', ['body' => '自己回复', 'images' => [UploadedFile::fake()->image('a.png', 40, 40)]])->assertRedirect();
        $reply = ForumPost::query()->where('thread_id', $thread->id)->where('is_first', false)->firstOrFail();
        $this->assertStringContainsString('<img', ForumContent::render($reply->body));
        $this->get('/forum/edit/post/'.$reply->id)->assertOk();
        $this->post('/forum/edit/post/'.$reply->id, ['body' => '改过的回复'])->assertRedirect();
        $this->get('/forum/edit/'.$thread->id)->assertOk();
        $this->post('/forum/edit/'.$thread->id, ['title' => '改名主题', 'body' => '新内容'])->assertRedirect();
        $this->assertSame('改名主题', $thread->fresh()->title);
    }

    private function becomeForumShop(): void
    {
        SiteRuntime::setKind(SiteKind::FORUM_SHOP);
        Once::flush();
        AppModules::applyRuntimeConfig();
    }

    private function member(string $name): Customer
    {
        $customer = Customer::query()->create(['name' => $name, 'email' => $name.'@example.com', 'password' => 'Shop@1234']);
        ForumProfiles::for($customer, $name);

        return $customer->fresh();
    }
}
