<?php

namespace Jalen\FilamentTheme;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Tables\Table;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Jalen\FilamentTheme\Forms\Components\JalenRichEditor;
use Jalen\FilamentTheme\Forms\Components\JalenSelect;
use Jalen\FilamentTheme\Foundation\Commands\CheckPublicAssetsCommand;
use Jalen\FilamentTheme\Foundation\Commands\DoctorCommand;
use Jalen\FilamentTheme\Foundation\Commands\ResetAdminPasswordCommand;
use Jalen\FilamentTheme\Foundation\Commands\SyncFilamentDocsCommand;
use Jalen\FilamentTheme\Foundation\Support\ProductionGuard;
use Jalen\FilamentTheme\Foundation\Support\ResourceActionAuthorization;
use Jalen\FilamentTheme\Foundation\Support\ResourceAuditTrail;
use Jalen\FilamentTheme\Http\Middleware\SetAdminLocale;
use Jalen\FilamentTheme\Security\AuditLogger;
use Jalen\FilamentTheme\Security\ConfigureRateLimiting;
use Jalen\FilamentTheme\Security\LogAuthenticationEvents;
use Jalen\FilamentTheme\Support\EnsuresPublicAssets;
use Jalen\FilamentTheme\Support\Image\FileLogic;
use Jalen\FilamentTheme\Support\Image\ImageLogic;
use Jalen\FilamentTheme\Tables\JalenTable;

/**
 * Jalen Filament Theme 包入口：视图、语言包、静态资源发布。
 */
class JalenFilamentThemeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/jalen-foundation.php', 'jalen-foundation');
        $this->mergeConfigFrom(__DIR__.'/../config/jalen-ai.php', 'jalen-ai');
        $this->mergeConfigFrom(__DIR__.'/../config/security.php', 'security');
        $this->mergeConfigFrom(__DIR__.'/../config/captcha.php', 'captcha');

        $this->app->singleton(ImageLogic::class);
        $this->app->singleton(FileLogic::class);
        $this->app->singleton(AuditLogger::class);

        // Table::make / Select::make / RichEditor::make 通过容器解析；子类仍会跑父类 configureUsing。
        $this->app->bind(Table::class, JalenTable::class);
        $this->app->bind(Select::class, JalenSelect::class);
        $this->app->bind(RichEditor::class, JalenRichEditor::class);
    }

    public function boot(): void
    {
        ConfigureRateLimiting::register();

        Event::listen(Login::class, [LogAuthenticationEvents::class, 'handleLogin']);
        Event::listen(Failed::class, [LogAuthenticationEvents::class, 'handleFailed']);
        Event::listen(Logout::class, [LogAuthenticationEvents::class, 'handleLogout']);

        // Panel 插件 middleware 会排在 StartSession 前；按优先级排到 session 之后才能读到 locale。
        $this->app->booted(function (): void {
            $kernel = $this->app->make(HttpKernel::class);
            $kernel->addToMiddlewarePriorityAfter(StartSession::class, SetAdminLocale::class);
        });

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'jalen-filament-theme');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'jalen-filament-theme');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        ProductionGuard::enforce();
        ResourceActionAuthorization::register();
        ResourceAuditTrail::register();

        // 开发期启动时同步包内 CSS/JS 到 public，避免「未 publish 就无样式」；生产默认关，走 vendor:publish。
        // 校验命令必须看到同步前的 public，否则 boot 里的 sync 会先抹平差异。
        if (EnsuresPublicAssets::autoSyncEnabled() && ! $this->runningAssetCheck()) {
            EnsuresPublicAssets::sync();
        }

        $this->publishes([
            __DIR__.'/../config/jalen-foundation.php' => config_path('jalen-foundation.php'),
            __DIR__.'/../config/jalen-ai.php' => config_path('jalen-ai.php'),
            __DIR__.'/../config/security.php' => config_path('security.php'),
            __DIR__.'/../config/captcha.php' => config_path('captcha.php'),
        ], 'jalen-foundation-config');

        $this->publishes([
            __DIR__.'/../config/security.php' => config_path('security.php'),
            __DIR__.'/../config/captcha.php' => config_path('captcha.php'),
        ], 'jalen-security-config');

        if ($this->app->runningInConsole()) {
            $this->commands([
                CheckPublicAssetsCommand::class,
                DoctorCommand::class,
                ResetAdminPasswordCommand::class,
                SyncFilamentDocsCommand::class,
            ]);

            $this->publishes(EnsuresPublicAssets::absoluteMap(), 'jalen-assets');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/jalen-filament-theme'),
            ], 'jalen-views');

            $this->publishes([
                __DIR__.'/../resources/lang' => lang_path('vendor/jalen-filament-theme'),
            ], 'jalen-lang');
        }
    }

    private function runningAssetCheck(): bool
    {
        if (! $this->app->runningInConsole()) {
            return false;
        }

        return in_array('jalen:assets:check', $_SERVER['argv'] ?? [], true);
    }
}
