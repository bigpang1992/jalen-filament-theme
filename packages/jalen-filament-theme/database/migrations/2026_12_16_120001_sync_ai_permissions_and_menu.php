<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Jalen\FilamentTheme\Foundation\Models\AdminMenu;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Support\AdminPermissions;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('admin_permissions')) {
            AdminPermissions::sync();
        }

        if (! Schema::hasTable('admin_menu')) {
            return;
        }

        if (AdminMenu::query()->where('uri', 'ai-settings')->exists()) {
            return;
        }

        $parentId = (int) (AdminMenu::query()->where('title', '系统')->where('parent_id', 0)->value('id') ?? 0);
        $order = (int) (AdminMenu::query()->where('parent_id', $parentId)->max('order') ?? 0) + 10;

        $menuId = (int) AdminMenu::query()->insertGetId([
            'parent_id' => $parentId,
            'order' => $order,
            'title' => 'AI 设置',
            'title_i18n' => null,
            'icon' => 'heroicon-o-sparkles',
            'uri' => 'ai-settings',
            'extension' => '',
            'show' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $roleId = AdminRole::query()->where('slug', 'administrator')->value('id');
        if ($roleId && Schema::hasTable('admin_role_menu')) {
            $exists = DB::table('admin_role_menu')
                ->where('role_id', $roleId)
                ->where('menu_id', $menuId)
                ->exists();

            if (! $exists) {
                DB::table('admin_role_menu')->insert([
                    'role_id' => $roleId,
                    'menu_id' => $menuId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('admin_menu')) {
            return;
        }

        $menuId = AdminMenu::query()->where('uri', 'ai-settings')->value('id');
        if (! $menuId) {
            return;
        }

        if (Schema::hasTable('admin_role_menu')) {
            DB::table('admin_role_menu')->where('menu_id', $menuId)->delete();
        }

        AdminMenu::query()->where('id', $menuId)->delete();
    }
};
