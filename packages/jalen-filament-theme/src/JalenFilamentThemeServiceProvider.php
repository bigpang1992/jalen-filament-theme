<?php

namespace Jalen\FilamentTheme;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Jalen\FilamentTheme\Foundation\Commands\SyncFilamentDocsCommand;
use Jalen\FilamentTheme\Security\AuditLogger;
use Jalen\FilamentTheme\Security\ConfigureRateLimiting;
use Jalen\FilamentTheme\Security\LogAuthenticationEvents;
use Jalen\FilamentTheme\Support\EnsuresPublicAssets;
use Jalen\FilamentTheme\Support\Image\FileLogic;
use Jalen\FilamentTheme\Support\Image\ImageLogic;

/**
 * Jalen Filament Theme 包入口：视图、语言包、静态资源发布。
 */
class JalenFilamentThemeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/jalen-foundation.php', 'jalen-foundation');
        $this->mergeConfigFrom(__DIR__.'/../config/security.php', 'security');
        $this->mergeConfigFrom(__DIR__.'/../config/captcha.php', 'captcha');

        $this->app->singleton(ImageLogic::class);
        $this->app->singleton(FileLogic::class);
        $this->app->singleton(AuditLogger::class);
    }

    public function boot(): void
    {
        ConfigureRateLimiting::register();

        Event::listen(Login::class, [LogAuthenticationEvents::class, 'handleLogin']);
        Event::listen(Failed::class, [LogAuthenticationEvents::class, 'handleFailed']);
        Event::listen(Logout::class, [LogAuthenticationEvents::class, 'handleLogout']);

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'jalen-filament-theme');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'jalen-filament-theme');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // 启动时同步包内 CSS/JS 到 public，避免「未 publish 就无样式」
        EnsuresPublicAssets::sync();

        $this->publishes([
            __DIR__.'/../config/jalen-foundation.php' => config_path('jalen-foundation.php'),
            __DIR__.'/../config/security.php' => config_path('security.php'),
            __DIR__.'/../config/captcha.php' => config_path('captcha.php'),
        ], 'jalen-foundation-config');

        $this->publishes([
            __DIR__.'/../config/security.php' => config_path('security.php'),
            __DIR__.'/../config/captcha.php' => config_path('captcha.php'),
        ], 'jalen-security-config');

        if ($this->app->runningInConsole()) {
            $this->commands([
                SyncFilamentDocsCommand::class,
            ]);

            $this->publishes([
                __DIR__.'/../resources/css/jalen-style.css' => public_path('css/filament/jalen-style.css'),
                __DIR__.'/../resources/css/jalen-catalog.css' => public_path('css/filament/jalen-catalog.css'),
                __DIR__.'/../resources/css/admin-login-jalen.css' => public_path('css/filament/admin-login-jalen.css'),
                __DIR__.'/../resources/css/admin-dashboard-jalen.css' => public_path('css/filament/admin-dashboard-jalen.css'),
                __DIR__.'/../resources/css/admin-layout-jalen.css' => public_path('css/filament/admin-layout-jalen.css'),
                __DIR__.'/../resources/css/filament-docs.css' => public_path('css/filament/filament-docs.css'),
                __DIR__.'/../resources/js/jalen-metrics.js' => public_path('js/filament/jalen-metrics.js'),
                __DIR__.'/../resources/js/admin-login-screensaver.js' => public_path('js/filament/admin-login-screensaver.js'),
                __DIR__.'/../resources/images/jalen-logo.svg' => public_path('images/jalen-logo.svg'),
                __DIR__.'/../resources/images/admin-login/login_left.png' => public_path('images/admin-login/login_left.png'),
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
