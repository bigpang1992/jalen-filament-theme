<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Pages\Auth\Login;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Enums\Width;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Jalen\FilamentTheme\FormLayout;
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
            ->maxContentWidth(Width::Full)
            ->brandName(fn (): string => SiteSetting::current()->brandName('Jalen Admin'))
            ->brandLogo(function (): string {
                return SiteSetting::current()->brandLogoUrl()
                    ?? asset('images/jalen-logo.svg');
            })
            ->brandLogoHeight('2.25rem')
            ->plugin(
                JalenStyleTheme::make()
                    // 登录品牌名留空，回退 Panel::brandName（已接站点设置）
                    ->brandTagline('管理后台')
                    ->filtersDisplay(TableFiltersDisplay::RightSide)
                    ->formLayout(FormLayout::Block)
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