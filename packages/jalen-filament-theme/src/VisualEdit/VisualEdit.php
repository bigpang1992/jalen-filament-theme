<?php

namespace Jalen\FilamentTheme\VisualEdit;

use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;

/**
 * 前台可视化编辑门禁与资源路径助手。
 */
final class VisualEdit
{
    public static function can(string $permissionSlug): bool
    {
        $user = FoundationConfig::authUser() ?? auth('admin')->user();

        return $user instanceof AdminUser && $user->hasPermission($permissionSlug);
    }

    public static function enabled(string $permissionSlug, string $queryKey = 've'): bool
    {
        return self::can($permissionSlug) && (string) request()->query($queryKey) === '1';
    }

    public static function cssUrl(): string
    {
        return asset('css/filament/jalen-visual-edit.css');
    }

    public static function jsUrl(): string
    {
        return asset('js/filament/jalen-visual-edit.js');
    }
}
