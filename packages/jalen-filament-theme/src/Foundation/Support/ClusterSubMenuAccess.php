<?php

declare(strict_types=1);

namespace Jalen\FilamentTheme\Foundation\Support;

use Filament\Clusters\Cluster;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Resources\Resource;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;

/**
 * Cluster 顶部子导航菜单映射与运行时授权判定（单一真源）。
 *
 * 供角色菜单树（AdminRoleResource）与页面/资源鉴权（HasResourcePermissions / GatesDemoDashboard）共用。
 */
final class ClusterSubMenuAccess
{
    /**
     * 读取当前面板内每个 Cluster 下挂载的 Resource / Page 子导航条目。
     *
     * @return array<string, list<array{class: class-string, label: string, uri: string, sort: int}>>
     */
    public static function subPageMap(): array
    {
        $panel = Filament::getCurrentOrDefaultPanel();
        if ($panel === null) {
            return [];
        }

        $clusterUris = [];
        foreach ($panel->getClusters() as $clusterClass) {
            if (! is_subclass_of($clusterClass, Cluster::class)) {
                continue;
            }

            $uri = ltrim(trim((string) $clusterClass::getSlug($panel)), '/');
            if ($uri !== '') {
                $clusterUris[$clusterClass] = $uri;
            }
        }

        $map = [];
        foreach (array_merge($panel->getResources(), $panel->getPages()) as $itemClass) {
            if (is_subclass_of($itemClass, Cluster::class)) {
                continue;
            }

            $cluster = $itemClass::getCluster();
            if (! is_string($cluster) || ! isset($clusterUris[$cluster])) {
                continue;
            }

            $rawUri = is_subclass_of($itemClass, Resource::class)
                ? (string) $itemClass::getSlug($panel)
                : (is_subclass_of($itemClass, Page::class) ? (string) $itemClass::getRoutePath($panel) : '');
            $uri = ltrim(trim($rawUri), '/');
            if ($uri === '') {
                continue;
            }

            $map[$clusterUris[$cluster]][] = [
                'class' => $itemClass,
                'label' => (string) $itemClass::getNavigationLabel(),
                'uri' => $uri,
                'sort' => (int) ($itemClass::getNavigationSort() ?? 999),
            ];
        }

        foreach ($map as &$items) {
            usort($items, static fn (array $a, array $b): int => $a['sort'] <=> $b['sort'] ?: strcmp($a['uri'], $b['uri']));
        }
        unset($items);

        return $map;
    }

    /**
     * 校验当前管理员是否允许访问某个 Cluster 下的 Resource / Page 子导航项。
     */
    public static function allows(AdminUser $user, string $itemClass): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if (! method_exists($itemClass, 'getCluster') || blank($itemClass::getCluster())) {
            return true;
        }

        foreach (self::subPageMap() as $clusterUri => $items) {
            foreach ($items as $item) {
                if ($item['class'] !== $itemClass) {
                    continue;
                }

                $siblings = array_map(
                    static fn (array $row): string => $row['uri'],
                    $items,
                );

                return $user->canAccessClusterSubMenu($clusterUri, $item['uri'], $siblings);
            }
        }

        return true;
    }
}
