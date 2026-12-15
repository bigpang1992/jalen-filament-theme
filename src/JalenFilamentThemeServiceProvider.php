<?php

namespace Jalen\FilamentTheme;

use Illuminate\Support\ServiceProvider;

/**
 * Jalen Filament Theme 包入口：视图、语言包、静态资源发布。
 */
class JalenFilamentThemeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'jalen-filament-theme');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'jalen-filament-theme');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../resources/css/jalen-style.css' => public_path('css/filament/jalen-style.css'),
                __DIR__.'/../resources/css/jalen-catalog.css' => public_path('css/filament/jalen-catalog.css'),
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
