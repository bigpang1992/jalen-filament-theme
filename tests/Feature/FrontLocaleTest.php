<?php

namespace Tests\Feature;

use App\Models\Cms\CmsPage;
use App\Support\FrontLocale;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Tests\TestCase;

class FrontLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_unprefixed_home_redirects_to_locale(): void
    {
        $this->withHeader('Accept-Language', 'zh-CN,zh;q=0.9')
            ->get('/')
            ->assertRedirect('/zh_CN');
    }

    public function test_accept_language_zh_tw_does_not_collapse_to_zh_cn(): void
    {
        $this->withHeader('Accept-Language', 'zh-TW,zh;q=0.9')
            ->get('/')
            ->assertRedirect('/zh_TW');
    }

    public function test_accept_language_ja_redirects_to_ja(): void
    {
        $this->withHeader('Accept-Language', 'ja,en;q=0.8')
            ->get('/')
            ->assertRedirect('/ja');
    }

    public function test_locale_switcher_lists_required_languages(): void
    {
        $html = $this->get('/zh_CN')->assertOk()->getContent();

        foreach (['zh_CN', 'zh_TW', 'en', 'es', 'fr', 'de', 'ja'] as $code) {
            $this->assertStringContainsString(FrontLocale::label($code), $html);
            $this->assertStringContainsString('/'.$code, $html);
        }

        $this->assertStringContainsString('العربية', $html);
    }

    public function test_required_locales_render_home_with_styles(): void
    {
        $this->get('/zh_CN')->assertOk()->assertSee('css/front.css', false)->assertSee('首页');
        $this->get('/zh_TW')->assertOk()->assertSee('css/front.css', false)->assertSee('首頁')->assertDontSee('跳到主内容');
        $this->get('/en')->assertOk()->assertSee('Home');
        $this->get('/ja')->assertOk()->assertSee('css/front.css', false)->assertSee('ホーム');
        $this->get('/es')->assertOk()->assertSee('Inicio');
        $this->get('/fr')->assertOk()->assertSee('Accueil');
        $this->get('/de')->assertOk()->assertSee('Start');
    }

    public function test_legacy_about_keeps_unprefixed_redirect(): void
    {
        $this->withHeader('Accept-Language', 'en')->get('/about')->assertRedirect('/en/about');
    }

    public function test_official_pages_switch_language_without_error(): void
    {
        SiteRuntime::setKind(SiteKind::OFFICIAL);
        Once::flush();

        $this->get('/zh_CN/news')->assertOk()->assertSee('新闻');
        $this->get('/zh_TW/news')->assertOk()->assertSee('新聞')->assertSee('建設項目環境影響評價公示');
        $this->get('/en/news')->assertOk()->assertSee('News')->assertSee('Notice on environmental impact assessment');
        $this->get('/ja/news')->assertOk()->assertSee('ニュース')->assertSee('建設項目の環境影響評価公示');
        $this->get('/zh_TW/about')->assertOk()->assertSee('關於我們');
        $this->get('/ja/contact')->assertOk()->assertSee('お問い合わせ')->assertSee('氏名');
        $this->get('/es/cases')->assertOk()->assertSee('Casos');
        $this->get('/fr/pages/services')->assertOk()->assertSee('Notre façon de travailler');
        $this->get('/de')->assertOk()->assertSee('Ein Glycin-Hersteller mit Fokus auf Entwicklung und Produktion');
        $this->get('/en')->assertOk()->assertSee('Donghua Jinlong')->assertDontSee('Shijiazhuang Donghua Jinlong Chemical');
    }

    public function test_missing_content_translation_falls_back_without_500(): void
    {
        SiteRuntime::setKind(SiteKind::OFFICIAL);
        Once::flush();

        CmsPage::query()->where('slug', 'about')->update(['i18n' => null]);

        $this->get('/ja/about')->assertOk()->assertSee('css/front.css', false);
        $this->get('/zh_TW/about')->assertOk();
    }

    public function test_landing_pages_switch_language(): void
    {
        SiteRuntime::setKind(SiteKind::LANDING);
        Once::flush();

        $this->get('/zh_CN')->assertOk()->assertSee('留下需求', false);
        $this->get('/zh_TW')->assertOk()->assertSee('留下需求，我們安排一次演示');
        $this->get('/en')->assertOk()->assertSee('Leave a request and we will schedule a demo');
        $this->get('/ja')->assertOk()->assertSee('要件を残してください。デモを手配します');
        $this->get('/ja/lp/event')->assertOk()->assertSee('次回の席を押さえる')->assertSee('css/front-site.css', false);
        $this->get('/es/lp/trial')->assertOk()->assertSee('Deja tu necesidad y agendamos una demo');
    }
}
