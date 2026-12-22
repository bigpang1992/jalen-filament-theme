<?php

namespace Jalen\FilamentTheme\VisualEdit;

use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;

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
        return self::siteEnabled()
            && self::can($permissionSlug)
            && (string) request()->query($queryKey) === '1';
    }

    /** 站点设置总开关，默认关。权限与 ?ve=1 仍要同时满足。 */
    public static function siteEnabled(): bool
    {
        try {
            return (bool) SiteSetting::current()->visual_edit_enabled;
        } catch (\Throwable) {
            return false;
        }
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
