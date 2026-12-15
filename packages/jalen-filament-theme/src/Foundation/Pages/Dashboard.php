<?php

namespace Jalen\FilamentTheme\Foundation\Pages;

use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Jalen\FilamentTheme\Foundation\Concerns\TranslatesAdminPageLabels;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Pages\ComponentLibrary;
use Jalen\FilamentTheme\Foundation\Pages\SiteSettings;
use Jalen\FilamentTheme\Foundation\Resources\AdminMenus\AdminMenuResource;
use Jalen\FilamentTheme\Foundation\Resources\AdminUsers\AdminUserResource;
use Jalen\FilamentTheme\Foundation\Resources\Users\UserResource;
use Jalen\FilamentTheme\Foundation\Support\ServerSnapshot;

/**
 * 后台仪表盘（完整壳 + 占位数据；业务方可替换 stats）。
 */
class Dashboard extends BaseDashboard
{
    use TranslatesAdminPageLabels;

    protected static string $adminLabelKey = 'dashboard';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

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
            'kpis' => [
                [
                    'tone' => 'users',
                    'label' => __('jalen-filament-theme::foundation.dash.placeholder_users'),
                    'value' => '—',
                    'meta' => __('jalen-filament-theme::foundation.dash.placeholder_hint'),
                    'href' => UserResource::getUrl('index'),
                    'icon' => 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z',
                ],
                [
                    'tone' => 'brand',
                    'label' => __('jalen-filament-theme::foundation.dash.placeholder_admins'),
                    'value' => '—',
                    'meta' => __('jalen-filament-theme::foundation.dash.placeholder_hint'),
                    'href' => AdminUserResource::getUrl('index'),
                    'icon' => 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z',
                ],
                [
                    'tone' => 'pending',
                    'label' => __('jalen-filament-theme::foundation.dash.placeholder_tasks'),
                    'value' => '—',
                    'meta' => __('jalen-filament-theme::foundation.dash.placeholder_hint'),
                    'href' => AdminMenuResource::getUrl('index'),
                    'icon' => 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
                ],
            ],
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
            'quick_links' => [
                [
                    'label' => __('jalen-filament-theme::foundation.nav.admins'),
                    'href' => AdminUserResource::getUrl('index'),
                ],
                [
                    'label' => __('jalen-filament-theme::foundation.nav.menus'),
                    'href' => AdminMenuResource::getUrl('index'),
                ],
                [
                    'label' => __('jalen-filament-theme::foundation.nav.users'),
                    'href' => UserResource::getUrl('index'),
                ],
                [
                    'label' => __('jalen-filament-theme::foundation.nav.settings'),
                    'href' => SiteSettings::getUrl(),
                ],
                [
                    'label' => __('jalen-filament-theme::foundation.nav.components'),
                    'href' => ComponentLibrary::getUrl(),
                ],
            ],
        ];
    }
}
