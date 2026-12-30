<?php

declare(strict_types=1);

namespace Jalen\FilamentTheme\Foundation\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Jalen\FilamentTheme\Foundation\Models\AdminPermission;

/**
 * Foundation RBAC 关联表读写入口（单一真源），避免宿主应用直接 DB::table('admin_role_*')。
 */
final class RbacAssignmentService
{
    public static function copyPermissionToRoles(string $fromSlug, string $toSlug): void
    {
        if (! Schema::hasTable('admin_permissions') || ! Schema::hasTable('admin_role_permissions')) {
            return;
        }

        $from = AdminPermission::query()->where('slug', $fromSlug)->value('id');
        $to = AdminPermission::query()->where('slug', $toSlug)->value('id');
        if (! $from || ! $to) {
            return;
        }

        $rows = [];
        foreach (DB::table('admin_role_permissions')->where('permission_id', $from)->pluck('role_id') as $roleId) {
            $rows[] = ['role_id' => (int) $roleId, 'permission_id' => (int) $to];
        }
        if ($rows !== []) {
            DB::table('admin_role_permissions')->insertOrIgnore($rows);
        }
    }

    /** @param  list<int>  $permissionIds */
    public static function assignPermissionsIfEmpty(int $roleId, array $permissionIds): void
    {
        if ($permissionIds === [] || ! Schema::hasTable('admin_role_permissions')) {
            return;
        }
        if (DB::table('admin_role_permissions')->where('role_id', $roleId)->exists()) {
            return;
        }

        $rows = [];
        foreach (array_unique($permissionIds) as $permId) {
            $rows[] = [
                'role_id' => $roleId,
                'permission_id' => (int) $permId,
            ];
        }
        DB::table('admin_role_permissions')->insert($rows);
    }

    /** @param  list<int>  $menuIds */
    public static function assignMenusIfEmpty(int $roleId, array $menuIds): void
    {
        if ($menuIds === [] || ! Schema::hasTable('admin_role_menu')) {
            return;
        }
        if (DB::table('admin_role_menu')->where('role_id', $roleId)->exists()) {
            return;
        }

        $now = now();
        DB::table('admin_role_menu')->insert(array_map(
            static fn (int $menuId): array => [
                'role_id' => $roleId,
                'menu_id' => $menuId,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            array_values(array_unique($menuIds)),
        ));
    }

    /** @param  list<int>  $menuIds */
    public static function ensureRoleHasMenus(int $roleId, array $menuIds): void
    {
        if ($menuIds === [] || ! Schema::hasTable('admin_role_menu')) {
            return;
        }

        $existing = DB::table('admin_role_menu')
            ->where('role_id', $roleId)
            ->whereIn('menu_id', $menuIds)
            ->pluck('menu_id')
            ->all();
        $missing = array_values(array_diff(array_unique($menuIds), array_map('intval', $existing)));
        if ($missing === []) {
            return;
        }

        $now = now();
        DB::table('admin_role_menu')->insert(array_map(
            static fn (int $menuId): array => [
                'role_id' => $roleId,
                'menu_id' => $menuId,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $missing,
        ));
    }
}
