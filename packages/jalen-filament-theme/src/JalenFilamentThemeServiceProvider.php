<?php

namespace Jalen\FilamentTheme;

use Illuminate\Support\ServiceProvider;
use Jalen\FilamentTheme\Foundation\Commands\SyncFilamentDocsCommand;
use Jalen\FilamentTheme\Support\EnsuresPublicAssets;

/**
 * Jalen Filament Theme 包入口：视图、语言包、静态资源发布。
 */
class JalenFilamentThemeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/jalen-foundation.php', 'jalen-foundation');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'jalen-filament-theme');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'jalen-filament-theme');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // 启动时同步包内 CSS/JS 到 public，避免「未 publish 就无样式」
        EnsuresPublicAssets::sync();

        $this->publishes([
            __DIR__.'/../config/jalen-foundation.php' => config_path('jalen-foundation.php'),
        ], 'jalen-foundation-config');

        if ($this->app->runningInConsole()) {
            $this->commands([
                SyncFilamentDocsCommand::class,
            ]);

            $this->publishes([
                __DIR__.'/../resources/css/jalen-style.css' => public_path('css/filament/jalen-style.css'),
                __DIR__.'/../resources/css/jalen-catalog.css' => public_path('css/filament/jalen-catalog.css'),
                __DIR__.'/../resources/css/admin-login-jalen.css' => public_path('css/filament/admin-login-jalen.css'),
                __DIR__.'/../resources/js/jalen-metrics.js' => public_path('js/filament/jalen-metrics.js'),
            ], 'jalen-assets');

            if (is_file(__DIR__.'/../resources/js/apexcharts.min.js')) {
                $this->publishes([
                    __DIR__.'/../resources/js/apexcharts.min.js' => public_path('js/filament/apexcharts.min.js'),
                ], 'jalen-assets');
            }

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/jalen-filament-theme'),
            ], 'jalen-views');

            $this->publishes([
                __DIR__.'/../resources/lang' => lang_path('vendor/jalen-filament-theme'),
            ], 'jalen-lang');
        }
    }
}
