<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Jalen\FilamentTheme\Foundation\Models\AdminMenu;
use Jalen\FilamentTheme\Foundation\Models\AdminPermission;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;

/**
 * 按当前站点类型幂等补齐默认角色及其默认权限与菜单。
 * 已有角色且已配置过权限/菜单时不会覆盖管理员手工调整。
 */
final class SiteRoles
{
    private const AI_CS_MENUS = [
        'ai-cs-settings',
        'ai-cs/faqs',
        'ai-cs/documents',
        'ai-cs/sessions',
    ];

    private const FORUM_CLUSTERS = [
        'forum/cluster-structure',
        'forum/cluster-content',
        'forum/cluster-moderation',
        'forum/cluster-members',
        'forum/cluster-play',
        'forum/cluster-commerce',
    ];

    private const SHOP_MENUS = [
        'shop',
        'shop/cluster-catalog',
        'shop/cluster-orders',
        'shop/cluster-marketing',
        'shop/cluster-customers',
        'shop/cluster-fulfillment',
    ];

    private const CMS_MENUS = [
        'cms/channels',
        'cms/pages',
        'cms/product-categories',
        'cms/products',
        'cms/articles',
        'cms/cases',
        'cms-profile',
        'cms/links',
    ];

    public static function sync(?string $kind = null): void
    {
        if (! Schema::hasTable('admin_roles')
            || ! Schema::hasTable('admin_permissions')
            || ! Schema::hasTable('admin_role_permissions')
            || ! Schema::hasTable('admin_menu')
            || ! Schema::hasTable('admin_role_menu')) {
            return;
        }

        $kind ??= SiteKind::current();
        $definitions = self::definitionsFor($kind);

        if ($definitions === []) {
            return;
        }

        $permissionIdsBySlug = AdminPermission::query()->pluck('id', 'slug')->all();
        $menus = AdminMenu::query()->get(['id', 'parent_id', 'uri']);
        $menuIdsByUri = [];
        $parentByMenuId = [];

        foreach ($menus as $menu) {
            $id = (int) $menu->id;
            $parentByMenuId[$id] = (int) $menu->parent_id;
            $uri = trim((string) $menu->uri, '/');
            if ($uri !== '') {
                $menuIdsByUri[$uri] = $id;
            }
        }

        foreach ($definitions as $slug => $spec) {
            self::syncRole($slug, $spec, $permissionIdsBySlug, $menuIdsByUri, $parentByMenuId);
        }
    }

    /**
     * @return array<string, array{name: string, permissions: list<string>, menus: list<string>}>
     */
    public static function definitionsFor(string $kind): array
    {
        $common = self::commonDefinitions($kind);

        $specific = match ($kind) {
            SiteKind::OFFICIAL => self::officialDefinitions(),
            SiteKind::LANDING => self::landingDefinitions(),
            SiteKind::SHOP => self::shopDefinitions(),
            SiteKind::FORUM_SHOP => self::forumShopDefinitions(),
            SiteKind::STARTER => self::starterDefinitions(),
            default => [],
        };

        return [...$specific, ...$common];
    }

    /**
     * @return array<string, array{name: string, permissions: list<string>, menus: list<string>}>
     */
    private static function commonDefinitions(string $kind): array
    {
        $modules = SiteKind::modulesFor($kind);
        $auditorPerms = ['users.view', 'ops.view', 'ai_cs.view'];
        $auditorMenus = ['users', 'system', 'ops-status', 'security-overview', ...self::AI_CS_MENUS];

        foreach ($modules as $module) {
            $auditorPerms[] = $module.'.view';
        }

        if (in_array('cms', $modules, true)) {
            $auditorPerms[] = 'cms_inquiries.view';
            array_push($auditorMenus, 'cms/inquiries', ...self::CMS_MENUS);
        }
        if (in_array('landing', $modules, true)) {
            $auditorPerms[] = 'landing_leads.view';
            array_push($auditorMenus, 'landing/pages', 'landing/leads');
        }
        if (in_array('forum', $modules, true)) {
            array_push($auditorMenus, ...self::FORUM_CLUSTERS);
        }
        if (in_array('shop', $modules, true)) {
            array_push($auditorMenus, ...self::SHOP_MENUS);
        }
        if (in_array('hr', $modules, true)) {
            array_push($auditorMenus, 'hr', 'hr/employees', 'hr/departments', 'hr/leave-requests', 'hr/expenses');
        }
        if (in_array('projects', $modules, true)) {
            array_push($auditorMenus, 'projects', 'tasks', 'timesheets');
        }
        if (in_array('blog', $modules, true)) {
            array_push($auditorMenus, 'blog/posts', 'blog/categories', 'blog/authors');
        }

        return [
            'customer_service' => [
                'name' => '客服专员',
                'permissions' => self::customerServicePermissions($modules),
                'menus' => self::customerServiceMenus($modules),
            ],
            'auditor' => [
                'name' => '只读审计员',
                'permissions' => array_values(array_unique($auditorPerms)),
                'menus' => array_values(array_unique($auditorMenus)),
            ],
        ];
    }

    /**
     * @param  list<string>  $modules
     * @return list<string>
     */
    private static function customerServicePermissions(array $modules): array
    {
        $perms = ['ai_cs.view', 'ai_cs.create', 'ai_cs.update', 'users.view'];

        if (in_array('cms', $modules, true)) {
            array_push($perms, 'cms_inquiries.view', 'cms_inquiries.update');
        }
        if (in_array('landing', $modules, true)) {
            array_push($perms, 'landing_leads.view', 'landing_leads.update');
        }
        if (in_array('shop', $modules, true)) {
            $perms[] = 'shop.view';
        }
        if (in_array('forum', $modules, true)) {
            $perms[] = 'forum.view';
        }

        return array_values(array_unique($perms));
    }

    /**
     * @param  list<string>  $modules
     * @return list<string>
     */
    private static function customerServiceMenus(array $modules): array
    {
        $menus = ['users', ...self::AI_CS_MENUS];

        if (in_array('cms', $modules, true)) {
            $menus[] = 'cms/inquiries';
        }
        if (in_array('landing', $modules, true)) {
            $menus[] = 'landing/leads';
        }
        if (in_array('shop', $modules, true)) {
            array_push($menus, 'shop/cluster-orders', 'shop/cluster-customers');
        }
        if (in_array('forum', $modules, true)) {
            array_push($menus, 'forum/cluster-members', 'forum/cluster-moderation');
        }

        return array_values(array_unique($menus));
    }

    /**
     * @return array<string, array{name: string, permissions: list<string>, menus: list<string>}>
     */
    private static function officialDefinitions(): array
    {
        return [
            'content_editor' => [
                'name' => '内容编辑',
                'permissions' => ['cms.view', 'cms.create', 'cms.update', 'cms_inquiries.view', 'cms_inquiries.update', 'ai.use', 'ai_cs.view'],
                'menus' => [...self::CMS_MENUS, 'cms/inquiries', ...self::AI_CS_MENUS],
            ],
            'inquiry_handler' => [
                'name' => '留言专员',
                'permissions' => ['cms_inquiries.view', 'cms_inquiries.update', 'ai_cs.view', 'ai_cs.create', 'ai_cs.update'],
                'menus' => ['cms/inquiries', ...self::AI_CS_MENUS],
            ],
        ];
    }

    /**
     * @return array<string, array{name: string, permissions: list<string>, menus: list<string>}>
     */
    private static function landingDefinitions(): array
    {
        return [
            'landing_editor' => [
                'name' => '落地页编辑',
                'permissions' => ['cms.view', 'cms.create', 'cms.update', 'landing.view', 'landing.create', 'landing.update', 'ai.use'],
                'menus' => [...self::CMS_MENUS, 'landing/pages'],
            ],
            'lead_manager' => [
                'name' => '线索专员',
                'permissions' => ['landing.view', 'landing_leads.view', 'landing_leads.update', 'cms_inquiries.view', 'cms_inquiries.update', 'ai_cs.view', 'ai_cs.create', 'ai_cs.update'],
                'menus' => ['landing/pages', 'landing/leads', 'cms/inquiries', ...self::AI_CS_MENUS],
            ],
        ];
    }

    /**
     * @return array<string, array{name: string, permissions: list<string>, menus: list<string>}>
     */
    private static function shopDefinitions(): array
    {
        return [
            'shop_manager' => [
                'name' => '店长',
                'permissions' => ['shop.view', 'shop.create', 'shop.update', 'shop.delete', 'users.view', 'users.update', 'ai.use', 'ai_cs.view', 'ai_cs.create', 'ai_cs.update'],
                'menus' => [...self::SHOP_MENUS, 'users', ...self::AI_CS_MENUS],
            ],
            'order_fulfillment' => [
                'name' => '订单专员',
                'permissions' => ['shop.view', 'shop.update', 'users.view', 'ai_cs.view', 'ai_cs.create', 'ai_cs.update'],
                'menus' => ['shop', 'shop/cluster-orders', 'shop/cluster-fulfillment', 'shop/cluster-customers', ...self::AI_CS_MENUS],
            ],
        ];
    }

    /**
     * @return array<string, array{name: string, permissions: list<string>, menus: list<string>}>
     */
    private static function forumShopDefinitions(): array
    {
        return [
            'forum_moderator' => [
                'name' => '社区版主',
                'permissions' => ['forum.view', 'forum.create', 'forum.update', 'forum.delete', 'users.view'],
                'menus' => [...self::FORUM_CLUSTERS, 'users'],
            ],
            'shop_manager' => [
                'name' => '商城店长',
                'permissions' => ['shop.view', 'shop.create', 'shop.update', 'shop.delete', 'users.view', 'users.update', 'ai.use', 'ai_cs.view', 'ai_cs.create', 'ai_cs.update'],
                'menus' => [...self::SHOP_MENUS, 'users', ...self::AI_CS_MENUS],
            ],
            'content_operator' => [
                'name' => '综合运营',
                'permissions' => ['forum.view', 'forum.create', 'forum.update', 'shop.view', 'shop.create', 'shop.update', 'users.view', 'users.update', 'ai.use', 'ai_cs.view', 'ai_cs.create', 'ai_cs.update'],
                'menus' => [...self::FORUM_CLUSTERS, ...self::SHOP_MENUS, 'users', ...self::AI_CS_MENUS],
            ],
            'finance_viewer' => [
                'name' => '财务对账',
                'permissions' => ['shop.view', 'forum.view', 'users.view', 'ops.view'],
                'menus' => ['shop', 'shop/cluster-orders', 'shop/cluster-fulfillment', 'forum/cluster-commerce', 'system'],
            ],
        ];
    }

    /**
     * @return array<string, array{name: string, permissions: list<string>, menus: list<string>}>
     */
    private static function starterDefinitions(): array
    {
        return [
            'shop_manager' => [
                'name' => '商城店长',
                'permissions' => ['shop.view', 'shop.create', 'shop.update', 'shop.delete', 'users.view', 'users.update', 'ai.use'],
                'menus' => [...self::SHOP_MENUS, 'users'],
            ],
            'hr_manager' => [
                'name' => '人事专员',
                'permissions' => ['hr.view', 'hr.create', 'hr.update', 'hr.delete', 'users.view'],
                'menus' => ['hr', 'hr/employees', 'hr/departments', 'hr/leave-requests', 'hr/expenses', 'users'],
            ],
            'project_manager' => [
                'name' => '项目经理',
                'permissions' => ['projects.view', 'projects.create', 'projects.update', 'projects.delete', 'users.view'],
                'menus' => ['projects', 'tasks', 'timesheets', 'users'],
            ],
            'blog_editor' => [
                'name' => '博客编辑',
                'permissions' => ['blog.view', 'blog.create', 'blog.update', 'blog.delete', 'ai.use'],
                'menus' => ['blog/posts', 'blog/categories', 'blog/authors'],
            ],
        ];
    }

    /**
     * @param  array{name: string, permissions: list<string>, menus: list<string>}  $spec
     * @param  array<string, int|string>  $permissionIdsBySlug
     * @param  array<string, int>  $menuIdsByUri
     * @param  array<int, int>  $parentByMenuId
     */
    private static function syncRole(string $slug, array $spec, array $permissionIdsBySlug, array $menuIdsByUri, array $parentByMenuId): void
    {
        DB::transaction(function () use ($slug, $spec, $permissionIdsBySlug, $menuIdsByUri, $parentByMenuId): void {
            $role = AdminRole::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => $spec['name']],
            );

            $roleId = (int) $role->id;
            $now = now();

            if (! DB::table('admin_role_permissions')->where('role_id', $roleId)->exists()) {
                $permRows = [];
                foreach (array_unique($spec['permissions']) as $permSlug) {
                    $permId = $permissionIdsBySlug[$permSlug] ?? null;
                    if ($permId !== null) {
                        $permRows[] = [
                            'role_id' => $roleId,
                            'permission_id' => (int) $permId,
                        ];
                    }
                }
                if ($permRows !== []) {
                    DB::table('admin_role_permissions')->insert($permRows);
                }
            }

            if (! DB::table('admin_role_menu')->where('role_id', $roleId)->exists()) {
                $menuIds = [];
                foreach (array_unique($spec['menus']) as $uri) {
                    $menuId = $menuIdsByUri[trim($uri, '/')] ?? null;
                    if ($menuId === null) {
                        continue;
                    }
                    $menuIds[$menuId] = true;
                    $parentId = $parentByMenuId[$menuId] ?? 0;
                    if ($parentId > 0) {
                        $menuIds[$parentId] = true;
                    }
                }

                if ($menuIds !== []) {
                    DB::table('admin_role_menu')->insert(array_map(
                        fn (int $menuId): array => [
                            'role_id' => $roleId,
                            'menu_id' => $menuId,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ],
                        array_keys($menuIds),
                    ));
                }
            }
        });
    }
}
