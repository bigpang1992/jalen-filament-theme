<?php

namespace Tests\Feature;

use App\Models\Cms\CmsPage;
use App\Models\Landing\LandingPage;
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
        $this->get('/zh_CN/templates')
            ->assertOk()
            ->assertSee('科技产品 · 科技感', false)
            ->assertSee('css/front-templates.css', false)
            ->assertDontSee('制造企业官网', false)
            ->assertDontSee('产品试用落地页', false)
            ->assertDontSee('cdn.tailwindcss.com', false);

        $this->get('/zh_CN/templates/tech-aurora')->assertOk()->assertSee('下一代边缘算力', false);
        $this->get('/zh_CN/templates/official-corp')->assertNotFound();
        $this->get('/zh_CN/templates/landing-trial')->assertNotFound();
    }

    public function test_official_templates_are_hidden(): void
    {
        SiteRuntime::setKind(SiteKind::OFFICIAL);
        Once::flush();

        $this->get('/zh_CN/templates')->assertNotFound();
        $this->get('/zh_CN/templates/official-corp')->assertNotFound();
        $this->get('/zh_CN/docs')->assertNotFound();
        $this->get('/zh_CN/ai')->assertNotFound();
    }

    public function test_landing_templates_are_hidden(): void
    {
        SiteRuntime::setKind(SiteKind::LANDING);
        Once::flush();

        $this->get('/zh_CN/templates')->assertNotFound();
        $this->get('/zh_CN/templates/landing-course')->assertNotFound();
        $this->get('/zh_CN/ai')->assertNotFound();
    }

    public function test_shop_templates_are_hidden(): void
    {
        SiteRuntime::setKind(SiteKind::SHOP);
        Once::flush();

        $this->get('/zh_CN/templates')->assertNotFound();
        $this->get('/zh_CN/templates/shop-mall')->assertNotFound();
        $this->get('/zh_CN/docs')->assertNotFound();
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
            ->post('/zh_CN/templates/official-corp/apply')
            ->assertRedirect('/zh_CN');

        Once::flush();

        $this->assertSame('official-corp', FrontSkin::currentSlug());
        $this->assertSame(
            '专业的甘氨酸研发生产地',
            CmsPage::query()->where('slug', 'home')->value('title'),
        );

        $this->get('/zh_CN')
            ->assertOk()
            ->assertSee('专业的甘氨酸研发生产地', false)
            ->assertSee('建设项目环境影响评价公示', false)
            ->assertDontSee('把业务讲清楚的官网', false);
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
            ->post('/zh_CN/templates/landing-course/apply')
            ->assertRedirect('/zh_CN');

        Once::flush();

        $home = LandingPage::query()->where('is_home', true)->first();
        $this->assertNotNull($home);
        $this->assertSame('landing-course', $home->skin);
        $this->assertSame('提交报名意向', $home->blocks['form']['title'] ?? null);

        $this->get('/zh_CN')
            ->assertOk()
            ->assertSee('先看适不适合你，再提交报名意向', false)
            ->assertSee('提交报名意向', false)
            ->assertDontSee('留下需求，我们安排一次演示', false);
    }

    public function test_finished_kinds_hide_template_catalog_in_every_locale(): void
    {
        SiteRuntime::setKind(SiteKind::OFFICIAL);
        Once::flush();

        foreach (['zh_CN', 'zh_TW', 'en', 'es', 'fr', 'de', 'ja'] as $locale) {
            $this->get('/'.$locale.'/templates')->assertNotFound();
            $this->get('/'.$locale.'/templates/official-tech')->assertNotFound();
        }

        SiteRuntime::setKind(SiteKind::LANDING);
        Once::flush();

        foreach (['zh_CN', 'en', 'ja', 'fr', 'de'] as $locale) {
            $this->get('/'.$locale.'/templates/landing-trial')->assertNotFound();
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
