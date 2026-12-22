<?php

namespace Tests\Feature;

use App\Filament\Resources\Cms\Pages\CmsPageResource;
use App\Filament\Resources\Shop\Brands\BrandResource;
use App\Mail\FrontLeadNotice;
use App\Support\AppModules;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Once;
use Tests\TestCase;

class SiteModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_kind_is_starter_with_demo_modules(): void
    {
        $this->assertSame(SiteKind::STARTER, SiteKind::current());
        $this->assertTrue(AppModules::enabled('shop'));
        $this->assertTrue(AppModules::enabled('blog'));
        $this->assertFalse(AppModules::enabled('cms'));
        $this->assertTrue(BrandResource::isDiscovered());
        $this->assertFalse(CmsPageResource::isDiscovered());
    }

    public function test_switch_to_official_enables_cms_and_hides_shop(): void
    {
        SiteRuntime::setKind(SiteKind::OFFICIAL);
        Once::flush();
        AppModules::applyRuntimeConfig();

        $this->assertSame(SiteKind::OFFICIAL, SiteKind::current());
        $this->assertTrue(AppModules::enabled('cms'));
        $this->assertFalse(AppModules::enabled('shop'));
        $this->assertFalse(AppModules::enabled('hr'));
        $this->assertTrue(CmsPageResource::isDiscovered());
        $this->assertFalse(BrandResource::isDiscovered());

        $this->get('/zh_CN')->assertOk()->assertSee('css/front.css', false)->assertSee('专业的甘氨酸研发生产地')->assertDontSee('Jalen优选演示商城', false);
        $this->get('/zh_CN/news')->assertOk();
        $this->get('/zh_CN/products')->assertOk();
        $this->get('/zh_CN/cases')->assertOk();
        $this->get('/zh_CN/contact')->assertOk()->assertSee('演示园区科创路18号')->assertSee('400-000-1979')->assertSee('donghua@example.com')->assertDontSee('glycine.com.cn')->assertDontSee('合作伙伴示例');
        $this->get('/en/contact')->assertOk()->assertSee('We receive visits and written inquiries on weekdays', false);
        $this->get('/zh_CN/about')->assertOk()->assertSee('关于我们')->assertSee('1979')->assertSee('ISO 9001');
        $this->get('/zh_CN/pages/careers')->assertOk()->assertSee('加入我们');
        $this->get('/zh_CN/pages/sustainability')->assertOk()->assertSee('可持续发展');
        $this->get('/zh_CN/pages/services')->assertOk();
    }

    public function test_official_contact_form_creates_inquiry(): void
    {
        SiteRuntime::setKind(SiteKind::OFFICIAL);
        Once::flush();
        Mail::fake();

        $this->from('/zh_CN/contact')
            ->post('/zh_CN/contact', [
                'name' => '测试访客',
                'phone' => '13800000000',
                'email' => 'guest@example.com',
                'subject' => '合作',
                'message' => '想了解官网搭建。',
            ])
            ->assertRedirect('/zh_CN/contact');

        $this->assertDatabaseHas('cms_inquiries', [
            'name' => '测试访客',
            'status' => 'new',
        ]);
        Mail::assertQueued(FrontLeadNotice::class, fn (FrontLeadNotice $mail): bool => $mail->hasTo('donghua@example.com'));
    }

    public function test_switch_to_landing_serves_page_and_accepts_lead(): void
    {
        SiteRuntime::setKind(SiteKind::LANDING);
        Once::flush();
        AppModules::applyRuntimeConfig();

        $this->assertTrue(AppModules::enabled('landing'));
        $this->assertFalse(AppModules::enabled('shop'));
        Mail::fake();

        $this->get('/zh_CN')->assertOk()->assertSee('留下需求', false);
        $this->get('/zh_CN/lp/trial')->assertOk()->assertSee('css/front-site.css', false);
        $this->get('/zh_CN/lp/event')->assertOk();

        $this->from('/zh_CN/lp/trial')
            ->post('/zh_CN/lp/trial', [
                'name' => '线索甲',
                'phone' => '13900000000',
                'email' => 'lead@example.com',
                'message' => '预约演示',
            ])
            ->assertRedirect('/zh_CN/lp/trial');

        $this->assertDatabaseHas('landing_leads', [
            'name' => '线索甲',
            'status' => 'new',
        ]);
        Mail::assertQueued(FrontLeadNotice::class);
    }

    public function test_switch_back_to_starter_restores_demo_front(): void
    {
        SiteRuntime::setKind(SiteKind::OFFICIAL);
        SiteRuntime::setKind(SiteKind::STARTER, false);
        Once::flush();
        AppModules::applyRuntimeConfig();

        $this->assertTrue(AppModules::enabled('shop'));
        $this->assertFalse(AppModules::enabled('cms'));
        $this->get('/zh_CN')->assertOk()->assertSee('浏览行业模板');
        $this->get('/zh_CN/news')->assertNotFound();
        $this->get('/zh_CN/lp/trial')->assertNotFound();
    }

    public function test_sitemap_includes_official_content(): void
    {
        SiteRuntime::setKind(SiteKind::OFFICIAL);
        Once::flush();

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('/zh_CN/news/eia-notice', false)
            ->assertSee('/zh_CN/products/glycine-industrial', false)
            ->assertSee('/zh_CN/cases/cafe-brand', false)
            ->assertSee('/zh_CN/pages/services', false)
            ->assertSee('/zh_CN/pages/sustainability', false);
    }
}
