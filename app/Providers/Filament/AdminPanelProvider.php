<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard as AppDashboard;
use App\Filament\Pages\ShopFinance;
use App\Support\FrontBrand;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;
use Jalen\FilamentTheme\JalenStyleTheme;
use Jalen\FilamentTheme\TableFiltersDisplay;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        FoundationConfig::$guard = 'admin';

        return $panel
            ->default()
            ->id('admin')
            ->path((string) config('jalen-foundation.admin_path', 'j7p3w8'))
            ->login(Login::class)
            ->profile(EditProfile::class, isSimple: false)
            ->authGuard('admin')
            ->brandName(fn (): string => SiteSetting::current()->brandName('Jalen'))
            ->brandLogo(function (): string {
                return SiteSetting::current()->brandLogoUrl()
                    ?? FrontBrand::defaultLogoUrl();
            })
            ->brandLogoHeight('2.75rem')
            // 前后台共用 <x-favicons />（HEAD_START）；不走 Panel::favicon 单链，避免与前台选中文件不一致
            ->favicon(null)
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\\Filament\\Clusters')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->subNavigationPosition(SubNavigationPosition::Top)
            ->navigationGroups([
                NavigationGroup::make(fn (): string => __('admin.group.ai_cs'))->icon(Heroicon::OutlinedSparkles),
                NavigationGroup::make(fn (): string => __('admin.group.cms'))->icon(Heroicon::OutlinedDocumentText),
                NavigationGroup::make(fn (): string => __('admin.group.landing'))->icon(Heroicon::OutlinedRocketLaunch),
                NavigationGroup::make(fn (): string => __('admin.group.forum'))->icon(Heroicon::OutlinedChatBubbleLeftRight),
                NavigationGroup::make(fn (): string => __('admin.group.shop'))->icon(Heroicon::OutlinedShoppingBag),
                NavigationGroup::make(fn (): string => __('admin.group.hr'))->icon(Heroicon::OutlinedBriefcase),
                NavigationGroup::make(fn (): string => __('admin.group.projects'))->icon(Heroicon::OutlinedClipboardDocumentList),
                NavigationGroup::make(fn (): string => __('admin.group.blog'))->icon(Heroicon::OutlinedNewspaper),
                NavigationGroup::make(fn (): string => __('admin.group.members'))->icon(Heroicon::OutlinedUsers),
                NavigationGroup::make(fn (): string => __('admin.group.rbac'))->icon(Heroicon::OutlinedShieldCheck),
                NavigationGroup::make(fn (): string => __('admin.group.system'))->icon(Heroicon::OutlinedCog6Tooth),
            ])
            // Soft+Compact 主题内会 ->topbar(false) 并把搜索/通知放到侧栏上方、用户菜单放到侧栏 footer；
            // 若改回 nativeAppearance()，此处 databaseNotifications() 仍启用顶栏铃铛。
            ->databaseNotifications()
            ->renderHook(
                PanelsRenderHook::HEAD_START,
                fn (): string => view('components.favicons')->render(),
            )
            // 每次进入页面仅展开当前激活菜单所属分组，其余自动收起（仍可手动点击临时展开）
            ->renderHook(
                PanelsRenderHook::SIDEBAR_NAV_START,
                function () use ($panel): string {
                    $collapsed = collect($panel->buildNavigation())
                        ->filter(fn (NavigationGroup $group): bool => $group->isCollapsed())
                        ->map(fn (NavigationGroup $group): string => (string) $group->getLabel())
                        ->filter()
                        ->values()
                        ->all();

                    return '<script>if(window.localStorage){localStorage.setItem("filament:sidebar:collapsed_groups",JSON.stringify('.json_encode($collapsed, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG).'));}</script>';
                },
            )
            // FeaturesOverview 样式走 HEAD（勿写进 Widget Blade 顶层 <link>，Livewire morph 会掏空）
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                function (): string {
                    $absolute = public_path('css/filament/features-overview.css');
                    if (! is_file($absolute)) {
                        return '';
                    }

                    $href = asset('css/filament/features-overview.css').'?v='.filemtime($absolute);

                    return '<link rel="stylesheet" href="'.e($href).'" data-jalen-style="features-overview">';
                },
                scopes: AppDashboard::class,
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                function (): string {
                    $absolute = public_path('css/filament/shop-finance.css');
                    if (! is_file($absolute)) {
                        return '';
                    }

                    $href = asset('css/filament/shop-finance.css').'?v='.filemtime($absolute);

                    return '<link rel="stylesheet" href="'.e($href).'" data-jalen-style="shop-finance">';
                },
                scopes: ShopFinance::class,
            )
            ->plugin(
                // Soft+Compact 自有主题（观感仿制）；回退官方默认改为 ->nativeAppearance()
                JalenStyleTheme::make()
                    ->softCompactAppearance()
                    ->brandTagline('内容管理')
                    ->filtersDisplay(TableFiltersDisplay::Panel)
                    ->withFoundation(),
            )
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
