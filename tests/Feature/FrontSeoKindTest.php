<?php

namespace Tests\Feature;

use App\Support\AppModules;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;
use Tests\TestCase;

class FrontSeoKindTest extends TestCase
{
    use RefreshDatabase;

    public function test_official_sitemap_indexes_content_and_hides_starter_guides(): void
    {
        $this->become(SiteKind::OFFICIAL);
        $admin = trim((string) config('jalen-foundation.admin_path'), '/');

        $this->get('/')
            ->assertOk()
            ->assertSee('name="robots" content="index, follow"', false)
            ->assertDontSee('/'.$admin, false);

        $this->get('/docs')->assertNotFound();
        $this->get('/ai')->assertNotFound();
        $this->get('/templates')->assertNotFound();

        $this->get('/news/eia-notice')
            ->assertOk()
            ->assertSee('"@type":"Article"', false)
            ->assertSee('summary_large_image', false);

        $this->get('/news?page=2')
            ->assertOk()
            ->assertSee('name="robots" content="noindex, follow"', false)
            ->assertSee('<link rel="canonical" href="'.url('/news').'">', false);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('/news/eia-notice', false)
            ->assertSee('/products/glycine-industrial', false)
            ->assertDontSee('/docs', false)
            ->assertDontSee('/templates', false)
            ->assertDontSee('/ai', false);
    }

    public function test_shop_private_pages_stay_out_of_the_index(): void
    {
        $this->become(SiteKind::SHOP);

        $this->get('/')->assertOk()->assertSee('name="robots" content="index, follow"', false);
        $this->get('/docs')->assertNotFound();
        $this->get('/cart')->assertOk()->assertSee('noindex, nofollow', false);
        $this->get('/login')->assertOk()->assertSee('noindex, nofollow', false);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee('/docs', false)
            ->assertDontSee('/cart', false)
            ->assertDontSee('/login', false)
            ->assertDontSee('/forgot', false)
            ->assertSee('/products/', false);
    }

    public function test_landing_sitemap_skips_starter_pages(): void
    {
        $this->become(SiteKind::LANDING);

        $this->get('/')->assertOk()->assertSee('"@type":"FAQPage"', false);
        $this->get('/docs')->assertNotFound();
        $this->get('/templates')->assertNotFound();

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('/lp/', false)
            ->assertDontSee('/docs', false)
            ->assertDontSee('/templates', false)
            ->assertDontSee('/ai', false);
    }

    public function test_visual_edit_patches_official_home_and_landing_hero(): void
    {
        $admin = AdminUser::query()->create([
            'username' => 've_editor',
            'password' => 'Right#Pass2026',
            'name' => 'Editor',
        ]);
        $role = AdminRole::query()->firstOrCreate(['slug' => 'administrator'], ['name' => 'Administrator']);
        $admin->roles()->attach($role);

        $this->become(SiteKind::OFFICIAL);
        $this->get('/?ve=1')->assertOk()->assertDontSee('data-ve-edit=', false);

        $this->actingAs($admin, 'admin')
            ->postJson('/visual-edit/official-home', [
                'patches' => ['home.title' => '开关关闭'],
            ])
            ->assertForbidden();

        $site = SiteSetting::query()->firstOrFail();
        $site->visual_edit_enabled = true;
        $site->save();
        Once::flush();

        $this->actingAs($admin, 'admin')
            ->get('/?ve=1')
            ->assertOk()
            ->assertSee('data-ve-edit="home.title"', false);

        $this->actingAs($admin, 'admin')
            ->postJson('/visual-edit/official-home', [
                'patches' => ['home.title' => '可视化标题甲'],
            ])
            ->assertOk()
            ->assertJsonPath('data.updated', 1);

        Once::flush();
        $this->get('/')->assertOk()->assertSee('可视化标题甲');

        auth('admin')->logout();
        $this->flushSession();
        $this->postJson('/visual-edit/official-home', [
            'patches' => ['home.title' => '未登录'],
        ])->assertForbidden();

        $this->become(SiteKind::LANDING);
        $site = SiteSetting::query()->first() ?? new SiteSetting();
        $site->visual_edit_enabled = true;
        $site->save();
        Once::flush();
        $this->actingAs($admin, 'admin')
            ->postJson('/visual-edit/landing/trial', [
                'patches' => ['hero.headline' => '可视化主视觉乙'],
            ])
            ->assertOk()
            ->assertJsonPath('data.updated', 1);

        Once::flush();
        $this->get('/lp/trial')->assertOk()->assertSee('可视化主视觉乙');
    }

    private function become(string $kind): void
    {
        SiteRuntime::setKind($kind);
        Once::flush();
        AppModules::applyRuntimeConfig();
    }
}
