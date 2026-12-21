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

    public function test_official_templates_are_company_site_shaped(): void
    {
        SiteRuntime::setKind(SiteKind::OFFICIAL);
        Once::flush();

        $this->get('/zh_CN/templates')
            ->assertOk()
            ->assertSee('制造企业官网', false)
            ->assertSee('挑选一套官网形态的模板', false)
            ->assertDontSee('科技产品 · 科技感', false)
            ->assertDontSee('产品试用落地页', false);

        $this->get('/zh_CN/templates/official-corp')
            ->assertOk()
            ->assertSee('专业的甘氨酸研发生产地', false)
            ->assertSee('关于东华金龙', false)
            ->assertSee('始于1979年', false)
            ->assertSee('探索更多', false)
            ->assertSee('新闻中心', false)
            ->assertSee('可持续发展', false)
            ->assertSee('产品中心', false)
            ->assertSee('甘氨酸', false)
            ->assertDontSee('申请试用', false);

        $this->get('/zh_CN/templates/tech-aurora')->assertNotFound();
        $this->get('/zh_CN/templates/landing-trial')->assertNotFound();
    }

    public function test_landing_templates_are_conversion_shaped(): void
    {
        SiteRuntime::setKind(SiteKind::LANDING);
        Once::flush();

        $this->get('/zh_CN/templates')
            ->assertOk()
            ->assertSee('产品试用落地页', false)
            ->assertSee('挑选一套落地页形态的模板', false)
            ->assertDontSee('制造企业官网', false)
            ->assertDontSee('科技产品 · 科技感', false);

        $this->get('/zh_CN/templates/landing-course')
            ->assertOk()
            ->assertSee('先看适不适合你，再提交报名意向', false)
            ->assertSee('提交报名意向', false);

        $this->get('/zh_CN/templates/official-corp')->assertNotFound();
        $this->get('/zh_CN/templates/tech-aurora')->assertNotFound();
        $this->get('/zh_CN/templates/shop-mall')->assertNotFound();
    }

    public function test_shop_templates_are_mall_shaped(): void
    {
        SiteRuntime::setKind(SiteKind::SHOP);
        Once::flush();

        $this->get('/zh_CN/templates')
            ->assertOk()
            ->assertSee('综合商城', false)
            ->assertSee('挑选一套电商形态的模板', false)
            ->assertDontSee('制造企业官网', false)
            ->assertDontSee('产品试用落地页', false);

        $this->get('/zh_CN/templates/shop-mall')
            ->assertOk()
            ->assertSee('Jalen优选', false)
            ->assertSee('热销榜单', false);

        $this->get('/zh_CN/templates/official-corp')->assertNotFound();
        $this->get('/zh_CN/templates/landing-trial')->assertNotFound();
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

    public function test_kind_templates_switch_language_without_error(): void
    {
        SiteRuntime::setKind(SiteKind::OFFICIAL);
        Once::flush();

        foreach (['zh_CN', 'zh_TW', 'en', 'es', 'fr', 'de', 'ja'] as $locale) {
            $this->get('/'.$locale.'/templates')->assertOk()->assertSee('css/front-templates.css', false);
            $this->get('/'.$locale.'/templates/official-tech')->assertOk();
        }

        $this->get('/en/templates/official-tech')->assertSee('Tech company website', false);
        $this->get('/ja/templates/official-tech')->assertSee('テック企業の公式サイト', false);
        $this->get('/es/templates/official-tech')->assertSee('Sitio de empresa tecnológica', false);

        SiteRuntime::setKind(SiteKind::LANDING);
        Once::flush();

        foreach (['zh_CN', 'zh_TW', 'en', 'ja'] as $locale) {
            $this->get('/'.$locale.'/templates/landing-trial')->assertOk();
        }

        $this->get('/en/templates/landing-trial')->assertSee('Product trial landing', false);
        $this->get('/ja/templates/landing-trial')->assertSee('製品トライアルの到達ページ', false);
        $this->get('/fr/templates/landing-course')->assertSee('Landing d’inscription au cours', false);
        $this->get('/de/templates/landing-booking')->assertSee('Landingpage zur Besuchsbuchung', false);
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
