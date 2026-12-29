<?php

namespace App\Support;

use Filament\Clusters\Cluster;
use Filament\Pages\Page;
use Filament\Resources\Resource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Jalen\FilamentTheme\Foundation\Models\AdminMenu;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Support\AdminLocale;
use Jalen\FilamentTheme\Foundation\Support\AdminMenus;
use ReflectionClass;
use UnitEnum;

/**
 * 把当前站点模块的后台入口写入 admin_menu，并按启用状态切换显示。
 * 自定义菜单（extension 为空）一律不动。
 */
final class SiteAdminMenus
{
    public static function sync(): void
    {
        if (! Schema::hasTable('admin_menu')) {
            return;
        }

        AppModules::applyRuntimeConfig();

        $catalog = self::catalog();
        $enabled = AppModules::enabledList();
        if (AppModules::hasCustomerService()) {
            $enabled[] = 'ai_cs';
        }
        $keptIds = [];

        foreach ($catalog as $module => $items) {
            $on = in_array($module, $enabled, true);
            $parentId = self::ensureGroup($module, $on);
            $keptIds[] = $parentId;

            foreach ($items as $item) {
                $itemParentId = $item['group_key'] !== null
                    ? (self::baselineGroupId($item['group_key']) ?? $parentId)
                    : $parentId;
                $keptIds[] = self::ensureItem($item, $itemParentId, $on, $module);
            }
        }

        self::hideOrphanModuleMenus($keptIds);
        self::grantAdministrator($keptIds);
    }

    /**
     * @return array<string, list<array{uri: string, title: string, title_i18n: array<string, string>|null, icon: ?string, order: int, group_key: ?string}>>
     */
    private static function catalog(): array
    {
        $modules = array_keys((array) config('jalen-site.modules', []));
        $out = [];

        foreach ($modules as $module) {
            if (is_string($module) && $module !== '') {
                $out[$module] = [];
            }
        }

        foreach (self::classes() as $class) {
            $module = self::moduleOf($class);
            if ($module === null || ! isset($out[$module])) {
                continue;
            }

            if (! is_subclass_of($class, Cluster::class) && filled($class::getCluster())) {
                continue;
            }

            if (! self::registersNavigation($class)) {
                continue;
            }

            $uri = self::uriOf($class);
            if ($uri === null) {
                continue;
            }

            $defaults = (new ReflectionClass($class))->getDefaultProperties();
            $groupKey = $defaults['navigationGroupKey'] ?? null;

            $out[$module][] = [
                'uri' => $uri,
                'title' => self::labelOf($class, AdminLocale::DEFAULT),
                'title_i18n' => self::titleI18n($class),
                'icon' => self::iconOf($class),
                'order' => self::sortOf($class),
                'group_key' => is_string($groupKey) && $groupKey !== '' ? $groupKey : null,
            ];
        }

        foreach ($out as $module => $items) {
            usort($items, fn (array $a, array $b): int => $a['order'] <=> $b['order'] ?: strcmp($a['uri'], $b['uri']));
            $out[$module] = $items;
        }

        return $out;
    }

    /** @return list<class-string> */
    private static function classes(): array
    {
        $classes = [];

        foreach ([app_path('Filament/Clusters'), app_path('Filament/Resources'), app_path('Filament/Pages')] as $dir) {
            if (! is_dir($dir)) {
                continue;
            }

            foreach (File::allFiles($dir) as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $relative = str_replace(['/', '\\'], '\\', substr($file->getPathname(), strlen(app_path()) + 1, -4));
                $class = 'App\\'.$relative;

                if (! class_exists($class)) {
                    continue;
                }

                if (is_subclass_of($class, Cluster::class) || is_subclass_of($class, Resource::class) || is_subclass_of($class, Page::class)) {
                    $classes[] = $class;
                }
            }
        }

        return $classes;
    }

    /** @param  class-string  $class */
    private static function moduleOf(string $class): ?string
    {
        $defaults = (new ReflectionClass($class))->getDefaultProperties();
        $catalog = array_keys((array) config('jalen-site.modules', []));

        foreach (['appModule', 'demoGroupKey', 'permissionPrefix'] as $property) {
            $value = $defaults[$property] ?? null;
            if (is_string($value) && in_array($value, $catalog, true)) {
                return $value;
            }
        }

        if ($class === \App\Filament\Pages\CmsProfileSettings::class && in_array('cms', $catalog, true)) {
            return 'cms';
        }

        return null;
    }

    /** @param  class-string  $class */
    private static function registersNavigation(string $class): bool
    {
        if (is_subclass_of($class, Cluster::class)) {
            $defaults = (new ReflectionClass($class))->getDefaultProperties();

            return (bool) ($defaults['shouldRegisterNavigation'] ?? true);
        }

        try {
            return (bool) $class::shouldRegisterNavigation();
        } catch (\Throwable) {
            $defaults = (new ReflectionClass($class))->getDefaultProperties();

            return (bool) ($defaults['shouldRegisterNavigation'] ?? true);
        }
    }

    /** @param  class-string  $class */
    private static function uriOf(string $class): ?string
    {
        $defaults = (new ReflectionClass($class))->getDefaultProperties();

        foreach (['slug', 'routePath'] as $property) {
            $value = $defaults[$property] ?? null;
            if (is_string($value) && trim($value) !== '' && trim($value) !== '/') {
                return ltrim(trim($value), '/');
            }
        }

        try {
            if (is_subclass_of($class, Resource::class)) {
                $slug = ltrim((string) $class::getSlug(), '/');

                return $slug !== '' ? $slug : null;
            }

            if (is_subclass_of($class, Page::class)) {
                $path = ltrim((string) $class::getRoutePath(), '/');

                return $path !== '' ? $path : null;
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    /** @param  class-string  $class */
    private static function labelOf(string $class, string $locale): string
    {
        $previous = app()->getLocale();
        app()->setLocale($locale);

        try {
            $label = (string) $class::getNavigationLabel();
        } catch (\Throwable) {
            $label = class_basename($class);
        }

        app()->setLocale($previous);

        return mb_substr($label !== '' ? $label : class_basename($class), 0, 50);
    }

    /**
     * @param  class-string  $class
     * @return array<string, string>|null
     */
    private static function titleI18n(string $class): ?array
    {
        $i18n = [];

        foreach (AdminLocale::codes() as $code) {
            if ($code === AdminLocale::DEFAULT) {
                continue;
            }

            $text = self::labelOf($class, $code);
            if ($text !== '') {
                $i18n[$code] = $text;
            }
        }

        return $i18n === [] ? null : $i18n;
    }

    /** @param  class-string  $class */
    private static function iconOf(string $class): ?string
    {
        try {
            $icon = $class::getNavigationIcon();
        } catch (\Throwable) {
            return null;
        }

        if ($icon instanceof UnitEnum) {
            $icon = $icon instanceof \BackedEnum ? (string) $icon->value : $icon->name;
        }

        if (! is_string($icon) || $icon === '') {
            return null;
        }

        if (str_starts_with($icon, 'o-') || str_starts_with($icon, 's-') || str_starts_with($icon, 'm-')) {
            $icon = 'heroicon-'.$icon;
        } elseif (! str_contains($icon, 'heroicon-') && ! str_contains($icon, '-')) {
            $icon = 'heroicon-o-'.$icon;
        }

        return mb_substr($icon, 0, 80);
    }

    /** @param  class-string  $class */
    private static function sortOf(string $class): int
    {
        try {
            $sort = (int) $class::getNavigationSort();
        } catch (\Throwable) {
            $defaults = (new ReflectionClass($class))->getDefaultProperties();
            $sort = (int) ($defaults['navigationSort'] ?? 0);
        }

        return max(0, $sort + 100);
    }

    private static function ensureGroup(string $module, bool $on): int
    {
        $extension = AdminMenus::moduleExtension($module);
        $meta = (array) config('jalen-site.modules.'.$module, []);
        $permission = is_array($meta['permission'] ?? null) ? $meta['permission'] : [];
        $order = (int) ($permission['order'] ?? 300);
        $title = self::groupTitle($module, AdminLocale::DEFAULT);
        $i18n = [];

        foreach (AdminLocale::codes() as $code) {
            if ($code === AdminLocale::DEFAULT) {
                continue;
            }
            $i18n[$code] = self::groupTitle($module, $code);
        }

        $existing = AdminMenu::query()
            ->where('extension', $extension)
            ->where('parent_id', 0)
            ->where(function ($query): void {
                $query->whereNull('uri')->orWhere('uri', '');
            })
            ->first();

        $payload = [
            'parent_id' => 0,
            'order' => $order,
            'title' => $title,
            'title_i18n' => $i18n === [] ? null : $i18n,
            'icon' => 'heroicon-o-rectangle-stack',
            'uri' => null,
            'extension' => $extension,
            'show' => $on ? 1 : 0,
        ];

        if ($existing) {
            $existing->update($payload);

            return (int) $existing->id;
        }

        return (int) AdminMenu::query()->create($payload)->id;
    }

    private static function baselineGroupId(string $groupKey): ?int
    {
        $title = self::groupTitle($groupKey, AdminLocale::DEFAULT);

        $id = AdminMenu::query()
            ->where('parent_id', 0)
            ->where('extension', '')
            ->where('title', $title)
            ->value('id');

        return $id ? (int) $id : null;
    }

    /**
     * @param  array{uri: string, title: string, title_i18n: array<string, string>|null, icon: ?string, order: int, group_key: ?string}  $item
     */
    private static function ensureItem(array $item, int $parentId, bool $on, ?string $ownerModule = null): int
    {
        $existing = AdminMenu::query()->where('uri', $item['uri'])->first();

        if ($existing && (string) $existing->extension === '') {
            return (int) $existing->id;
        }

        $module = $ownerModule ?? self::moduleFromParent($parentId);
        $payload = [
            'parent_id' => $parentId,
            'order' => $item['order'],
            'title' => $item['title'],
            'title_i18n' => $item['title_i18n'],
            'icon' => $item['icon'],
            'uri' => $item['uri'],
            'extension' => AdminMenus::moduleExtension($module),
            'show' => $on ? 1 : 0,
        ];

        if ($existing) {
            $existing->update($payload);

            return (int) $existing->id;
        }

        return (int) AdminMenu::query()->create($payload)->id;
    }

    private static function moduleFromParent(int $parentId): string
    {
        $extension = (string) (AdminMenu::query()->where('id', $parentId)->value('extension') ?? '');

        return str_starts_with($extension, 'module:') ? substr($extension, 7) : '';
    }

    /** @param  list<int>  $keptIds */
    private static function hideOrphanModuleMenus(array $keptIds): void
    {
        AdminMenu::query()
            ->where('extension', 'like', 'module:%')
            ->whereNotIn('id', $keptIds === [] ? [0] : $keptIds)
            ->update(['show' => 0]);
    }

    /** @param  list<int>  $menuIds */
    private static function grantAdministrator(array $menuIds): void
    {
        $roleId = AdminRole::query()->where('slug', 'administrator')->value('id');

        if (! $roleId || $menuIds === [] || ! Schema::hasTable('admin_role_menu')) {
            return;
        }

        $now = now();
        $existing = DB::table('admin_role_menu')
            ->where('role_id', $roleId)
            ->whereIn('menu_id', $menuIds)
            ->pluck('menu_id')
            ->all();
        $missing = array_values(array_diff($menuIds, array_map('intval', $existing)));

        if ($missing === []) {
            return;
        }

        DB::table('admin_role_menu')->insert(array_map(
            fn (int $menuId): array => [
                'role_id' => $roleId,
                'menu_id' => $menuId,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $missing,
        ));
    }

    private static function groupTitle(string $module, string $locale): string
    {
        $previous = app()->getLocale();
        app()->setLocale($locale);
        $label = (string) __('admin.group.'.$module);
        app()->setLocale($previous);

        if ($label === '' || $label === 'admin.group.'.$module) {
            $label = (string) (config('jalen-site.modules.'.$module.'.label') ?: $module);
        }

        return mb_substr($label, 0, 50);
    }
}
