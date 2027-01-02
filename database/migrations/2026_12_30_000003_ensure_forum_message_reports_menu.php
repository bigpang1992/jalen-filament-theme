<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 标准自包含幂等数据迁移：补齐「私信举报」(forum/message-reports) 菜单记录，
 * 以便角色管理菜单树中可单独勾选/取消该审核中心子页，并授权给 administrator。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_menu')) {
            return;
        }

        $exists = DB::table('admin_menu')->where('uri', 'forum/message-reports')->first();
        $now = now();

        if ($exists === null) {
            $parentId = (int) (DB::table('admin_menu')
                ->where('parent_id', 0)
                ->where('extension', 'module:forum')
                ->value('id') ?? 0);

            $maxOrder = (int) (DB::table('admin_menu')
                ->where('parent_id', $parentId)
                ->max('order') ?? 108);

            $menuId = (int) DB::table('admin_menu')->insertGetId([
                'parent_id' => $parentId,
                'order' => max($maxOrder + 1, 109),
                'title' => '私信举报',
                'title_i18n' => json_encode(['en' => 'Message reports'], JSON_UNESCAPED_UNICODE),
                'icon' => 'heroicon-o-chat-bubble-left-ellipsis',
                'uri' => 'forum/message-reports',
                'extension' => 'module:forum',
                'show' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $menuId = (int) $exists->id;
        }

        if (! Schema::hasTable('admin_roles') || ! Schema::hasTable('admin_role_menu')) {
            return;
        }

        $adminRoleId = DB::table('admin_roles')->where('slug', 'administrator')->value('id');
        if ($adminRoleId === null) {
            return;
        }

        $alreadyLinked = DB::table('admin_role_menu')
            ->where('role_id', (int) $adminRoleId)
            ->where('menu_id', $menuId)
            ->exists();

        if (! $alreadyLinked) {
            DB::table('admin_role_menu')->insert([
                'role_id' => (int) $adminRoleId,
                'menu_id' => $menuId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // 数据补齐迁移保持向前，不做破坏性回滚
    }
};
