<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 在「系统」下补只读安全概览菜单。不重建整棵菜单，避免冲掉已有自定义。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_menu')) {
            return;
        }

        if (DB::table('admin_menu')->where('uri', 'security-overview')->exists()) {
            return;
        }

        $parentId = DB::table('admin_menu')
            ->where('parent_id', 0)
            ->where('title', '系统')
            ->value('id');

        if (! $parentId) {
            return;
        }

        $order = (int) DB::table('admin_menu')->where('parent_id', $parentId)->max('order');
        $now = now();

        $menuId = DB::table('admin_menu')->insertGetId([
            'parent_id' => $parentId,
            'order' => $order + 10,
            'title' => '安全概览',
            'title_i18n' => null,
            'icon' => 'heroicon-o-lock-closed',
            'uri' => 'security-overview',
            'extension' => '',
            'show' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if (! Schema::hasTable('admin_role_menu') || ! Schema::hasTable('admin_roles')) {
            return;
        }

        $roleId = DB::table('admin_roles')->where('slug', 'administrator')->value('id');

        if (! $roleId) {
            return;
        }

        $bound = DB::table('admin_role_menu')
            ->where('role_id', $roleId)
            ->where('menu_id', $menuId)
            ->exists();

        if ($bound) {
            return;
        }

        DB::table('admin_role_menu')->insert([
            'role_id' => $roleId,
            'menu_id' => $menuId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('admin_menu')) {
            return;
        }

        $menuId = DB::table('admin_menu')->where('uri', 'security-overview')->value('id');

        if (! $menuId) {
            return;
        }

        if (Schema::hasTable('admin_role_menu')) {
            DB::table('admin_role_menu')->where('menu_id', $menuId)->delete();
        }

        DB::table('admin_menu')->where('id', $menuId)->delete();
    }
};
