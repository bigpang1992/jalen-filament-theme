<?php

namespace Jalen\FilamentTheme\Foundation\Support;

use Filament\Clusters\Cluster;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Resources\Resource;
use Illuminate\Support\Facades\Request;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminMenu;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;

final class AdminMenuNavigation
{
    private const URI_NAV_KEYS = [
        '/' => 'dashboard',
        'system' => 'system_overview',
        'users' => 'users',
        'admin-users' => 'admins',
        'admin-roles' => 'roles',
        'admin-permissions' => 'permissions',
        'admin-menus' => 'menus',
        'settings' => 'settings',
        'ai-settings' => 'ai_settings',
        'security-overview' => 'security_overview',
        'ops-status' => 'ops_status',
        'component-library' => 'components',
        'filament-docs' => 'filament_docs',
    ];

    private const GROUP_KEYS = [
        '会员' => 'members',
        '权限管理' => 'rbac',
        '系统' => 'system',
    ];

    public static function build(NavigationBuilder $builder): NavigationBuilder
    {
        $user = FoundationConfig::authUser();
        $allowedIds = null;

        if ($user instanceof AdminUser && ! $user->isSuperAdmin()) {
            $allowedIds = $user->menuIds();
        }

        $menus = self::visibleMenus();
        $byParent = $menus->groupBy(fn (AdminMenu $menu): int => (int) $menu->parent_id);
        $panel = Filament::getCurrentOrDefaultPanel();
        $clusteredUris = $panel !== null ? self::clusteredPanelUris($panel) : [];
        $clusterByUri = $panel !== null ? self::clustersByUri($panel) : [];
        $exactUris = $panel !== null ? self::dashboardPanelUris($panel) : [];

        /** @var list<array{label: string, icon: ?string, items: list<NavigationItem>}> $groups */
        $groups = [];
        /** @var list<NavigationItem> $ungrouped */
        $ungrouped = [];

        foreach ($byParent->get(0, collect()) as $root) {
            $children = $byParent->get((int) $root->id, collect());

            if ($children->isNotEmpty()) {
                $items = [];

                foreach ($children as $child) {
                    if ($allowedIds !== null && ! in_array((int) $child->id, $allowedIds, true)) {
                        continue;
                    }

                    if (blank($child->uri) || isset($clusteredUris[self::normalizePanelUri((string) $child->uri)])) {
                        continue;
                    }

                    $items[] = self::item($child, $clusterByUri, $exactUris);
                }

                if ($items !== []) {
                    $groups[] = [
                        'label' => self::label($root),
                        'icon' => filled($root->icon) ? (string) $root->icon : null,
                        'items' => $items,
                    ];
                }

                continue;
            }

            if ($allowedIds !== null && ! in_array((int) $root->id, $allowedIds, true)) {
                continue;
            }

            if (blank($root->uri) || isset($clusteredUris[self::normalizePanelUri((string) $root->uri)])) {
                continue;
            }

            $ungrouped[] = self::item($root, $clusterByUri, $exactUris);
        }

        return self::appendDiscoveredAppNavigation($builder, $groups, $ungrouped);
    }

    /**
     * 在库驱动菜单之后，追加 App\Filament 下自动发现的 Cluster / Resource / Page（含徽章）。
     * 隶属某个 Cluster 的 Resource / Page 只出现在其 Cluster 的顶部子导航，不再平铺占侧栏。
     * 若 AdminMenu 已占用同一面板相对路径，则跳过，避免「仪表盘」等双写。
     * NavigationBuilder::group() 同名也会另起一组，因此 App 页归入「系统」等已有分组时按标签合并。
     *
     * @param  list<array{label: string, items: list<NavigationItem>}>  $groups
     * @param  list<NavigationItem>  $ungrouped
     */
    private static function appendDiscoveredAppNavigation(NavigationBuilder $builder, array $groups, array $ungrouped): NavigationBuilder
    {
        $panel = Filament::getCurrentOrDefaultPanel();

        if ($panel === null) {
            return self::emitNavigation($builder, $groups, $ungrouped, null);
        }

        $occupied = self::occupiedPanelUris();

        /** @var array<string, list<NavigationItem>> $grouped */
        $grouped = [];
        /** @var list<NavigationItem> $discoveredUngrouped */
        $discoveredUngrouped = [];

        self::collectAppClusters($panel, $occupied, $grouped, $discoveredUngrouped);
        self::collectAppResources($panel, $occupied, $grouped, $discoveredUngrouped);
        self::collectAppPages($panel, $occupied, $grouped, $discoveredUngrouped);

        foreach ($discoveredUngrouped as $item) {
            $ungrouped[] = $item;
        }

        $groups = self::mergeDiscoveredGroups($groups, $grouped);
        $groups = self::sortGroupsByPanelOrder($groups, $panel);

        return self::emitNavigation($builder, $groups, $ungrouped, $panel);
    }

    /**
     * @param  array<string, true>  $occupied
     * @param  array<string, list<NavigationItem>>  $grouped
     * @param  list<NavigationItem>  $discoveredUngrouped
     */
    private static function collectAppClusters(Panel $panel, array $occupied, array &$grouped, array &$discoveredUngrouped): void
    {
        foreach ($panel->getClusters() as $clusterClass) {
            if (! is_subclass_of($clusterClass, Cluster::class)) {
                continue;
            }

            if (! str_starts_with($clusterClass, 'App\\Filament\\')) {
                continue;
            }

            if (! $clusterClass::canAccess() || ! $clusterClass::shouldRegisterNavigation()) {
                continue;
            }

            $clusterUri = self::normalizePanelUri((string) $clusterClass::getRoutePath($panel));

            if (isset($occupied[$clusterUri])) {
                continue;
            }

            self::pushNavigationItems($clusterClass::getNavigationGroup(), $clusterClass::getNavigationItems(), $grouped, $discoveredUngrouped);
        }
    }

    /**
     * @param  array<string, true>  $occupied
     * @param  array<string, list<NavigationItem>>  $grouped
     * @param  list<NavigationItem>  $discoveredUngrouped
     */
    private static function collectAppResources(Panel $panel, array $occupied, array &$grouped, array &$discoveredUngrouped): void
    {
        foreach ($panel->getResources() as $resourceClass) {
            if (! is_subclass_of($resourceClass, Resource::class)) {
                continue;
            }

            if (! str_starts_with($resourceClass, 'App\\Filament\\')) {
                continue;
            }

            if (filled($resourceClass::getCluster())) {
                continue;
            }

            if (! $resourceClass::canAccess() || ! $resourceClass::shouldRegisterNavigation()) {
                continue;
            }

            $slug = self::normalizePanelUri((string) $resourceClass::getSlug($panel));

            if (isset($occupied[$slug])) {
                continue;
            }

            self::pushNavigationItems($resourceClass::getNavigationGroup(), $resourceClass::getNavigationItems(), $grouped, $discoveredUngrouped);
        }
    }

    /**
     * @param  array<string, true>  $occupied
     * @param  array<string, list<NavigationItem>>  $grouped
     * @param  list<NavigationItem>  $discoveredUngrouped
     */
    private static function collectAppPages(Panel $panel, array $occupied, array &$grouped, array &$discoveredUngrouped): void
    {
        foreach ($panel->getPages() as $pageClass) {
            if (! is_subclass_of($pageClass, Page::class) || is_subclass_of($pageClass, Cluster::class)) {
                continue;
            }

            if (! str_starts_with($pageClass, 'App\\Filament\\')) {
                continue;
            }

            if (str_starts_with($pageClass, 'App\\Filament\\Pages\\Auth\\')) {
                continue;
            }

            if (filled($pageClass::getCluster())) {
                continue;
            }

            if (! $pageClass::canAccess() || ! $pageClass::shouldRegisterNavigation()) {
                continue;
            }

            $pageUri = self::normalizePanelUri((string) $pageClass::getRoutePath($panel));

            if (isset($occupied[$pageUri])) {
                continue;
            }

            self::pushNavigationItems($pageClass::getNavigationGroup(), $pageClass::getNavigationItems(), $grouped, $discoveredUngrouped);
        }
    }

    /**
     * @param  array<NavigationItem>  $items
     * @param  array<string, list<NavigationItem>>  $grouped
     * @param  list<NavigationItem>  $discoveredUngrouped
     */
    private static function pushNavigationItems(mixed $group, array $items, array &$grouped, array &$discoveredUngrouped): void
    {
        $groupKey = $group === null ? '' : (string) $group;

        foreach ($items as $item) {
            if ($groupKey === '') {
                $discoveredUngrouped[] = $item;
            } else {
                $grouped[$groupKey][] = $item;
            }
        }
    }

    /**
     * @param  list<array{label: string, items: list<NavigationItem>}>  $groups
     * @param  array<string, list<NavigationItem>>  $grouped
     * @return list<array{label: string, items: list<NavigationItem>}>
     */
    private static function mergeDiscoveredGroups(array $groups, array $grouped): array
    {
        $indexByLabel = [];

        foreach ($groups as $index => $group) {
            $indexByLabel[$group['label']] = $index;
        }

        foreach ($grouped as $label => $items) {
            usort($items, fn (NavigationItem $left, NavigationItem $right): int => $left->getSort() <=> $right->getSort());

            if (isset($indexByLabel[$label])) {
                $merged = array_merge($groups[$indexByLabel[$label]]['items'], $items);
                usort($merged, fn (NavigationItem $left, NavigationItem $right): int => $left->getSort() <=> $right->getSort());
                $groups[$indexByLabel[$label]]['items'] = $merged;

                continue;
            }

            $indexByLabel[$label] = count($groups);
            $groups[] = [
                'label' => $label,
                'icon' => null,
                'items' => $items,
            ];
        }

        return $groups;
    }

    /**
     * @param  list<array{label: string, items: list<NavigationItem>}>  $groups
     * @return list<array{label: string, items: list<NavigationItem>}>
     */
    private static function sortGroupsByPanelOrder(array $groups, Panel $panel): array
    {
        $orderMap = [];
        $position = 0;

        foreach ($panel->getNavigationGroups() as $registered) {
            $label = $registered instanceof NavigationGroup
                ? (string) $registered->getLabel()
                : (string) $registered;

            if ($label !== '' && ! isset($orderMap[$label])) {
                $orderMap[$label] = $position++;
            }
        }

        if ($orderMap === []) {
            return $groups;
        }

        $indexed = [];

        foreach ($groups as $index => $group) {
            $indexed[] = [
                'rank' => $orderMap[$group['label']] ?? ($position + $index),
                'index' => $index,
                'group' => $group,
            ];
        }

        usort($indexed, static fn (array $a, array $b): int => [$a['rank'], $a['index']] <=> [$b['rank'], $b['index']]);

        return array_column($indexed, 'group');
    }

    /**
     * @param  list<array{label: string, icon?: ?string, items: list<NavigationItem>}>  $groups
     * @param  list<NavigationItem>  $ungrouped
     */
    private static function emitNavigation(NavigationBuilder $builder, array $groups, array $ungrouped, ?Panel $panel = null): NavigationBuilder
    {
        usort($ungrouped, fn (NavigationItem $left, NavigationItem $right): int => $left->getSort() <=> $right->getSort());

        foreach ($ungrouped as $item) {
            $builder->item($item);
        }

        $panelIcons = [];

        if ($panel !== null) {
            foreach ($panel->getNavigationGroups() as $registered) {
                if (! $registered instanceof NavigationGroup) {
                    continue;
                }

                $label = (string) $registered->getLabel();
                $icon = $registered->getIcon();

                if ($label !== '' && $icon !== null) {
                    $panelIcons[$label] = $icon;
                }
            }
        }

        $navGroups = [];

        foreach ($groups as $group) {
            $isActive = false;

            foreach ($group['items'] as $item) {
                if ($item->isActive()) {
                    $isActive = true;

                    break;
                }
            }

            $dbIcon = $group['icon'] ?? null;
            $icon = ($dbIcon !== null && $dbIcon !== '' && $dbIcon !== 'heroicon-o-rectangle-stack')
                ? $dbIcon
                : ($panelIcons[$group['label']] ?? $dbIcon);

            $navGroup = NavigationGroup::make($group['label'])
                ->items($group['items'])
                ->collapsed(! $isActive)
                ->collapsible(true);

            if ($icon !== null && $icon !== '') {
                // Filament 5 硬规则：分组与子项不能同时有图标；保留一级图标、去掉子项图标更简洁
                foreach ($group['items'] as $childItem) {
                    $childItem->icon(null)->activeIcon(null);
                }

                $navGroup->icon($icon);
            }

            $navGroups[] = $navGroup;
        }

        if ($navGroups !== []) {
            $builder->groups($navGroups);
        }

        return $builder;
    }

    /**
     * 可见菜单（同请求内 Filament 可能多次重建导航，避免重复查库）。
     *
     * @return \Illuminate\Support\Collection<int, AdminMenu>
     */
    private static function visibleMenus()
    {
        return once(static fn () => AdminMenus::constrainActiveModules(
            AdminMenu::query()->where('show', true)
        )
            ->orderBy('order')
            ->orderBy('id')
            ->get());
    }

    /**
     * @return array<string, true> 规范化后的面板相对路径（`/` 表示首页）
     */
    private static function occupiedPanelUris(): array
    {
        $occupied = [];

        // 包含 show=false 的隐藏菜单：否则自动发现会把这些页面重新追加回导航
        foreach (AdminMenu::query()->get() as $menu) {
            $uri = $menu->uri;

            if (! is_string($uri) || $uri === '') {
                continue;
            }

            $occupied[self::normalizePanelUri($uri)] = true;
        }

        return $occupied;
    }

    private static function normalizePanelUri(string $uri): string
    {
        $trimmed = trim($uri);

        if ($trimmed === '' || $trimmed === '/') {
            return '/';
        }

        return ltrim($trimmed, '/');
    }

    /**
     * @param  array<string, class-string<Cluster>>  $clusterByUri
     * @param  array<string, true>  $exactUris
     */
    private static function item(AdminMenu $menu, array $clusterByUri = [], array $exactUris = []): NavigationItem
    {
        $uri = self::normalizePanelUri((string) $menu->uri);
        $url = self::url((string) $menu->uri);
        $clusterClass = $clusterByUri[$uri] ?? null;
        $exactOnly = isset($exactUris[$uri]);

        return NavigationItem::make(self::label($menu))
            ->icon(filled($menu->icon) ? (string) $menu->icon : null)
            ->url($url)
            ->isActiveWhen(fn (): bool => $clusterClass !== null
                ? request()->routeIs($clusterClass::getNavigationItemActiveRoutePattern())
                : self::isActive((string) $menu->uri, $exactOnly))
            ->sort((int) $menu->order);
    }

    /**
     * 仪表盘页（如 shop / hr）没有下级路由，必须精确匹配，避免 shop/* 子页双高亮。
     *
     * @return array<string, true>
     */
    private static function dashboardPanelUris(Panel $panel): array
    {
        $uris = [];

        foreach ($panel->getPages() as $pageClass) {
            if (! is_subclass_of($pageClass, \Filament\Pages\Dashboard::class)) {
                continue;
            }

            $uris[self::normalizePanelUri((string) $pageClass::getRoutePath($panel))] = true;
        }

        return $uris;
    }

    /**
     * @return array<string, true>
     */
    private static function clusteredPanelUris(Panel $panel): array
    {
        $uris = [];

        foreach ($panel->getResources() as $resourceClass) {
            if (! is_subclass_of($resourceClass, Resource::class) || ! filled($resourceClass::getCluster())) {
                continue;
            }

            $uris[self::normalizePanelUri((string) $resourceClass::getSlug($panel))] = true;
        }

        foreach ($panel->getPages() as $pageClass) {
            if (! is_subclass_of($pageClass, Page::class) || is_subclass_of($pageClass, Cluster::class) || ! filled($pageClass::getCluster())) {
                continue;
            }

            $uris[self::normalizePanelUri((string) $pageClass::getRoutePath($panel))] = true;
        }

        return $uris;
    }

    /**
     * @return array<string, class-string<Cluster>>
     */
    private static function clustersByUri(Panel $panel): array
    {
        $map = [];

        foreach ($panel->getClusters() as $clusterClass) {
            if (! is_subclass_of($clusterClass, Cluster::class)) {
                continue;
            }

            $map[self::normalizePanelUri((string) $clusterClass::getRoutePath($panel))] = $clusterClass;
        }

        return $map;
    }

    public static function label(AdminMenu $menu): string
    {
        $custom = $menu->translatedTitle();

        if ($custom !== null) {
            return $custom;
        }

        $fallback = (string) $menu->title;

        if (blank($menu->uri)) {
            $groupKey = self::GROUP_KEYS[$fallback] ?? null;

            if ($groupKey === null) {
                return $fallback;
            }

            return self::trans('jalen-filament-theme::foundation.group.'.$groupKey, $fallback);
        }

        $rawUri = (string) $menu->uri;
        $navKey = ($rawUri === '/' || $rawUri === '')
            ? (self::URI_NAV_KEYS['/'] ?? null)
            : (self::URI_NAV_KEYS[ltrim($rawUri, '/')] ?? null);

        if ($navKey === null) {
            return $fallback;
        }

        return self::trans('jalen-filament-theme::foundation.nav.'.$navKey, $fallback);
    }

    private static function trans(string $key, string $fallback): string
    {
        $translated = (string) __($key);

        if ($translated === $key || $translated === '') {
            return $fallback;
        }

        return $translated;
    }

    public static function url(string $uri): string
    {
        $panel = FoundationConfig::panelPath();

        if ($uri === '/' || $uri === '') {
            return url('/'.$panel);
        }

        return url('/'.$panel.'/'.ltrim($uri, '/'));
    }

    private static function isActive(string $uri, bool $exactOnly = false): bool
    {
        $panel = FoundationConfig::panelPath();

        if ($uri === '/' || $uri === '') {
            return Request::is($panel) || Request::is($panel.'/');
        }

        $path = $panel.'/'.ltrim($uri, '/');

        if ($exactOnly) {
            return Request::is($path) || Request::is($path.'/');
        }

        return Request::is($path) || Request::is($path.'/*');
    }
}
