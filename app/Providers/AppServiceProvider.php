<?php

namespace App\Providers;

use App\Support\AppModules;
use App\Support\FrontLocale;
use App\Support\OfficialCatalog;
use App\Support\SiteKind;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        AppModules::applyRuntimeConfig();
        Paginator::defaultView('front.pagination');
        Paginator::defaultSimpleView('front.pagination');

        // 布局与 home/about/docs 共用同一份品牌，避免各页各自回退到 app.name 后文案不一致。
        View::composer('front.*', function ($view): void {
            $site = SiteSetting::current();

            $data = $view->getData();
            $siteName = $site->brandName((string) config('app.name', 'Jalen'));
            if (SiteKind::is(SiteKind::OFFICIAL)) {
                $siteName = OfficialCatalog::displaySiteName($siteName, FrontLocale::normalize(app()->getLocale()));
            }

            $view->with([
                'siteName' => $siteName,
                'siteLogo' => $site->brandLogoUrl() ?? asset('images/jalen-logo.png'),
                'announcement' => $site->announcement,
                'adminPath' => $data['adminPath'] ?? trim((string) config('jalen-foundation.admin_path', 'admin'), '/'),
            ]);
        });
    }
}
