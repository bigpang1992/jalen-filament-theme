<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 标准自包含幂等数据迁移：补齐纯商城分销集群入口菜单，并授权给 administrator。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_menu')) {
            return;
        }

        $now = now();
        $parentId = (int) (DB::table('admin_menu')
            ->where('parent_id', 0)
            ->where('extension', 'module:shop')
            ->value('id') ?? 0);

        $entries = [
            ['uri' => 'shop/cluster-distribution', 'title' => '分销管理', 'en' => 'Distribution', 'icon' => 'heroicon-o-share', 'order' => 110, 'show' => 1],
            ['uri' => 'shop/distribution/settings', 'title' => '分销设置', 'en' => 'Settings', 'icon' => 'heroicon-o-adjustments-horizontal', 'order' => 111, 'show' => 0],
            ['uri' => 'shop/distribution/agent-levels', 'title' => '代理等级', 'en' => 'Agent Levels', 'icon' => 'heroicon-o-trophy', 'order' => 112, 'show' => 0],
            ['uri' => 'shop/distribution/members', 'title' => '推广关系与换线', 'en' => 'Network & Reassign', 'icon' => 'heroicon-o-users', 'order' => 113, 'show' => 0],
            ['uri' => 'shop/distribution/regions', 'title' => '美国区域字典', 'en' => 'US Regions', 'icon' => 'heroicon-o-map-pin', 'order' => 114, 'show' => 0],
            ['uri' => 'shop/distribution/region-agents', 'title' => '区域代理', 'en' => 'Region Agents', 'icon' => 'heroicon-o-globe-americas', 'order' => 115, 'show' => 0],
            ['uri' => 'shop/distribution/commissions', 'title' => '分润明细', 'en' => 'Commissions', 'icon' => 'heroicon-o-banknotes', 'order' => 116, 'show' => 0],
            ['uri' => 'shop/distribution/dividend-pools', 'title' => '分红池', 'en' => 'Dividend Pools', 'icon' => 'heroicon-o-chart-pie', 'order' => 117, 'show' => 0],
            ['uri' => 'shop/distribution/withdrawals', 'title' => '提现审核', 'en' => 'Withdrawals', 'icon' => 'heroicon-o-arrow-up-tray', 'order' => 118, 'show' => 0],
            ['uri' => 'shop/distribution/tax-profiles', 'title' => '税务资料 (1099)', 'en' => 'Tax Profiles (1099)', 'icon' => 'heroicon-o-document-check', 'order' => 119, 'show' => 0],
        ];

        $adminRoleId = Schema::hasTable('admin_roles')
            ? DB::table('admin_roles')->where('slug', 'administrator')->value('id')
            : null;

        foreach ($entries as $entry) {
            $existing = DB::table('admin_menu')->where('uri', $entry['uri'])->first();
            if ($existing === null) {
                $menuId = (int) DB::table('admin_menu')->insertGetId([
                    'parent_id' => $parentId,
                    'order' => $entry['order'],
                    'title' => $entry['title'],
                    'title_i18n' => json_encode(['en' => $entry['en']], JSON_UNESCAPED_UNICODE),
                    'icon' => $entry['icon'],
                    'uri' => $entry['uri'],
                    'extension' => 'module:shop',
                    'show' => $entry['show'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $menuId = (int) $existing->id;
            }

            if ($adminRoleId !== null && Schema::hasTable('admin_role_menu')) {
                $linked = DB::table('admin_role_menu')
                    ->where('role_id', (int) $adminRoleId)
                    ->where('menu_id', $menuId)
                    ->exists();
                if (! $linked) {
                    DB::table('admin_role_menu')->insert([
                        'role_id' => (int) $adminRoleId,
                        'menu_id' => $menuId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // 数据补齐迁移保持向前
    }
};
