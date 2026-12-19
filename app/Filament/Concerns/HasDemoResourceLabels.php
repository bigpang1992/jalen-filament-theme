<?php

namespace App\Filament\Concerns;

use App\Support\AppModules;
use Jalen\FilamentTheme\Foundation\Concerns\HasResourcePermissions;
use UnitEnum;

/**
 * 演示 Resource 公共能力：
 * - 导航 / 模型标签走 lang/admin.php 的键（$demoNavKey、可选 $demoModelKey、$demoGroupKey）；
 * - RBAC：按 $permissionPrefix.view|create|update|delete 判定；
 * - 对应模块关闭时不被 Panel 发现（路由与侧栏一并消失）。
 */
trait HasDemoResourceLabels
{
    use HasResourcePermissions;

    public static function isDiscovered(): bool
    {
        $module = static::$permissionPrefix ?? static::$demoGroupKey ?? '';

        return AppModules::enabled((string) $module) && parent::isDiscovered();
    }

    public static function getNavigationLabel(): string
    {
        return (string) __('admin.nav.'.static::$demoNavKey);
    }

    public static function getModelLabel(): string
    {
        return (string) __('admin.nav.'.(static::$demoModelKey ?? static::$demoNavKey));
    }

    public static function getPluralModelLabel(): string
    {
        return static::getModelLabel();
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return (string) __('admin.group.'.static::$demoGroupKey);
    }
}
