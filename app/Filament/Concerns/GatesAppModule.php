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
        return AppModules::enabled(self::classString('appModule') ?? '') && parent::isDiscovered();
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        if (filled(static::getCluster())) {
            return null;
        }

        $group = self::classString('appGroupKey') ?? self::classString('appModule') ?? '';

        return (string) __('admin.group.'.$group);
    }

    public static function getNavigationLabel(): string
    {
        return (string) __('admin.nav.'.(self::classString('appNavKey') ?? ''));
    }

    public static function getModelLabel(): string
    {
        $key = self::classString('appModelKey') ?? self::classString('appNavKey') ?? '';

        return (string) __('admin.nav.'.$key);
    }

    public static function getPluralModelLabel(): string
    {
        return static::getModelLabel();
    }

    private static function classString(string $property): ?string
    {
        $value = get_class_vars(static::class)[$property] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
