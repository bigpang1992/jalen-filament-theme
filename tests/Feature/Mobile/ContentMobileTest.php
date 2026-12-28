<?php

namespace Tests\Feature\Mobile;

use App\Http\Controllers\Front\TemplateController;
use App\Models\Cms\CmsArticle;
use App\Models\Cms\CmsCase;
use App\Models\Cms\CmsChannel;
use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProduct;
use App\Models\Landing\LandingPage;
use App\Support\FrontLocale;
use App\Support\FrontSkin;
use App\Support\FrontTemplates;
use App\Support\Mobile\FrontView;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Once;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;
use Tests\MobileTestCase;

class ContentMobileTest extends MobileTestCase
{
    public function test_starter_pages(): void
    {
        $this->become(SiteKind::STARTER);
        $this->assertPages([
            '/' => 'home',
            '/about' => 'about',
            '/templates' => 'templates.index',
        ]);
        $this->assertDocumentedPage('/docs', 'docs');
        $this->assertDocumentedPage('/ai', 'ai');
        $this->assertDocumentedPage('/templates/tech-aurora', 'templates.show');

        FrontSkin::apply('tech-aurora');
        $html = $this->assertMobileParity('/', 'skins.applied');
        $this->assertStringContainsString('data-preview="shell"', $html);
        $this->assertStringContainsString('css/front-mobile-starter.css', $html);
    }

    public function test_copy_controls_are_kept(): void
    {
        $this->become(SiteKind::STARTER);

        $ai = (string) $this->mobile('/ai')->assertOk()->getContent();
        $this->assertStringContainsString('js/front-copy.js', $ai);
        $this->assertMatchesRegularExpression('/data-copy\s+data-copy-target="#jf-ex-/', $ai);

        $show = (string) $this->mobile('/templates/tech-aurora')->assertOk()->getContent();
        $this->assertStringContainsString('js/front-copy.js', $show);
        $this->assertSame(3, substr_count($show, 'data-copy-target="#jf-prompt-tech-aurora"'));
        $this->assertStringContainsString('id="jf-prompt-tech-aurora"', $show);
        $this->assertStringContainsString('id="jf-prompt-panel"', $show);
    }

    public function test_every_template_preview_has_a_mobile_version(): void
    {
        $this->become(SiteKind::STARTER);
        foreach (FrontTemplates::all() as $template) {
            $html = $this->assertDocumentedPage('/templates/'.$template['slug'], 'templates.show');
            $this->assertStringContainsString('jf-m-starter-pv--'.$template['layout'], $html, $template['slug']);
        }

        $this->mobile('/');
        $seen = [];
        foreach (FrontTemplates::every() as $template) {
            $view = FrontView::partial($template['preview_view']);
            $this->assertStringStartsWith('front.mobile.', $view, $template['slug']);
            $html = $this->renderTemplateShow($template);
            $this->assertStringContainsString('data-jf-page="templates.show"', $html);
            $this->assertStringContainsString('data-preview="', $html, $template['slug']);
            $this->assertStringNotContainsString('css/front-corp.css', $html);
            $seen[$template['preview_view']] = true;
        }
        $this->assertArrayHasKey('front.templates.previews.shell', $seen);
        $this->assertArrayHasKey('front.templates.previews.official-corp', $seen);
    }

    public function test_official_corp_template_detail(): void
    {
        $this->become(SiteKind::OFFICIAL);
        $this->mobile('/templates/official-corp')->assertNotFound();

        $this->mobile('/');
        $html = app(TemplateController::class)->show('zh_CN', 'official-corp')->render();
        $this->assertStringContainsString('data-jf-page="templates.show"', $html);
        $this->assertStringContainsString('data-preview="official-corp"', $html);
        $this->assertStringContainsString('data-copy-target="#jf-prompt-official-corp"', $html);

        $index = app(TemplateController::class)->index()->render();
        $this->assertStringContainsString('jf-m-starter-tone--corp', $index);

        $this->desktop('/');
        $desktop = app(TemplateController::class)->show('zh_CN', 'official-corp')->render();
        $this->assertStringContainsString('jf-corp-preview', $desktop);
    }

    public function test_official_pages(): void
    {
        $this->become(SiteKind::OFFICIAL);
        $pages = $this->cmsPages() + ['/' => 'cms.home'];
        $this->assertPages($pages);

        $html = (string) $this->mobile('/')->getContent();
        $this->assertStringContainsString('jf-m-skin-corp', $html);
        $this->assertStringContainsString('images/official/hero.jpg', $html);
        $this->assertStringNotContainsString('/'.trim((string) config('jalen-foundation.admin_path'), '/'), $html);

        FrontSkin::apply('official-tech');
        $this->assertPages($pages);
        $this->mobile('/')->assertSee('jf-m-skin-cms', false)->assertDontSee('jf-m-cms-hero--photo', false);
    }

    public function test_cms_page_variants(): void
    {
        $this->become(SiteKind::OFFICIAL);

        $this->mobile('/about')->assertOk()->assertSee('ISO 9001')->assertSee('jf-m-cms-timeline', false);
        $this->mobile('/pages/careers')->assertOk()
            ->assertSee('生产操作员')
            ->assertSee('name="source" value="careers"', false);
        $this->mobile('/pages/sustainability')->assertOk()
            ->assertDontSee('name="source"', false)
            ->assertDontSee('jf-m-cms-timeline', false);
    }

    public function test_channels_dispatch_to_mobile_pages(): void
    {
        $this->become(SiteKind::OFFICIAL);
        $map = [
            'news' => 'cms.news-index',
            'products' => 'cms.products-index',
            'cases' => 'cms.cases-index',
            'contact' => 'cms.contact',
            'home' => 'cms.home',
            'page' => 'cms.page',
        ];
        foreach ($map as $type => $page) {
            CmsChannel::query()->create(['title' => $type, 'slug' => 'm-'.$type, 'type' => $type, 'target' => 'sustainability']);
            $this->assertMobileParity('/c/m-'.$type, $page);
        }
        $this->mobile('/c/missing-channel')->assertNotFound();
    }

    public function test_contact_details_are_tappable(): void
    {
        $this->become(SiteKind::OFFICIAL);
        foreach (['/', '/contact'] as $url) {
            $html = (string) $this->mobile($url)->assertOk()->getContent();
            $main = substr($html, (int) strpos($html, 'id="jf-main"'));
            $main = substr($main, 0, (int) strpos($main, '</main>'));
            $this->assertStringContainsString('href="tel:4000001979"', $main, $url);
            $this->assertStringContainsString('href="mailto:donghua@example.com"', $main, $url);
        }

        $this->mobile('/contact?subject=Demo')->assertSee('value="Demo"', false);
        $this->mobile('/en/contact')->assertOk()->assertDontSee('工作日', false);
    }

    public function test_mobile_contact_submission_and_errors(): void
    {
        Mail::fake();
        $this->become(SiteKind::OFFICIAL);

        $this->from('/contact')->withHeader('User-Agent', self::PHONE_UA)->post('/contact', ['name' => ''])
            ->assertRedirect('/contact');
        $this->mobile('/contact')->assertSee('aria-invalid="true"', false)->assertSee('jf-field-error', false);

        $this->from('/contact')->withHeader('User-Agent', self::PHONE_UA)
            ->post('/contact', ['name' => '移动访客', 'message' => '想了解产品'])
            ->assertRedirect('/contact');
        $this->assertDatabaseHas('cms_inquiries', ['name' => '移动访客', 'source' => 'contact']);
        $this->mobile('/contact')->assertSee(__('front.cms.contact_ok', [], 'zh_CN'));
    }

    public function test_cms_content_is_sanitized_and_drafts_stay_hidden(): void
    {
        $this->become(SiteKind::OFFICIAL);
        CmsPage::query()->create([
            'title' => '清洗检查',
            'slug' => 'sanitize-check',
            'body' => '<p>正文保留</p><script>alert("x")</script>',
            'status' => 'published',
        ]);
        CmsProduct::query()->create(['title' => '草稿产品甲', 'slug' => 'draft-m', 'status' => 'draft']);

        $this->mobile('/pages/sanitize-check')->assertOk()
            ->assertSee('正文保留')
            ->assertDontSee('alert("x")', false);
        $this->mobile('/products/draft-m')->assertNotFound();
        $this->mobile('/products')->assertDontSee('草稿产品甲');
    }

    public function test_landing_pages(): void
    {
        $this->become(SiteKind::LANDING);
        $page = LandingPage::query()->published()->firstOrFail();
        $this->assertPages(['/' => 'landing.show', '/lp/'.$page->slug => 'landing.show'] + $this->cmsPages());

        $html = (string) $this->mobile('/')->getContent();
        $this->assertStringContainsString('css/front-mobile-landing.css', $html);
        $this->assertStringNotContainsString('css/front-landing.css', $html);
        $this->assertMatchesRegularExpression('/jf-m-actionbar">\s*<a class="[^"]*jf-m-landing-consult jf-land--[a-z-]+" href="#jf-landing-form"/', $html);
        $this->assertStringContainsString('id="jf-landing-form"', $html);

        $css = (string) file_get_contents(public_path('css/front-mobile-landing.css'));
        foreach (FrontTemplates::all(SiteKind::LANDING) as $template) {
            $this->assertStringContainsString('.jf-land--'.$template['slug'], $css);
        }
    }

    public function test_landing_lead_and_fallbacks(): void
    {
        Mail::fake();
        $this->become(SiteKind::LANDING);
        $page = LandingPage::query()->published()->firstOrFail();
        $url = '/lp/'.$page->slug;

        $this->from($url)->withHeader('User-Agent', self::PHONE_UA)->post($url, ['name' => '移动线索'])->assertRedirect($url);
        $this->assertDatabaseHas('landing_leads', ['name' => '移动线索', 'landing_page_id' => $page->id]);
        $this->mobile($url)->assertSee(__('front.landing.lead_ok', [], 'zh_CN'));

        $blocks = $page->blocks;
        $blocks['form']['enabled'] = false;
        $page->forceFill(['blocks' => $blocks, 'i18n' => []])->save();
        $html = $this->assertMobileParity($url, 'landing.show');
        $this->assertMatchesRegularExpression('/jf-m-landing-consult [^"]*" href="[^"]*\/contact"/', $html);

        LandingPage::query()->update(['status' => 'draft']);
        $this->assertMobileParity('/', FrontSkin::current() ? 'skins.applied' : 'home');
    }

    public function test_visual_edit_works_on_mobile(): void
    {
        $admin = AdminUser::query()->create(['username' => 've_mobile', 'password' => 'Right#Pass2026', 'name' => 'Editor']);
        $admin->roles()->attach(AdminRole::query()->firstOrCreate(['slug' => 'administrator'], ['name' => 'Administrator']));

        $this->become(SiteKind::OFFICIAL);
        $this->mobile('/?ve=1')->assertOk()->assertDontSee('data-ve-edit=', false);
        $this->enableVisualEdit();
        $this->actingAs($admin, 'admin');

        foreach (['official-corp', 'official-tech'] as $skin) {
            FrontSkin::apply($skin);
            $this->assertVisualEdit('/', ['home.title', 'home.excerpt', 'profile.about_lead', 'sustainability.title', 'sustainability.excerpt']);
        }

        $this->become(SiteKind::LANDING);
        $this->enableVisualEdit();
        $this->assertVisualEdit('/', ['hero.kicker', 'hero.headline', 'hero.lead', 'hero.cta_primary', 'hero.cta_secondary']);
    }

    public function test_locales_render(): void
    {
        SiteRuntime::setFrontLocales(true, 'zh_CN', FrontLocale::codes());
        Once::flush();
        foreach ([SiteKind::STARTER => ['/', '/ai'], SiteKind::OFFICIAL => ['/', '/contact'], SiteKind::LANDING => ['/', '/contact']] as $kind => $urls) {
            $this->become($kind);
            SiteRuntime::setFrontLocales(true, 'zh_CN', FrontLocale::codes());
            Once::flush();
            foreach (FrontLocale::codes() as $locale) {
                $prefix = $locale === 'zh_CN' ? '' : '/'.$locale;
                foreach ($urls as $url) {
                    $target = $prefix === '' ? $url : $prefix.rtrim($url, '/');
                    $html = (string) $this->mobile($target)->assertOk()->getContent();
                    $this->assertStringContainsString('data-jf-view="mobile"', $html, $target);
                    $this->assertDoesNotMatchRegularExpression('/front_mobile(_[a-z]+)?\.[a-z_]/', $html, $target);
                }
            }
        }
        $this->mobile('/ar')->assertSee('dir="rtl"', false);
    }

    /** 正文会提到 public/css/front.css，因此只检查 head 中没有加载电脑版样式。 */
    private function assertDocumentedPage(string $url, string $page): string
    {
        $desktop = (string) $this->desktop($url)->assertOk()->getContent();
        $html = (string) $this->mobile($url)->assertOk()->getContent();
        $this->assertStringContainsString('data-jf-page="'.$page.'"', $html, $url);
        $this->assertDoesNotMatchRegularExpression('/front_mobile(_[a-z]+)?\.[a-z_]/', $html, $url);

        $head = static fn (string $doc): string => (string) strstr($doc, '</head>', true);
        $this->assertStringNotContainsString('css/front.css', $head($html), $url);
        $this->assertStringNotContainsString('css/front-templates.css', $head($html), $url);
        $seo = static function (string $doc) use ($head): array {
            preg_match_all('/<title>.*?<\/title>|<meta (?:name="(?!viewport)[^"]+"|property="[^"]+")[^>]*>|<link rel="(?:canonical|alternate)"[^>]*>|<script type="application\/ld\+json">.*?<\/script>/s', $head($doc), $m);

            return $m[0];
        };
        $this->assertSame($seo($desktop), $seo($html), $url);

        $forms = static function (string $doc): array {
            $main = (string) strstr($doc, 'id="jf-main"');
            preg_match_all('/<form[^>]*action="([^"]+)"/', $main, $m);

            return array_values(array_unique($m[1]));
        };
        $this->assertSame([], array_values(array_diff($forms($desktop), $forms($html))), $url);

        return $html;
    }

    /** @return array<string, string> */
    private function cmsPages(): array
    {
        $this->ensureCmsContent();
        $product = CmsProduct::query()->published()->firstOrFail();
        $article = CmsArticle::query()->published()->firstOrFail();
        $case = CmsCase::query()->published()->firstOrFail();

        return [
            '/about' => 'cms.page',
            '/pages/careers' => 'cms.page',
            '/pages/sustainability' => 'cms.page',
            '/products' => 'cms.products-index',
            '/products/'.$product->slug => 'cms.product-show',
            '/news' => 'cms.news-index',
            '/news/'.$article->slug => 'cms.news-show',
            '/cases' => 'cms.cases-index',
            '/cases/'.$case->slug => 'cms.case-show',
            '/contact' => 'cms.contact',
            '/search' => 'cms.search',
            '/search?q='.urlencode(mb_substr((string) $product->title, 0, 2)) => 'cms.search',
            '/search?q=zzqqxx' => 'cms.search',
        ];
    }

    private function ensureCmsContent(): void
    {
        $base = ['excerpt' => '移动端摘要', 'body' => '<p>移动端正文</p>', 'status' => 'published'];
        foreach (['about' => 'about', 'careers' => 'custom', 'sustainability' => 'custom'] as $slug => $kind) {
            CmsPage::query()->firstOrCreate(['slug' => $slug], $base + ['title' => '页面 '.$slug, 'kind' => $kind]);
        }
        if (! CmsProduct::query()->published()->exists()) {
            CmsProduct::query()->create($base + ['title' => '移动产品', 'slug' => 'mobile-product']);
        }
        if (! CmsArticle::query()->published()->exists()) {
            CmsArticle::query()->create($base + ['title' => '移动新闻', 'slug' => 'mobile-news', 'published_at' => now()->subDay()]);
        }
        if (! CmsCase::query()->published()->exists()) {
            CmsCase::query()->create($base + ['title' => '移动案例', 'slug' => 'mobile-case', 'client' => '演示客户']);
        }
    }

    /** @param  array<string, mixed>  $template */
    private function renderTemplateShow(array $template): string
    {
        return FrontView::page('front.templates.show', [
            'adminPath' => 'demo-admin',
            'template' => $template,
            'prompt' => 'prompt',
            'templates' => [$template],
            'currentSkin' => null,
        ])->render();
    }

    private function enableVisualEdit(): void
    {
        $site = SiteSetting::query()->first() ?? new SiteSetting;
        $site->visual_edit_enabled = true;
        $site->save();
        Once::flush();
    }

    /** @param  list<string>  $fields */
    private function assertVisualEdit(string $url, array $fields): void
    {
        $html = (string) $this->mobile($url.'?ve=1')->assertOk()->getContent();
        $this->assertStringContainsString('data-jf-view="mobile"', $html);
        foreach ($fields as $field) {
            $this->assertStringContainsString('data-ve-edit="'.$field.'"', $html);
        }
        $this->assertStringContainsString('id="jalen-ve-bar"', $html);
        $head = substr($html, 0, (int) strpos($html, '</head>'));
        $this->assertStringContainsString('data-jalen-ve="sheet"', $head);
        $this->assertStringContainsString('JalenVisualEdit.init', $html);
    }
}
