<?php

namespace Jalen\FilamentTheme\Foundation\Pages;

use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Jalen\FilamentTheme\Foundation\Concerns\TranslatesAdminPageLabels;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminMenu;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Support\ServerSnapshot;
use Jalen\FilamentTheme\Foundation\Support\SystemHealth;

/**
 * Foundation 系统概览：环境、存储、队列与健康检查。首页「仪表盘」由 App\Filament\Pages\Dashboard 接管。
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

    public static function canAccess(): bool
    {
        $user = FoundationConfig::authUser();

        return $user instanceof AdminUser
            && ($user->isSuperAdmin() || $user->hasPermission('ops.view') || $user->hasPermission('settings.manage'));
    }

    public function mount(): void
    {
        $user = FoundationConfig::authUser();
        $name = $user instanceof AdminUser ? $user->getFilamentName() : __('jalen-filament-theme::foundation.dash.admin_fallback');
        $server = ServerSnapshot::collect();
        $health = SystemHealth::collect($server);
        $opsHref = OpsStatus::canAccess() ? OpsStatus::getUrl() : '';
        $securityHref = SecurityOverview::canAccess() ? SecurityOverview::getUrl() : '';

        $this->stats = [
            'admin_name' => $name,
            'pending_hint' => __('jalen-filament-theme::foundation.dash.system_hint'),
            'kpis' => $this->withKpiLinks($this->kpiCards($health), $opsHref, $securityHref),
            'checks' => $health['checks'],
            'ops_href' => $opsHref,
            'security_href' => $securityHref,
            'desk_href' => url('/'.FoundationConfig::panelPath()),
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
            'quick_links' => $this->systemLinks(),
        ];
    }

    /**
     * 系统 KPI。子类覆盖本方法可整组替换；默认走 SystemHealth。
     *
     * @param  array{kpis: list<array<string, mixed>>, checks?: list<array<string, mixed>>}|null  $health
     * @return list<array{tone: string, label: string, value: string, meta: string, href: string, icon: string, alert?: bool}>
     */
    protected function kpiCards(?array $health = null): array
    {
        $health ??= SystemHealth::collect(ServerSnapshot::collect());

        return $health['kpis'];
    }

    /** 前台会员总数。模型类走 FoundationConfig::frontUserModel()。保留给子类统计口径。 */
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

    /**
     * @param  list<array<string, mixed>>  $kpis
     * @return list<array<string, mixed>>
     */
    private function withKpiLinks(array $kpis, string $opsHref, string $securityHref): array
    {
        $opsLabels = [
            (string) __('jalen-filament-theme::foundation.dash.kpi_queue'),
            (string) __('jalen-filament-theme::foundation.dash.kpi_health'),
            (string) __('jalen-filament-theme::foundation.dash.kpi_disk'),
        ];
        $securityLabel = (string) __('jalen-filament-theme::foundation.dash.kpi_env');

        foreach ($kpis as $i => $kpi) {
            if (filled($kpi['href'] ?? null)) {
                continue;
            }
            $label = (string) ($kpi['label'] ?? '');
            if ($opsHref !== '' && in_array($label, $opsLabels, true)) {
                $kpis[$i]['href'] = $opsHref;
            } elseif ($securityHref !== '' && $label === $securityLabel) {
                $kpis[$i]['href'] = $securityHref;
            }
        }

        return $kpis;
    }

    /**
     * @return list<array{label: string, href: string}>
     */
    private function systemLinks(): array
    {
        $links = [];

        if (OpsStatus::canAccess()) {
            $links[] = [
                'label' => __('jalen-filament-theme::foundation.nav.ops_status'),
                'href' => OpsStatus::getUrl(),
            ];
        }
        if (SecurityOverview::canAccess()) {
            $links[] = [
                'label' => __('jalen-filament-theme::foundation.nav.security_overview'),
                'href' => SecurityOverview::getUrl(),
            ];
        }
        if (SiteSettings::canAccess()) {
            $links[] = [
                'label' => __('jalen-filament-theme::foundation.nav.settings'),
                'href' => SiteSettings::getUrl(),
            ];
        }
        if (AiSettings::canAccess()) {
            $links[] = [
                'label' => __('jalen-filament-theme::foundation.nav.ai_settings'),
                'href' => AiSettings::getUrl(),
            ];
        }

        return $links;
    }
}
