<?php

namespace App\Filament\Concerns;

use App\Support\AppModules;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Support\ClusterSubMenuAccess;
use UnitEnum;

/**
 * 演示模块仪表盘：归入对应侧栏分组（避免与首页「仪表盘」并列），按 {$demoGroupKey}.view 鉴权。
 */
trait GatesDemoDashboard
{
    public static function isDiscovered(): bool
    {
        return AppModules::enabled((string) static::$demoGroupKey) && parent::isDiscovered();
    }

    public static function canAccess(): bool
    {
        $user = FoundationConfig::authUser();

        return $user instanceof AdminUser
            && $user->hasPermission(static::$demoGroupKey.'.view')
            && ClusterSubMenuAccess::allows($user, static::class);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        if (filled(static::getCluster())) {
            return null;
        }

        return (string) __('admin.group.'.static::$demoGroupKey);
    }
}
