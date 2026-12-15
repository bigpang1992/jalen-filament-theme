<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Jalen\FilamentTheme\Http\Middleware\BlockSuspiciousRequests;
use Jalen\FilamentTheme\Http\Middleware\ClarifyLivewireUploadErrors;
use Jalen\FilamentTheme\Http\Middleware\GuardAdminAccess;
use Jalen\FilamentTheme\Http\Middleware\SecurityHeaders;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // 此处不可用 config()：中间件回调早于配置容器就绪
        $proxies = env('TRUSTED_PROXIES');
        if ($proxies === '*') {
            $middleware->trustProxies(at: '*');
        } elseif (filled($proxies)) {
            $middleware->trustProxies(at: array_values(array_filter(array_map('trim', explode(',', (string) $proxies)))));
        }

        $middleware->append(SecurityHeaders::class);
        $middleware->append(GuardAdminAccess::class);
        $middleware->prependToGroup('web', BlockSuspiciousRequests::class);
        $middleware->prependToGroup('web', ClarifyLivewireUploadErrors::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();