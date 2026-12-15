<?php

namespace App\Providers;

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
        // 布局与 home/about/docs 共用同一份品牌，避免各页各自回退到 app.name 后文案不一致。
        View::composer('front.*', function ($view): void {
            $site = SiteSetting::current();

            $view->with([
                'siteName' => $site->brandName((string) config('app.name', 'Jalen Admin')),
                'siteLogo' => $site->brandLogoUrl() ?? asset('images/jalen-logo.svg'),
            ]);
        });
    }
}
