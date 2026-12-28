<?php

namespace Tests\Feature\Mobile;

use App\Models\Forum\ForumAttachment;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumTag;
use App\Models\Forum\ForumThread;
use App\Models\Shop\Customer;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumContent;
use App\Support\Forum\ForumImages;
use App\Support\Forum\ForumSettings;
use App\Support\FrontLocale;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Once;
use Illuminate\Testing\TestResponse;
use Tests\MobileTestCase;

class ForumMobileTest extends MobileTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->become(SiteKind::FORUM_SHOP);
    }

    public function test_member_pages_match_desktop(): void
    {
        $member = $this->member('m_member');
        $this->login($member);
        $thread = $this->thread(['poll' => "A\nB", 'tags' => '移动标签']);
        $reply = $this->reply($thread, '会员回复');
        $this->mobilePost('/forum/edit/'.$thread->id, ['title' => $thread->title, 'body' => '改过的正文'])->assertSessionHasNoErrors();

        $tag = ForumTag::query()->where('name', '移动标签')->firstOrFail();
        $this->assertPages([
            ...$this->publicPages($thread, $member),
            '/forum/tags/'.$tag->id => 'forum.content.tag',
            '/forum/new' => 'forum.compose',
            '/forum/edit/'.$thread->id => 'forum.compose',
            '/forum/edit/post/'.$reply->id => 'forum.edit-post',
            '/forum/p/'.$thread->firstPost->id.'/revisions' => 'forum.content.revisions',
        ]);

        $this->mobile('/forum/moderate')->assertForbidden();
        $this->mobile('/forum/moderate/trash')->assertForbidden();
        $this->mobile('/forum/b/lounge')->assertDontSee('id="jf-forum-bulk"', false);
    }

    public function test_moderator_pages_match_desktop(): void
    {
        $author = $this->member('m_author');
        $this->login($author);
        $thread = $this->thread();
        $this->mobilePost('/forum/edit/'.$thread->id, ['title' => $thread->title, 'body' => '第二版'])->assertSessionHasNoErrors();
        $trashed = $this->thread();
        $this->mobilePost('/forum/p/'.$trashed->firstPost->id.'/delete')->assertRedirect();

        ForumSettings::save(['review_mode' => ForumSettings::REVIEW_THREADS]);
        $pending = $this->thread();
        $this->assertSame(ForumThread::PENDING, $pending->status);

        $moderator = Customer::query()->where('email', 'linxi@example.com')->firstOrFail();
        $this->login($moderator);
        $reply = $this->reply($thread, '版主回复');

        $this->assertPages([
            ...$this->publicPages($thread, $author),
            '/forum/t/'.$pending->id => 'forum.thread',
            '/forum/new' => 'forum.compose',
            '/forum/edit/post/'.$reply->id => 'forum.edit-post',
            '/forum/p/'.$thread->firstPost->id.'/revisions' => 'forum.content.revisions',
            '/forum/moderate' => 'forum.moderate',
            '/forum/moderate/trash' => 'forum.play.trash',
            '/forum/moderate/trash?tab=replies' => 'forum.play.trash',
        ]);

        $this->mobile('/forum/b/lounge')->assertSee('id="jf-forum-bulk"', false)->assertSee('form="jf-forum-bulk"', false);
        $this->mobile('/forum/moderate')->assertSee('id="jf-forum-review"', false)->assertSee('form="jf-forum-review"', false)->assertSee($pending->title);
        $this->mobile('/forum/moderate/trash')->assertSee($trashed->title);
    }

    public function test_guest_pages_match_desktop(): void
    {
        $thread = ForumThread::query()->where('is_digest', true)->firstOrFail();
        $this->assertPages([
            '/' => 'forum.portal',
            '/forum' => 'forum.index',
            '/forum/b/market' => 'forum.board',
            '/forum/t/'.$thread->id => 'forum.thread',
            '/forum/u/'.$thread->customer_id => 'forum.user',
            '/forum/membership' => 'forum.membership',
            '/search' => 'forum.search',
            '/forum/tags' => 'forum.content.tags',
            '/forum/guide' => 'forum.play.guide',
            '/forum/medals' => 'forum.play.medals',
            '/forum/props' => 'forum.play.props',
        ]);
    }

    public function test_post_and_reply_from_mobile(): void
    {
        $author = $this->member('m_writer');
        $this->login($author);

        $this->mobile('/forum/new?board=lounge')->assertOk()
            ->assertSee('jf-forum-compose', false)
            ->assertSee('data-forum-board', false)
            ->assertSee('form="jf-m-forum-compose"', false)
            ->assertSee('formnovalidate', false)
            ->assertSee('js/front-forum.js', false)
            ->assertSee('js/front-mobile-forum.js', false)
            ->assertSee('css/front-mobile-forum.css', false);

        $thread = $this->thread(['body' => '移动端正文']);
        $first = $thread->firstPost;

        $reader = $this->member('m_reader');
        $this->login($reader);
        $html = (string) $this->mobile('/forum/t/'.$thread->id)->assertOk()->getContent();
        foreach (['id="p'.$first->id.'"', 'id="reply"', 'data-forum-reply', 'data-forum-quote="'.$first->id.'"', 'data-forum-author=', 'data-forum-quoting', 'data-forum-unquote', 'jf-m-forum-replybar', 'jf-m-forum-postmore'] as $marker) {
            $this->assertStringContainsString($marker, $html);
        }

        $response = $this->mobilePost('/forum/t/'.$thread->id.'/reply', ['body' => '移动端回复', 'quote_id' => $first->id]);
        $response->assertSessionHasNoErrors()->assertRedirect();
        $reply = ForumPost::query()->where('thread_id', $thread->id)->where('is_first', false)->firstOrFail();
        $this->assertStringEndsWith('#p'.$reply->id, (string) $response->headers->get('Location'));

        $this->mobile('/forum/t/'.$thread->id)->assertOk()
            ->assertSee('移动端回复')
            ->assertSee('data-forum-confirm', false);

        $this->mobilePost('/forum/new', ['board_id' => $thread->board_id, 'title' => 'x', 'body' => ''])->assertSessionHasErrors(['title', 'body']);
        $this->mobile('/forum/new')->assertOk()->assertSee('jf-invalid', false);
    }

    public function test_unpaid_thread_is_not_leaked(): void
    {
        $author = $this->member('m_seller');
        $this->login($author);
        $thread = $this->thread([
            'body' => '付费机密正文',
            'price' => 5,
            'preview' => '免费试读',
            'images' => [UploadedFile::fake()->image('paid.png', 40, 40)],
            'attachments' => [UploadedFile::fake()->createWithContent('paid-file.txt', "secret\n")],
        ]);
        $image = ForumContent::images((string) $thread->firstPost->body)[0];
        $this->assertStringStartsWith(ForumImages::URL_PREFIX, $image);
        $file = ForumAttachment::query()->where('thread_id', $thread->id)->firstOrFail();

        $this->assertMobileParity('/forum/t/'.$thread->id, 'forum.thread');
        $this->mobile('/forum/t/'.$thread->id)->assertSee('付费机密正文')->assertSee($image, false)->assertSee('paid-file.txt');

        $this->login($this->member('m_buyer'));
        $html = $this->assertMobileParity('/forum/t/'.$thread->id, 'forum.thread');
        $this->assertStringContainsString('免费试读', $html);
        $this->assertStringContainsString(__('front.forum.buy_unlock'), $html);
        $this->assertStringNotContainsString('付费机密正文', $html);
        $this->assertStringNotContainsString($image, $html);
        $this->assertStringNotContainsString('paid-file.txt', $html);
        $this->assertStringNotContainsString('data-forum-reply', $html);
        $this->mobile($image)->assertNotFound();
        $this->assertStringNotContainsString('/forum/attachments/'.$file->id, $html);

        auth('shop')->logout();
        $this->mobile('/forum/t/'.$thread->id)->assertOk()->assertSee(__('front.forum.login_to_buy'))->assertDontSee('付费机密正文');
    }

    public function test_hidden_content_is_not_leaked(): void
    {
        $this->login($this->member('m_hider'));
        $thread = $this->thread(['body' => "公开段落\n\n[hide]隐藏机密[/hide]"]);
        $this->mobile('/forum/t/'.$thread->id)->assertSee('隐藏机密');

        $reader = $this->member('m_peeker');
        $this->login($reader);
        $this->mobile('/forum/t/'.$thread->id)->assertOk()
            ->assertSee('公开段落')
            ->assertSee(__('forum_content.hidden_locked'))
            ->assertDontSee('隐藏机密');

        $this->reply($thread, '回复后可见', $thread->firstPost->id);
        $this->login($reader);
        $this->mobile('/forum/t/'.$thread->id)->assertSee('隐藏机密');

        auth('shop')->logout();
        $this->mobile('/forum/t/'.$thread->id)->assertOk()->assertDontSee('隐藏机密');
    }

    public function test_read_exp_content_is_not_leaked(): void
    {
        $author = $this->member('m_expert');
        ForumProfile::query()->where('customer_id', $author->id)->update(['exp' => 100]);
        $this->login($author);
        $thread = $this->thread(['body' => '权限机密正文', 'read_exp' => 80]);

        $reader = $this->member('m_novice');
        $this->login($reader);
        $html = $this->assertMobileParity('/forum/t/'.$thread->id, 'forum.thread');
        $this->assertStringContainsString(__('forum_content.read_locked_title'), $html);
        $this->assertStringNotContainsString('权限机密正文', $html);
        $this->mobile('/forum/b/lounge')->assertOk()->assertDontSee('权限机密正文');

        ForumProfile::query()->where('customer_id', $reader->id)->update(['exp' => 80]);
        $this->login($reader);
        $this->mobile('/forum/t/'.$thread->id)->assertOk()->assertSee('权限机密正文');
    }

    public function test_sidebar_and_locales(): void
    {
        $this->login($this->member('m_locale'));
        $this->mobile('/forum')->assertOk()
            ->assertSee(__('front.forum.community_stats'))
            ->assertSee(__('forum_content.hot_tags'))
            ->assertSee('/forum/checkin', false)
            ->assertSee('/forum/ranking', false);

        $keys = array_keys(require lang_path('zh_CN/front_mobile_forum.php'));
        foreach (['zh_TW', 'en', 'es', 'fr', 'de', 'ja', 'ar'] as $locale) {
            $this->assertSame($keys, array_keys(require lang_path($locale.'/front_mobile_forum.php')), $locale);
        }

        SiteRuntime::setFrontLocales(true, 'zh_CN', FrontLocale::codes());
        Once::flush();
        $this->mobile('/ar/forum')->assertOk()->assertSee('dir="rtl"', false)->assertDontSee('front_mobile_forum.', false);
        $this->mobile('/en/forum/new')->assertOk()->assertSee('More options')->assertDontSee('front_mobile_forum.', false);
    }

    /** @return array<string, string> */
    private function publicPages(ForumThread $thread, Customer $user): array
    {
        $tag = ForumTag::query()->where('name', '桌面好物')->firstOrFail();

        return [
            '/' => 'forum.portal',
            '/forum' => 'forum.index',
            '/forum/b/lounge' => 'forum.board',
            '/forum/t/'.$thread->id => 'forum.thread',
            '/forum/u/'.$user->id => 'forum.user',
            '/forum/membership' => 'forum.membership',
            '/search?q='.urlencode('台灯') => 'forum.search',
            '/forum/tags' => 'forum.content.tags',
            '/forum/tags/'.$tag->id => 'forum.content.tag',
            '/forum/guide' => 'forum.play.guide',
            '/forum/medals' => 'forum.play.medals',
            '/forum/props' => 'forum.play.props',
            '/forum/online' => 'forum.social.online',
            '/forum/ranking' => 'forum.social.ranking',
        ];
    }

    /** @param  array<string, mixed>  $extra */
    private function thread(array $extra = []): ForumThread
    {
        $title = '移动主题'.ForumThread::query()->count();
        $this->mobilePost('/forum/new', ['board_id' => ForumBoards::findBySlug('lounge')->id, 'title' => $title, 'body' => '正文内容', ...$extra])
            ->assertSessionHasNoErrors();

        return ForumThread::query()->where('title', $title)->firstOrFail();
    }

    private function reply(ForumThread $thread, string $body, ?int $quote = null): ForumPost
    {
        $this->mobilePost('/forum/t/'.$thread->id.'/reply', ['body' => $body, 'quote_id' => $quote])->assertSessionHasNoErrors();

        return ForumPost::query()->where('thread_id', $thread->id)->where('is_first', false)->latest('id')->firstOrFail();
    }

    /** @param  array<string, mixed>  $data */
    private function mobilePost(string $url, array $data = []): TestResponse
    {
        Once::flush();

        return $this->withHeader('User-Agent', self::PHONE_UA)->post($url, $data);
    }
}
