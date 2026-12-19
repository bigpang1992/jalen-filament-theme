<?php

namespace App\Filament\Concerns;

use App\Support\AppModules;
use Jalen\FilamentTheme\Foundation\Concerns\HasResourcePermissions;
use UnitEnum;

/**
 * 业务模块 Resource：按 AppModules 决定是否被 Panel 发现，RBAC 走 $permissionPrefix。
 */
trait GatesAppModule
{
    use HasResourcePermissions;

    public static function isDiscovered(): bool
    {
        return AppModules::enabled(static::$appModule) && parent::isDiscovered();
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return (string) __('admin.group.'.(static::$appGroupKey ?? static::$appModule));
    }

    public static function getNavigationLabel(): string
    {
        return (string) __('admin.nav.'.static::$appNavKey);
    }

    public static function getModelLabel(): string
    {
        return (string) __('admin.nav.'.(static::$appModelKey ?? static::$appNavKey));
    }

    public static function getPluralModelLabel(): string
    {
        return static::getModelLabel();
    }
}
