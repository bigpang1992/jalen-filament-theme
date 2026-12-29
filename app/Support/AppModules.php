<?php

namespace App\Support;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Jalen\FilamentTheme\Foundation\Models\AdminPermission;

/**
 * 业务模块开关：由站点类型推导，演示模块仍受 JALEN_DEMO_MODULES 总闸约束。
 */
final class AppModules
{
    /** @var list<string> */
    public const DEMO = ['shop', 'hr', 'projects', 'blog'];

    public static function enabled(string $module): bool
    {
        $module = strtolower(trim($module));
        if ($module === '') {
            return false;
        }

        if (! in_array($module, self::enabledList(), true)) {
            return false;
        }

        if (self::isDemo($module) && ! self::demoFilesPresent()) {
            return false;
        }

        if (self::isDemo($module) && ! self::demoMasterSwitch()) {
            return false;
        }

        return true;
    }

    /**
     * @return list<string>
     */
    public static function enabledList(): array
    {
        return once(function (): array {
            $modules = SiteKind::modulesFor(SiteKind::current());

            return array_values(array_filter(
                $modules,
                function (string $module): bool {
                    if (self::isDemo($module) && (! self::demoFilesPresent() || ! self::demoMasterSwitch())) {
                        return false;
                    }

                    return true;
                },
            ));
        });
    }

    public static function anyDemoEnabled(): bool
    {
        foreach (self::DEMO as $module) {
            if (self::isDemo($module) && self::enabled($module)) {
                return true;
            }
        }

        return false;
    }

    public static function hasStorefront(): bool
    {
        return SiteKind::hasStorefront() && self::enabled('shop');
    }

    public static function hasForum(): bool
    {
        return self::enabled('forum');
    }

    public static function hasCustomerService(): bool
    {
        return SiteKind::isDeliverable();
    }

    public static function isDemo(string $module): bool
    {
        if ($module === 'shop' && SiteKind::hasStorefront()) {
            return false;
        }

        return in_array($module, self::DEMO, true);
    }

    public static function demoMasterSwitch(): bool
    {
        return (bool) config('jalen-site.demo_modules', true);
    }

    public static function demoFilesPresent(): bool
    {
        return is_dir(app_path('Filament/Resources/Blog'))
            || is_dir(app_path('Filament/Resources/HR'));
    }

    /**
     * @return array<string, array{label: string, order: int}>
     */
    public static function permissionModules(): array
    {
        $out = [];
        $catalog = (array) config('jalen-site.modules', []);
        $enabled = self::enabledList();

        $add = function (string $module) use (&$out, $catalog): void {
            $meta = is_array($catalog[$module] ?? null) ? $catalog[$module] : [];
            $permission = is_array($meta['permission'] ?? null) ? $meta['permission'] : [];
            $out[$module] = [
                'label' => (string) ($permission['label'] ?? ('admin.group.'.$module)),
                'order' => (int) ($permission['order'] ?? 300),
            ];
        };

        foreach ($enabled as $module) {
            $add($module);
        }

        foreach ($catalog as $module => $meta) {
            if (! is_string($module) || ! is_array($meta)) {
                continue;
            }
            $when = $meta['when'] ?? null;
            if (! is_string($when) || $when === '' || ! in_array($when, $enabled, true)) {
                continue;
            }
            $add($module);
        }

        if (self::hasCustomerService()) {
            $add('ai_cs');
        }

        return $out;
    }

    /**
     * 已有内容/落地页权限的角色补上对应收件权限，避免拆分后原角色看不到收件箱。
     * 只给收件权限、不给内容权限的角色不会被反向加上内容权限。
     */
    public static function mirrorInboxRolePermissions(): void
    {
        if (! Schema::hasTable('admin_permissions') || ! Schema::hasTable('admin_role_permissions')) {
            return;
        }

        $map = [
            'cms' => 'cms_inquiries',
            'landing' => 'landing_leads',
        ];

        foreach ($map as $parent => $child) {
            if (! self::enabled($parent)) {
                continue;
            }
            foreach (['view', 'create', 'update', 'delete'] as $action) {
                $from = AdminPermission::query()->where('slug', $parent.'.'.$action)->value('id');
                $to = AdminPermission::query()->where('slug', $child.'.'.$action)->value('id');
                if (! $from || ! $to) {
                    continue;
                }
                $rows = [];
                foreach (DB::table('admin_role_permissions')->where('permission_id', $from)->pluck('role_id') as $roleId) {
                    $rows[] = ['role_id' => (int) $roleId, 'permission_id' => (int) $to];
                }
                if ($rows !== []) {
                    DB::table('admin_role_permissions')->insertOrIgnore($rows);
                }
            }
        }
    }

    public static function applyRuntimeConfig(): void
    {
        Config::set('jalen-foundation.demo_modules', self::anyDemoEnabled());
        Config::set('jalen-foundation.permission_modules', self::permissionModules());
        Config::set('jalen-foundation.site_module_catalog', array_values(array_filter(
            array_keys((array) config('jalen-site.modules', [])),
            fn (mixed $key): bool => is_string($key) && $key !== '',
        )));
        Config::set('jalen-site.kind', SiteKind::current());
        $kind = SiteKind::current();
        Config::set('jalen-foundation.site_settings.show_contact', true);
        Config::set('jalen-foundation.site_settings.show_notify', self::enabled('cms') || self::enabled('landing'));
        Config::set('jalen-foundation.site_settings.show_commerce', self::enabled('shop'));
        Config::set('jalen-foundation.site_settings.show_visual_edit', in_array($kind, [SiteKind::OFFICIAL, SiteKind::LANDING], true));
    }
}
