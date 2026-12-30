<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Shop\Customer;
use App\Models\Shop\Product;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Laravel\Pennant\Feature;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class LaravelPackagesIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_health_exposes_pennant_feature_flags(): void
    {
        SiteRuntime::setKind(SiteKind::SHOP, false);
        Once::flush();
        Feature::purge();

        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'site_kind' => SiteKind::SHOP,
                'features' => [
                    'shop_storefront' => true,
                    'forum_community' => false,
                ],
            ]);
    }

    public function test_api_search_uses_scout_database_driver(): void
    {
        config(['scout.driver' => 'database']);
        SiteRuntime::setKind(SiteKind::SHOP, false);
        Once::flush();

        Product::query()->create([
            'name' => 'Scout测试台灯',
            'slug' => 'scout-test-lamp',
            'sku' => 'SCOUT-LAMP-01',
            'price' => 99,
            'is_visible' => true,
        ]);

        $this->getJson('/api/v1/search?q=')
            ->assertStatus(422);

        $this->getJson('/api/v1/search?q=Scout测试台灯')
            ->assertOk()
            ->assertJsonPath('results.products.0.title', 'Scout测试台灯');
    }

    public function test_sanctum_protects_api_me_endpoint(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();

        $customer = Customer::factory()->create([
            'name' => 'API 会员',
            'email' => 'api-member@example.com',
        ]);

        Sanctum::actingAs($customer);

        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertJson([
                'id' => $customer->id,
                'name' => 'API 会员',
                'email' => 'api-member@example.com',
                'type' => 'Customer',
            ]);
    }

    public function test_pulse_is_restricted_to_admin_with_ops_permission(): void
    {
        $this->get('/pulse')->assertForbidden();

        $nobody = AdminUser::query()->create([
            'username' => 'pulse_nobody',
            'password' => 'password',
            'name' => 'Nobody',
        ]);
        $this->actingAs($nobody, 'admin')
            ->get('/pulse')
            ->assertForbidden();

        $admin = AdminUser::query()->create([
            'username' => 'pulse_admin',
            'password' => 'password',
            'name' => 'Admin',
        ]);
        $admin->roles()->attach(AdminRole::query()->firstOrCreate(
            ['slug' => 'administrator'],
            ['name' => 'Administrator'],
        ));

        $this->actingAs($admin, 'admin')
            ->get('/pulse')
            ->assertOk();
    }
}
