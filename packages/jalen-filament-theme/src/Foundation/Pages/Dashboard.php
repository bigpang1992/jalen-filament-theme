<?php

namespace Jalen\FilamentTheme\Foundation\Pages;

use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Jalen\FilamentTheme\Foundation\Concerns\TranslatesAdminPageLabels;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminMenu;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Pages\ComponentLibrary;
use Jalen\FilamentTheme\Foundation\Pages\SiteSettings;
use Jalen\FilamentTheme\Foundation\Resources\AdminMenus\AdminMenuResource;
use Jalen\FilamentTheme\Foundation\Resources\AdminUsers\AdminUserResource;
use Jalen\FilamentTheme\Foundation\Resources\Users\UserResource;
use Jalen\FilamentTheme\Foundation\Support\ServerSnapshot;

/**
 * Foundation 系统概览（KPI）。首页「仪表盘」由 App\Filament\Pages\Dashboard 接管。
 */
class Dashboard extends BaseDashboard
{
    use TranslatesAdminPageLabels;

    protected static string $adminLabelKey = 'system_overview';

    /**
     * 避开面板默认 `/`：官方 demo 首页由 App\Filament\Pages\Dashboard 接管。
     */
    protected static string $routePath = 'system';

    /**
     * 与 App\Filament\Pages\Dashboard 的 class basename 都是 Dashboard，
     * 若不设 slug，两者会抢同一路由名 filament.admin.pages.dashboard，
     * 导致访问 /system 时侧栏「仪表盘」也被 routeIs 判为选中。
     */
    protected static ?string $slug = 'system';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'jalen-filament-theme::foundation.pages.dashboard';

    /** @var array<string, mixed> */
    public array $stats = [];

    public function mount(): void
    {
        $user = FoundationConfig::authUser();
        $name = $user instanceof AdminUser ? $user->getFilamentName() : __('jalen-filament-theme::foundation.dash.admin_fallback');
        $server = ServerSnapshot::collect();

        $this->stats = [
            'admin_name' => $name,
            'pending_hint' => __('jalen-filament-theme::foundation.dash.pending_hint'),
            'kpis' => $this->kpiCards(),
            'server' => $server['items'],
            'meters' => $server['meters'] !== []
                ? $server['meters']
                : [
                    [
                        'label' => __('jalen-filament-theme::foundation.dash.meter_ready'),
                        'value' => 100,
                        'foot' => __('jalen-filament-theme::foundation.dash.meter_ready_foot'),
                    ],
                ],
            'quick_links' => array_values(array_filter([
                [
                    'label' => __('jalen-filament-theme::foundation.nav.admins'),
                    'href' => AdminUserResource::getUrl('index'),
                ],
                [
                    'label' => __('jalen-filament-theme::foundation.nav.menus'),
                    'href' => AdminMenuResource::getUrl('index'),
                ],
                FoundationConfig::hasFrontUserModel() ? [
                    'label' => __('jalen-filament-theme::foundation.nav.users'),
                    'href' => UserResource::getUrl('index'),
                ] : null,
                [
                    'label' => __('jalen-filament-theme::foundation.nav.settings'),
                    'href' => SiteSettings::getUrl(),
                ],
                [
                    'label' => __('jalen-filament-theme::foundation.nav.components'),
                    'href' => ComponentLibrary::getUrl(),
                ],
            ])),
        ];
    }

    /**
     * 三张 KPI。子类覆盖本方法可整组替换；只改统计口径时覆盖对应 count*（经 static:: 晚绑定）。
     *
     * @return list<array{tone: string, label: string, value: string, meta: string, href: string, icon: string}>
     */
    protected function kpiCards(): array
    {
        return [
            [
                'tone' => 'users',
                'label' => __('jalen-filament-theme::foundation.dash.kpi_users'),
                'value' => static::formatKpiCount(static::countFrontUsers()),
                'meta' => __('jalen-filament-theme::foundation.dash.kpi_users_meta'),
                'href' => FoundationConfig::hasFrontUserModel() ? UserResource::getUrl('index') : '#',
                'icon' => 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z',
            ],
            [
                'tone' => 'brand',
                'label' => __('jalen-filament-theme::foundation.dash.kpi_admins'),
                'value' => static::formatKpiCount(static::countAdminUsers()),
                'meta' => __('jalen-filament-theme::foundation.dash.kpi_admins_meta'),
                'href' => AdminUserResource::getUrl('index'),
                'icon' => 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z',
            ],
            [
                'tone' => 'pending',
                'label' => __('jalen-filament-theme::foundation.dash.kpi_menus'),
                'value' => static::formatKpiCount(static::countAdminMenus()),
                'meta' => __('jalen-filament-theme::foundation.dash.kpi_menus_meta'),
                'href' => AdminMenuResource::getUrl('index'),
                'icon' => 'M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5',
            ],
        ];
    }

    /** 前台会员总数。模型类走 FoundationConfig::frontUserModel()。 */
    protected static function countFrontUsers(): int
    {
        if (! FoundationConfig::hasFrontUserModel()) {
            return 0;
        }

        $model = FoundationConfig::frontUserModel();

        return $model::query()->count();
    }

    /** 后台管理员账号总数。 */
    protected static function countAdminUsers(): int
    {
        return AdminUser::query()->count();
    }

    /** 后台菜单条目总数，含分组与未在侧栏显示的项。 */
    protected static function countAdminMenus(): int
    {
        return AdminMenu::query()->count();
    }

    protected static function formatKpiCount(int $count): string
    {
        return number_format($count);
    }
}
