<?php

declare(strict_types=1);

namespace App\Filament\Clusters;

use App\Support\AppModules;
use Filament\Clusters\Cluster;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Panel;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

/**
 * 业务模块聚合入口（Cluster）：
 * - 侧栏只展示聚合入口，下属 Resource / Page 统一收入顶部 SubNavigation 标签页；
 * - 重写 prependClusterSlug() 返回原 $slug，保留既有后台 URL 与收藏链接 100% 兼容。
 */
abstract class AppCluster extends Cluster
{
    protected static string $appModule;

    protected static ?string $navigationGroupKey = null;

    protected static string $clusterKey;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    public static function isDiscovered(): bool
    {
        return AppModules::enabled(static::$appModule) && parent::isDiscovered();
    }

    public static function prependClusterSlug(Panel $panel, string $slug): string
    {
        return $slug;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return (string) __('admin.group.'.(static::$navigationGroupKey ?? static::$appModule));
    }

    public static function getNavigationLabel(): string|Htmlable
    {
        return (string) __('admin.cluster.'.static::$clusterKey);
    }

    public function getTitle(): string|Htmlable
    {
        return (string) __('admin.cluster.'.static::$clusterKey);
    }

    public static function getClusterBreadcrumb(): ?string
    {
        return (string) __('admin.cluster.'.static::$clusterKey);
    }
}
