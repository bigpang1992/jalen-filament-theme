<?php

namespace Tests\Feature;

use App\Models\Cms\CmsPage;
use App\Support\FrontSkin;
use App\Support\FrontTemplates;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Tests\TestCase;

class SiteKindTemplatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_starter_templates_keep_industry_styles(): void
    {
        $this->get('/templates')
            ->assertOk()
            ->assertSee('科技产品 · 科技感', false)
            ->assertSee('css/front-templates.css', false)
            ->assertDontSee('制造企业官网', false)
            ->assertDontSee('产品试用落地页', false)
            ->assertDontSee('cdn.tailwindcss.com', false);

        $this->get('/templates/tech-aurora')->assertOk()->assertSee('下一代边缘算力', false);
        $this->get('/templates/official-corp')->assertNotFound();
        $this->get('/templates/landing-trial')->assertNotFound();
    }

    public function test_official_templates_are_hidden(): void
    {
        SiteRuntime::setKind(SiteKind::OFFICIAL);
        Once::flush();

        $this->get('/templates')->assertNotFound();
        $this->get('/templates/official-corp')->assertNotFound();
        $this->post('/templates/official-corp/apply')->assertNotFound();
        $this->get('/docs')->assertNotFound();
        $this->get('/ai')->assertNotFound();
    }

    public function test_landing_templates_are_hidden(): void
    {
        SiteRuntime::setKind(SiteKind::LANDING);
        Once::flush();

        $this->get('/templates')->assertNotFound();
        $this->get('/templates/landing-course')->assertNotFound();
        $this->get('/ai')->assertNotFound();
    }

    public function test_shop_templates_are_hidden(): void
    {
        SiteRuntime::setKind(SiteKind::SHOP);
        Once::flush();

        $this->get('/templates')->assertNotFound();
        $this->get('/templates/shop-mall')->assertNotFound();
        $this->get('/docs')->assertNotFound();
    }

    public function test_applying_official_template_rewrites_live_home(): void
    {
        SiteRuntime::setKind(SiteKind::OFFICIAL);
        Once::flush();

        $admin = AdminUser::query()->create([
            'username' => 'tpl_admin',
            'password' => 'password',
            'name' => 'Template Admin',
        ]);

        $this->actingAs($admin, 'admin')
            ->post('/templates/official-corp/apply')
            ->assertNotFound();

        $this->assertSame('official-corp', FrontSkin::currentSlug());
        $this->assertSame(
            '专业的甘氨酸研发生产地',
            CmsPage::query()->where('slug', 'home')->value('title'),
        );
    }

    public function test_applying_landing_template_rewrites_home_and_form(): void
    {
        SiteRuntime::setKind(SiteKind::LANDING);
        Once::flush();

        $admin = AdminUser::query()->create([
            'username' => 'tpl_admin',
            'password' => 'password',
            'name' => 'Template Admin',
        ]);

        $this->actingAs($admin, 'admin')
            ->post('/templates/landing-course/apply')
            ->assertNotFound();
    }

    public function test_finished_kinds_hide_template_catalog_in_every_locale(): void
    {
        SiteRuntime::setKind(SiteKind::OFFICIAL);
        Once::flush();

        foreach (['zh_CN', 'zh_TW', 'en', 'es', 'fr', 'de', 'ja'] as $locale) {
            $prefix = $locale === 'zh_CN' ? '' : '/'.$locale;
            $this->get($prefix.'/templates')->assertNotFound();
            $this->get($prefix.'/templates/official-tech')->assertNotFound();
        }
        $this->getWithLocalePrefix('/zh_CN/templates')->assertRedirect('/templates');

        SiteRuntime::setKind(SiteKind::LANDING);
        Once::flush();

        foreach (['zh_CN', 'en', 'ja', 'fr', 'de'] as $locale) {
            $prefix = $locale === 'zh_CN' ? '' : '/'.$locale;
            $this->get($prefix.'/templates/landing-trial')->assertNotFound();
        }
    }

    public function test_template_catalogs_do_not_share_home_copy(): void
    {
        $starter = FrontTemplates::find('tech-aurora', SiteKind::STARTER);
        $official = FrontTemplates::find('official-corp', SiteKind::OFFICIAL);
        $landing = FrontTemplates::find('landing-trial', SiteKind::LANDING);

        $this->assertNotNull($starter);
        $this->assertNotNull($official);
        $this->assertNotNull($landing);
        $this->assertNotSame($starter['preview']['headline'], $official['preview']['headline']);
        $this->assertNotSame($official['preview']['headline'], $landing['preview']['headline']);
        $this->assertNotSame($starter['preview']['headline'], $landing['preview']['headline']);
    }
}
