<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Jalen\FilamentTheme\Http\JalenMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // 安全头 / 后台 IP 白名单 / 扫描拦截 / 验证码限频 / 可信代理（TRUSTED_PROXIES）
        JalenMiddleware::register($middleware);
        // 支付回调由通道验签保护。
        $middleware->validateCsrfTokens(except: ['payments/callback/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
