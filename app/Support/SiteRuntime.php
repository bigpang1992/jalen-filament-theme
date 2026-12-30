<?php

namespace App\Support;

use App\Models\Landing\LandingPage;
use App\Models\SiteRuntime as SiteRuntimeModel;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Once;
use Jalen\FilamentTheme\Foundation\Support\AdminPermissions;

/**
 * 切换站点类型 / 皮肤 / 落地页首页，并同步权限点。
 */
final class SiteRuntime
{
    private static bool $syncingPermissions = false;

    public static function setKind(string $kind, bool $seed = true): void
    {
        $kind = strtolower(trim($kind));
        if (! in_array($kind, SiteKind::implemented(), true)) {
            throw new \InvalidArgumentException('不支持的站点类型：'.$kind);
        }

        self::ensureRow()->update(['site_kind' => $kind]);
        self::refresh();

        $skin = self::skin();
        if (is_string($skin) && $skin !== '' && FrontTemplates::find($skin, $kind) === null) {
            self::ensureRow()->update(['front_skin' => null]);
            self::refresh();
        }

        if ($seed) {
            SiteSeeder::seedForCurrentKind();
        }

        if ($kind === SiteKind::OFFICIAL && (self::skin() === null || self::skin() === '')) {
            self::setSkin(FrontSkin::CORP);
        }

        if ($kind === SiteKind::SHOP && (self::skin() === null || self::skin() === '')) {
            self::setSkin(FrontSkin::MALL);
        }

        if ($kind === SiteKind::FORUM_SHOP && (self::skin() === null || self::skin() === '')) {
            self::setSkin(FrontSkin::FORUM);
        }

        self::syncPermissions();
    }

    public static function setSkin(?string $slug): void
    {
        $slug = is_string($slug) ? trim($slug) : '';
        if ($slug !== '' && FrontTemplates::find($slug) === null) {
            throw new \InvalidArgumentException('当前站点类型不能使用该皮肤：'.$slug);
        }

        self::ensureRow()->update(['front_skin' => $slug !== '' ? $slug : null]);
        self::refresh();
    }

    public static function setLandingHome(?int $pageId): void
    {
        if ($pageId !== null && class_exists(LandingPage::class) && Schema::hasTable('landing_pages')) {
            LandingPage::query()->update(['is_home' => false]);
            $page = LandingPage::query()->find($pageId);
            if ($page) {
                $page->update(['is_home' => true]);
            }
        }

        self::ensureRow()->update(['landing_home_id' => $pageId]);
        self::refresh();
    }

    public static function landingHomeId(): ?int
    {
        $id = SiteRuntimeModel::current()->landing_home_id;

        return $id ? (int) $id : null;
    }

    public static function skin(): ?string
    {
        $skin = SiteRuntimeModel::current()->front_skin;
        if (is_string($skin) && $skin !== '') {
            return $skin;
        }

        $fallback = (string) config('jalen-site.skin', '');

        return $fallback !== '' ? $fallback : null;
    }

    /**
     * @param  list<string>  $locales
     * @return array{enabled: bool, default: string, locales: list<string>, corrected: bool}
     */
    public static function setFrontLocales(bool $enabled, string $default, array $locales): array
    {
        $settings = FrontLocale::sanitizeSettings($enabled, $default, $locales);

        if (! Schema::hasTable('jalen_site_runtime')
            || ! Schema::hasColumn('jalen_site_runtime', 'front_i18n_enabled')) {
            return $settings;
        }

        self::ensureRow()->update([
            'front_i18n_enabled' => $settings['enabled'],
            'front_default_locale' => $settings['default'],
            'front_locales' => $settings['locales'],
        ]);
        self::refresh();

        return $settings;
    }

    public static function refresh(): void
    {
        SiteRuntimeModel::forgetCurrent();
        TableExists::flush();
        Once::flush();
        AppModules::applyRuntimeConfig();
    }

    public static function syncPermissions(): void
    {
        if (self::$syncingPermissions) {
            return;
        }

        self::$syncingPermissions = true;
        try {
            AppModules::applyRuntimeConfig();

            if (Schema::hasTable('admin_permissions')) {
                AdminPermissions::sync();
                AppModules::mirrorInboxRolePermissions();
            }

            SiteAdminMenus::sync();
            SiteRoles::sync();
        } finally {
            self::$syncingPermissions = false;
        }
    }

    private static function ensureRow(): SiteRuntimeModel
    {
        $row = SiteRuntimeModel::query()->first();
        if ($row) {
            return $row;
        }

        return SiteRuntimeModel::query()->create([
            'site_kind' => SiteKind::current(),
            'front_skin' => self::skin(),
        ]);
    }
}
