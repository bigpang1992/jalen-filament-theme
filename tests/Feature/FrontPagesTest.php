<?php

namespace Tests\Feature;

use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;
use Tests\TestCase;

class FrontPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_serves_default_locale_without_redirect(): void
    {
        $this->withHeader('Accept-Language', 'zh-CN,zh;q=0.9')
            ->get('/')
            ->assertOk()
            ->assertSee('css/front.css', false);
    }

    public function test_root_ignores_accept_language_for_default_unprefixed_url(): void
    {
        $this->withHeader('Accept-Language', 'en-US,en;q=0.9')
            ->get('/')
            ->assertOk()
            ->assertSee('首页');
    }

    public function test_home_returns_ok(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('css/front.css', false)
            ->assertDontSee('cdn.tailwindcss.com', false)
            ->assertDontSee('fonts.googleapis.com', false);
    }

    public function test_about_returns_ok(): void
    {
        $this->get('/about')->assertOk();
        $this->get('/en/about')->assertOk();
        $this->getWithLocalePrefix('/zh_CN/about')->assertRedirect('/about');
    }

    public function test_rtl_locale_sets_dir(): void
    {
        SiteRuntime::setFrontLocales(true, 'zh_CN', ['zh_CN', 'en', 'ar']);
        Once::flush();
        $this->get('/ar')->assertOk()->assertSee('dir="rtl"', false);
    }

    public function test_layout_has_canonical_hreflang_and_og(): void
    {
        $this->get('/en/about')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/en/about').'">', false)
            ->assertSee('hreflang="x-default"', false)
            ->assertSee('href="'.url('/about').'"', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('property="og:locale" content="en_US"', false)
            ->assertSee('property="og:locale:alternate"', false)
            ->assertSee('name="robots" content="index, follow"', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('name="twitter:title"', false);

        $this->get('/about')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/about').'">', false)
            ->assertDontSee('/zh_CN/about', false);
    }

    public function test_sitemap_lists_localized_pages(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>'.url('/en/about').'</loc>', false)
            ->assertSee('<loc>'.url('/about').'</loc>', false)
            ->assertSee('/docs', false)
            ->assertSee('xhtml:link rel="alternate"', false)
            ->assertSee('hreflang="x-default"', false)
            ->assertDontSee('/cart', false)
            ->assertDontSee('/login', false);
    }

    public function test_robots_txt_points_to_sitemap_and_blocks_admin(): void
    {
        $admin = trim((string) config('jalen-foundation.admin_path', 'admin'), '/');

        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Sitemap: '.url('/sitemap.xml'), false)
            ->assertSee('Disallow: /'.$admin, false)
            ->assertSee('Disallow: /cart', false)
            ->assertSee('Disallow: /zh_CN/cart', false)
            ->assertSee('Disallow: /en/account', false);
    }

    public function test_announcement_bar_and_maintenance_mode(): void
    {
        $site = SiteSetting::query()->create(['announcement' => '今晚 22 点升级']);
        Once::flush();
        $this->get('/')->assertOk()->assertSee('今晚 22 点升级');

        $site->update(['front_maintenance' => true, 'maintenance_message' => '维护中，稍后再来']);
        Once::flush();

        $this->get('/about')->assertStatus(503)->assertSee('维护中，稍后再来');
    }
}
