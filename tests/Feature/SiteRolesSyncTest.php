<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\SiteKind;
use App\Support\SiteRoles;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Once;
use Jalen\FilamentTheme\Foundation\Models\AdminMenu;
use Jalen\FilamentTheme\Foundation\Models\AdminPermission;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Tests\TestCase;

final class SiteRolesSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_official_kind_creates_expected_roles_with_permissions_and_menus(): void
    {
        SiteRuntime::setKind(SiteKind::OFFICIAL);
        Once::flush();
        SiteRuntime::syncPermissions();

        $editor = AdminRole::query()->where('slug', 'content_editor')->firstOrFail();
        $this->assertTrue($editor->permissions()->where('slug', 'cms.update')->exists());
        $this->assertFalse($editor->permissions()->where('slug', 'shop.view')->exists());
        $this->assertTrue($editor->menus()->where('uri', 'cms/pages')->exists());

        $handler = AdminRole::query()->where('slug', 'inquiry_handler')->firstOrFail();
        $this->assertTrue($handler->permissions()->where('slug', 'cms_inquiries.update')->exists());
        $this->assertFalse($handler->permissions()->where('slug', 'cms.delete')->exists());

        $auditor = AdminRole::query()->where('slug', 'auditor')->firstOrFail();
        $this->assertFalse($auditor->permissions()->where('slug', 'cms.delete')->exists());
    }

    public function test_landing_kind_creates_lead_manager_role(): void
    {
        SiteRuntime::setKind(SiteKind::LANDING);
        Once::flush();
        SiteRuntime::syncPermissions();

        $leadManager = AdminRole::query()->where('slug', 'lead_manager')->firstOrFail();
        $this->assertTrue($leadManager->permissions()->where('slug', 'landing_leads.update')->exists());
        $this->assertTrue($leadManager->menus()->where('uri', 'landing/leads')->exists());
    }

    public function test_forum_shop_kind_creates_roles_and_includes_parent_menus(): void
    {
        SiteRuntime::setKind(SiteKind::FORUM_SHOP);
        Once::flush();
        SiteRuntime::syncPermissions();

        $mod = AdminRole::query()->where('slug', 'forum_moderator')->firstOrFail();
        $this->assertTrue($mod->permissions()->where('slug', 'forum.delete')->exists());
        $this->assertFalse($mod->permissions()->where('slug', 'shop.delete')->exists());
        $this->assertTrue($mod->menus()->where('uri', 'forum/cluster-moderation')->exists());

        $membersParent = AdminMenu::query()->where('title', '会员')->where('parent_id', 0)->first();
        if ($membersParent !== null) {
            $this->assertTrue($mod->menus()->where('admin_menu.id', $membersParent->id)->exists());
        }

        $finance = AdminRole::query()->where('slug', 'finance_viewer')->firstOrFail();
        $this->assertTrue($finance->permissions()->where('slug', 'shop.view')->exists());
        $this->assertFalse($finance->permissions()->where('slug', 'shop.update')->exists());
        $this->assertTrue($finance->menus()->where('uri', 'shop/cluster-orders')->exists());
    }

    public function test_sync_preserves_manual_role_permission_edits(): void
    {
        SiteRuntime::setKind(SiteKind::SHOP);
        Once::flush();
        SiteRuntime::syncPermissions();

        $role = AdminRole::query()->where('slug', 'order_fulfillment')->firstOrFail();
        $viewPermId = AdminPermission::query()->where('slug', 'shop.view')->value('id');
        DB::table('admin_role_permissions')->where('role_id', $role->id)->delete();
        DB::table('admin_role_permissions')->insert([
            'role_id' => $role->id,
            'permission_id' => $viewPermId,
        ]);

        SiteRoles::sync(SiteKind::SHOP);

        $this->assertSame(
            ['shop.view'],
            $role->fresh()->permissions()->pluck('slug')->all(),
        );
    }
}
