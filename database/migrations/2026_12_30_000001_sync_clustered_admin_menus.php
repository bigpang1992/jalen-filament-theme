<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 标准自包含数据迁移：写入论坛/商城 Cluster 聚合菜单入口、隐藏旧平铺子菜单，
 * 并将「社区用户」「客户管理」归拢至「会员」分组，同时授权 administrator 角色。
 */
return new class extends Migration
{
    private const OLD_FLAT_URIS = [
        'forum/boards',
        'forum/thread-types',
        'forum/tags',
        'forum/threads',
        'forum/posts',
        'forum/attachments',
        'forum/revisions',
        'forum/reports',
        'forum/message-reports',
        'forum/sensitive-words',
        'forum/moderation-logs',
        'forum/profiles',
        'forum/groups',
        'forum/moderators',
        'forum/medals',
        'forum/user-medals',
        'forum/props',
        'forum/prop-logs',
        'forum/ratings',
        'forum/membership-plans',
        'forum/purchases',
        'forum/deliveries',
        'forum/late-payments',
        'forum-settings',
        'shop/products',
        'shop/categories',
        'shop/brands',
        'shop/attributes',
        'shop/orders',
        'shop/after-sales',
        'shop/rma-reasons',
        'shop/coupons',
        'shop/seckills',
        'shop/groups',
        'shop/customers',
        'shop/customer-groups',
        'shop/freight',
        'shop/pickup-stores',
        'shop/banners',
        'shop/articles',
        'shop/finance',
    ];

    /** @var list<array{uri: string, title: string, en: string, icon: string, order: int, module: string, to_members?: bool}> */
    private const CLUSTERS = [
        ['uri' => 'forum/cluster-structure', 'title' => '版块与分类', 'en' => 'Boards & taxonomy', 'icon' => 'heroicon-o-squares-2x2', 'order' => 1, 'module' => 'forum'],
        ['uri' => 'forum/cluster-content', 'title' => '内容管理', 'en' => 'Content', 'icon' => 'heroicon-o-chat-bubble-left-right', 'order' => 2, 'module' => 'forum'],
        ['uri' => 'forum/cluster-moderation', 'title' => '审核中心', 'en' => 'Moderation', 'icon' => 'heroicon-o-shield-check', 'order' => 3, 'module' => 'forum'],
        ['uri' => 'forum/cluster-members', 'title' => '社区用户', 'en' => 'Community', 'icon' => 'heroicon-o-users', 'order' => 4, 'module' => 'forum', 'to_members' => true],
        ['uri' => 'forum/cluster-play', 'title' => '互动玩法', 'en' => 'Engagement', 'icon' => 'heroicon-o-sparkles', 'order' => 5, 'module' => 'forum'],
        ['uri' => 'forum/cluster-commerce', 'title' => '付费与设置', 'en' => 'Commerce & settings', 'icon' => 'heroicon-o-credit-card', 'order' => 6, 'module' => 'forum'],
        ['uri' => 'shop/cluster-catalog', 'title' => '商品中心', 'en' => 'Catalog', 'icon' => 'heroicon-o-shopping-bag', 'order' => 1, 'module' => 'shop'],
        ['uri' => 'shop/cluster-orders', 'title' => '订单与售后', 'en' => 'Orders & after-sales', 'icon' => 'heroicon-o-clipboard-document-list', 'order' => 2, 'module' => 'shop'],
        ['uri' => 'shop/cluster-marketing', 'title' => '营销中心', 'en' => 'Marketing', 'icon' => 'heroicon-o-tag', 'order' => 3, 'module' => 'shop'],
        ['uri' => 'shop/cluster-customers', 'title' => '客户管理', 'en' => 'Customers', 'icon' => 'heroicon-o-user-group', 'order' => 4, 'module' => 'shop', 'to_members' => true],
        ['uri' => 'shop/cluster-fulfillment', 'title' => '履约与财务', 'en' => 'Fulfillment & finance', 'icon' => 'heroicon-o-truck', 'order' => 5, 'module' => 'shop'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('admin_menu')) {
            return;
        }

        DB::transaction(function (): void {
            $now = now();
            $modules = $this->activeModules();
            $membersParentId = DB::table('admin_menu')
                ->where('parent_id', 0)
                ->where('extension', '')
                ->where('title', '会员')
                ->value('id');

            $keptIds = [];

            foreach (self::CLUSTERS as $item) {
                $on = in_array($item['module'], $modules, true) ? 1 : 0;
                $extension = 'module:'.$item['module'];
                $groupParentId = ! empty($item['to_members']) && $membersParentId !== null
                    ? (int) $membersParentId
                    : $this->ensureModuleGroup($item['module'], $on, $now);

                $existing = DB::table('admin_menu')->where('uri', $item['uri'])->first();
                $payload = [
                    'parent_id' => $groupParentId,
                    'order' => $item['order'],
                    'title' => $item['title'],
                    'title_i18n' => json_encode(['en' => $item['en']], JSON_UNESCAPED_UNICODE),
                    'icon' => $item['icon'],
                    'uri' => $item['uri'],
                    'extension' => $extension,
                    'show' => $on,
                    'updated_at' => $now,
                ];

                if ($existing !== null) {
                    if ((string) $existing->extension !== '') {
                        DB::table('admin_menu')->where('id', $existing->id)->update($payload);
                    }
                    $keptIds[] = (int) $existing->id;
                } else {
                    $keptIds[] = (int) DB::table('admin_menu')->insertGetId([
                        ...$payload,
                        'created_at' => $now,
                    ]);
                }
            }

            DB::table('admin_menu')
                ->where('extension', 'like', 'module:%')
                ->whereIn('uri', self::OLD_FLAT_URIS)
                ->update(['show' => 0, 'updated_at' => $now]);

            $this->grantAdministrator($keptIds, $now);
        });
    }

    public function down(): void
    {
        // 数据迁移只向前，不回退或删除可能已授权给角色的菜单项。
    }

    /** @return list<string> */
    private function activeModules(): array
    {
        $kind = (string) config('jalen-site.kind', 'starter');

        if (Schema::hasTable('jalen_site_runtime')) {
            $runtimeKind = DB::table('jalen_site_runtime')->value('site_kind');
            if (is_string($runtimeKind) && $runtimeKind !== '') {
                $kind = $runtimeKind;
            }
        }

        $modules = config('jalen-site.kinds.'.$kind.'.modules', []);

        return array_values(array_filter(
            is_array($modules) ? $modules : [],
            fn (mixed $m): bool => is_string($m) && $m !== '',
        ));
    }

    private function ensureModuleGroup(string $module, int $show, mixed $now): int
    {
        $extension = 'module:'.$module;
        $existingId = DB::table('admin_menu')
            ->where('parent_id', 0)
            ->where('extension', $extension)
            ->where(function ($query): void {
                $query->whereNull('uri')->orWhere('uri', '');
            })
            ->value('id');

        if ($existingId !== null) {
            return (int) $existingId;
        }

        $title = $module === 'forum' ? '论坛' : '商店';
        $en = $module === 'forum' ? 'Forum' : 'Shop';
        $order = $module === 'forum' ? 198 : 200;

        return (int) DB::table('admin_menu')->insertGetId([
            'parent_id' => 0,
            'order' => $order,
            'title' => $title,
            'title_i18n' => json_encode(['en' => $en], JSON_UNESCAPED_UNICODE),
            'icon' => 'heroicon-o-rectangle-stack',
            'uri' => null,
            'extension' => $extension,
            'show' => $show,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /** @param list<int> $menuIds */
    private function grantAdministrator(array $menuIds, mixed $now): void
    {
        if ($menuIds === [] || ! Schema::hasTable('admin_roles') || ! Schema::hasTable('admin_role_menu')) {
            return;
        }

        $roleId = DB::table('admin_roles')->where('slug', 'administrator')->value('id');
        if ($roleId === null) {
            return;
        }

        $existing = DB::table('admin_role_menu')
            ->where('role_id', (int) $roleId)
            ->whereIn('menu_id', $menuIds)
            ->pluck('menu_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        $missing = array_values(array_diff($menuIds, $existing));
        if ($missing === []) {
            return;
        }

        DB::table('admin_role_menu')->insert(array_map(
            fn (int $menuId): array => [
                'role_id' => (int) $roleId,
                'menu_id' => $menuId,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $missing,
        ));
    }
};
