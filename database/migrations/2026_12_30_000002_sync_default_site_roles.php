<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 标准自包含数据迁移：按当前站点类型幂等写入默认角色及默认权限与菜单。
 * 不调用会随版本演进的业务类，仅使用 DB::table() / Schema，且不覆盖已有角色的人工修改。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_roles')
            || ! Schema::hasTable('admin_permissions')
            || ! Schema::hasTable('admin_role_permissions')
            || ! Schema::hasTable('admin_menu')
            || ! Schema::hasTable('admin_role_menu')) {
            return;
        }

        $kind = $this->resolveSiteKind();
        $modules = $this->modulesFor($kind);
        $definitions = $this->roleDefinitions($kind, $modules);

        $permIdsBySlug = DB::table('admin_permissions')->pluck('id', 'slug')->all();
        $menuRows = DB::table('admin_menu')->get(['id', 'parent_id', 'uri']);
        $menuIdsByUri = [];
        $parentByMenuId = [];

        foreach ($menuRows as $row) {
            $id = (int) $row->id;
            $parentByMenuId[$id] = (int) $row->parent_id;
            $uri = trim((string) $row->uri, '/');
            if ($uri !== '') {
                $menuIdsByUri[$uri] = $id;
            }
        }

        $now = now();

        DB::transaction(function () use ($definitions, $permIdsBySlug, $menuIdsByUri, $parentByMenuId, $now): void {
            foreach ($definitions as $slug => $spec) {
                $roleId = DB::table('admin_roles')->where('slug', $slug)->value('id');
                if ($roleId === null) {
                    $roleId = DB::table('admin_roles')->insertGetId([
                        'slug' => $slug,
                        'name' => $spec['name'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
                $roleId = (int) $roleId;

                if (! DB::table('admin_role_permissions')->where('role_id', $roleId)->exists()) {
                    $permRows = [];
                    foreach (array_unique($spec['permissions']) as $permSlug) {
                        if (isset($permIdsBySlug[$permSlug])) {
                            $permRows[] = [
                                'role_id' => $roleId,
                                'permission_id' => (int) $permIdsBySlug[$permSlug],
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
            }
        });
    }

    public function down(): void
    {
        // 数据迁移只向前，不删除可能已分配给管理员的角色。
    }

    private function resolveSiteKind(): string
    {
        if (Schema::hasTable('jalen_site_runtime')) {
            $kind = DB::table('jalen_site_runtime')->value('site_kind');
            if (is_string($kind) && $kind !== '') {
                return $kind;
            }
        }

        return (string) config('jalen-site.kind', 'starter');
    }

    /** @return list<string> */
    private function modulesFor(string $kind): array
    {
        $modules = config('jalen-site.kinds.'.$kind.'.modules', []);

        return array_values(array_filter(
            is_array($modules) ? $modules : [],
            fn (mixed $m): bool => is_string($m) && $m !== '',
        ));
    }

    /**
     * @param  list<string>  $modules
     * @return array<string, array{name: string, permissions: list<string>, menus: list<string>}>
     */
    private function roleDefinitions(string $kind, array $modules): array
    {
        $aiCsMenus = ['ai-cs-settings', 'ai-cs/faqs', 'ai-cs/documents', 'ai-cs/sessions'];
        $forumClusters = [
            'forum/cluster-structure',
            'forum/cluster-content',
            'forum/cluster-moderation',
            'forum/cluster-members',
            'forum/cluster-play',
            'forum/cluster-commerce',
        ];
        $shopMenus = [
            'shop',
            'shop/cluster-catalog',
            'shop/cluster-orders',
            'shop/cluster-marketing',
            'shop/cluster-customers',
            'shop/cluster-fulfillment',
        ];
        $cmsMenus = [
            'cms/channels',
            'cms/pages',
            'cms/product-categories',
            'cms/products',
            'cms/articles',
            'cms/cases',
            'cms-profile',
            'cms/links',
        ];

        $specific = match ($kind) {
            'official' => [
                'content_editor' => [
                    'name' => '内容编辑',
                    'permissions' => ['cms.view', 'cms.create', 'cms.update', 'cms_inquiries.view', 'cms_inquiries.update', 'ai.use', 'ai_cs.view'],
                    'menus' => [...$cmsMenus, 'cms/inquiries', ...$aiCsMenus],
                ],
                'inquiry_handler' => [
                    'name' => '留言专员',
                    'permissions' => ['cms_inquiries.view', 'cms_inquiries.update', 'ai_cs.view', 'ai_cs.create', 'ai_cs.update'],
                    'menus' => ['cms/inquiries', ...$aiCsMenus],
                ],
            ],
            'landing' => [
                'landing_editor' => [
                    'name' => '落地页编辑',
                    'permissions' => ['cms.view', 'cms.create', 'cms.update', 'landing.view', 'landing.create', 'landing.update', 'ai.use'],
                    'menus' => [...$cmsMenus, 'landing/pages'],
                ],
                'lead_manager' => [
                    'name' => '线索专员',
                    'permissions' => ['landing.view', 'landing_leads.view', 'landing_leads.update', 'cms_inquiries.view', 'cms_inquiries.update', 'ai_cs.view', 'ai_cs.create', 'ai_cs.update'],
                    'menus' => ['landing/pages', 'landing/leads', 'cms/inquiries', ...$aiCsMenus],
                ],
            ],
            'shop' => [
                'shop_manager' => [
                    'name' => '店长',
                    'permissions' => ['shop.view', 'shop.create', 'shop.update', 'shop.delete', 'users.view', 'users.update', 'ai.use', 'ai_cs.view', 'ai_cs.create', 'ai_cs.update'],
                    'menus' => [...$shopMenus, 'users', ...$aiCsMenus],
                ],
                'order_fulfillment' => [
                    'name' => '订单专员',
                    'permissions' => ['shop.view', 'shop.update', 'users.view', 'ai_cs.view', 'ai_cs.create', 'ai_cs.update'],
                    'menus' => ['shop', 'shop/cluster-orders', 'shop/cluster-fulfillment', 'shop/cluster-customers', ...$aiCsMenus],
                ],
            ],
            'forum_shop' => [
                'forum_moderator' => [
                    'name' => '社区版主',
                    'permissions' => ['forum.view', 'forum.create', 'forum.update', 'forum.delete', 'users.view'],
                    'menus' => [...$forumClusters, 'users'],
                ],
                'shop_manager' => [
                    'name' => '商城店长',
                    'permissions' => ['shop.view', 'shop.create', 'shop.update', 'shop.delete', 'users.view', 'users.update', 'ai.use', 'ai_cs.view', 'ai_cs.create', 'ai_cs.update'],
                    'menus' => [...$shopMenus, 'users', ...$aiCsMenus],
                ],
                'content_operator' => [
                    'name' => '综合运营',
                    'permissions' => ['forum.view', 'forum.create', 'forum.update', 'shop.view', 'shop.create', 'shop.update', 'users.view', 'users.update', 'ai.use', 'ai_cs.view', 'ai_cs.create', 'ai_cs.update'],
                    'menus' => [...$forumClusters, ...$shopMenus, 'users', ...$aiCsMenus],
                ],
                'finance_viewer' => [
                    'name' => '财务对账',
                    'permissions' => ['shop.view', 'forum.view', 'users.view', 'ops.view'],
                    'menus' => ['shop', 'shop/cluster-orders', 'shop/cluster-fulfillment', 'forum/cluster-commerce', 'system'],
                ],
            ],
            'starter' => [
                'shop_manager' => [
                    'name' => '商城店长',
                    'permissions' => ['shop.view', 'shop.create', 'shop.update', 'shop.delete', 'users.view', 'users.update', 'ai.use'],
                    'menus' => [...$shopMenus, 'users'],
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
            ],
            default => [],
        };

        $csPerms = ['ai_cs.view', 'ai_cs.create', 'ai_cs.update', 'users.view'];
        $csMenus = ['users', ...$aiCsMenus];
        $auditorPerms = ['users.view', 'ops.view', 'ai_cs.view'];
        $auditorMenus = ['users', 'system', 'ops-status', 'security-overview', ...$aiCsMenus];

        foreach ($modules as $module) {
            $auditorPerms[] = $module.'.view';
        }
        if (in_array('cms', $modules, true)) {
            array_push($csPerms, 'cms_inquiries.view', 'cms_inquiries.update');
            $csMenus[] = 'cms/inquiries';
            $auditorPerms[] = 'cms_inquiries.view';
            array_push($auditorMenus, 'cms/inquiries', ...$cmsMenus);
        }
        if (in_array('landing', $modules, true)) {
            array_push($csPerms, 'landing_leads.view', 'landing_leads.update');
            $csMenus[] = 'landing/leads';
            $auditorPerms[] = 'landing_leads.view';
            array_push($auditorMenus, 'landing/pages', 'landing/leads');
        }
        if (in_array('forum', $modules, true)) {
            $csPerms[] = 'forum.view';
            array_push($csMenus, 'forum/cluster-members', 'forum/cluster-moderation');
            array_push($auditorMenus, ...$forumClusters);
        }
        if (in_array('shop', $modules, true)) {
            $csPerms[] = 'shop.view';
            array_push($csMenus, 'shop/cluster-orders', 'shop/cluster-customers');
            array_push($auditorMenus, ...$shopMenus);
        }

        return [
            ...$specific,
            'customer_service' => [
                'name' => '客服专员',
                'permissions' => array_values(array_unique($csPerms)),
                'menus' => array_values(array_unique($csMenus)),
            ],
            'auditor' => [
                'name' => '只读审计员',
                'permissions' => array_values(array_unique($auditorPerms)),
                'menus' => array_values(array_unique($auditorMenus)),
            ],
        ];
    }
};
