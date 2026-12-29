<?php

namespace Tests\Feature;

use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Jalen\FilamentTheme\Foundation\Models\AdminMenu;
use Jalen\FilamentTheme\Foundation\Models\AdminPermission;
use Jalen\FilamentTheme\Foundation\Resources\AdminMenus\AdminMenuResource;
use Jalen\FilamentTheme\Foundation\Resources\AdminPermissions\AdminPermissionResource;
use Tests\TestCase;

class SiteModuleRbacSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_official_hides_shop_rbac_and_keeps_custom_rows(): void
    {
        $customPermission = AdminPermission::query()->create([
            'name' => '自定义导出',
            'slug' => 'reports.export',
            'order' => 900,
            'parent_id' => 0,
        ]);
        $customMenu = AdminMenu::query()->create([
            'parent_id' => 0,
            'order' => 900,
            'title' => '自定义入口',
            'uri' => 'custom-reports',
            'extension' => '',
            'show' => 1,
        ]);

        SiteRuntime::setKind(SiteKind::OFFICIAL);
        Once::flush();
        SiteRuntime::syncPermissions();

        $this->assertTrue(AdminPermission::query()->where('slug', 'shop.view')->exists());
        $this->assertTrue(AdminPermission::query()->where('slug', 'cms.view')->exists());
        $this->assertFalse(
            AdminPermissionResource::getEloquentQuery()->where('slug', 'shop.view')->exists()
        );
        $this->assertTrue(
            AdminPermissionResource::getEloquentQuery()->where('slug', 'cms.view')->exists()
        );
        $this->assertTrue(
            AdminPermissionResource::getEloquentQuery()->where('id', $customPermission->id)->exists()
        );

        $this->assertTrue(AdminMenu::query()->where('uri', 'shop/cluster-catalog')->exists());
        $this->assertTrue(AdminMenu::query()->where('uri', 'cms/pages')->where('show', 1)->exists());
        $this->assertFalse(
            AdminMenuResource::getEloquentQuery()->where('uri', 'shop/cluster-catalog')->exists()
        );
        $this->assertTrue(
            AdminMenuResource::getEloquentQuery()->where('uri', 'cms/pages')->exists()
        );
        $this->assertTrue(
            AdminMenuResource::getEloquentQuery()->where('id', $customMenu->id)->exists()
        );
        $this->assertFalse(
            AdminMenuResource::getEloquentQuery()->where('uri', 'landing/pages')->exists()
        );
    }

    public function test_switch_to_shop_shows_shop_and_hides_cms(): void
    {
        SiteRuntime::setKind(SiteKind::OFFICIAL);
        SiteRuntime::setKind(SiteKind::SHOP);
        Once::flush();
        SiteRuntime::syncPermissions();

        $this->assertTrue(
            AdminPermissionResource::getEloquentQuery()->where('slug', 'shop.view')->exists()
        );
        $this->assertFalse(
            AdminPermissionResource::getEloquentQuery()->where('slug', 'cms.view')->exists()
        );
        $this->assertTrue(AdminPermission::query()->where('slug', 'cms.view')->exists());

        $this->assertTrue(
            AdminMenuResource::getEloquentQuery()->where('uri', 'shop/cluster-catalog')->exists()
        );
        $this->assertTrue(
            AdminMenu::query()->where('uri', 'shop/cluster-catalog')->where('show', 1)->exists()
        );
        $this->assertFalse(
            AdminMenuResource::getEloquentQuery()->where('uri', 'cms/pages')->exists()
        );
        $this->assertTrue(
            AdminMenu::query()->where('uri', 'cms/pages')->where('show', 0)->exists()
        );
    }

    public function test_switch_back_to_official_restores_cms_rbac(): void
    {
        SiteRuntime::setKind(SiteKind::SHOP);
        SiteRuntime::setKind(SiteKind::OFFICIAL);
        Once::flush();
        SiteRuntime::syncPermissions();

        $this->assertTrue(
            AdminPermissionResource::getEloquentQuery()->where('slug', 'cms.view')->exists()
        );
        $this->assertFalse(
            AdminPermissionResource::getEloquentQuery()->where('slug', 'shop.view')->exists()
        );
        $this->assertTrue(
            AdminMenuResource::getEloquentQuery()->where('uri', 'cms/pages')->exists()
        );
        $this->assertFalse(
            AdminMenuResource::getEloquentQuery()->where('uri', 'shop/cluster-catalog')->exists()
        );
        $this->assertTrue(AdminMenu::query()->where('uri', 'users')->exists());
        $this->assertTrue(
            AdminMenuResource::getEloquentQuery()->where('uri', 'users')->exists()
        );
    }
}
