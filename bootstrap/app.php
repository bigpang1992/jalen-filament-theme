<?php

use App\Http\Middleware\ApplyUrlRedirect;
use App\Http\Middleware\AttachRequestContext;
use App\Http\Middleware\NormalizeUrl;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Jalen\FilamentTheme\Http\JalenMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // 安全头 / 后台 IP 白名单 / 扫描拦截 / 验证码限频 / 可信代理（TRUSTED_PROXIES）
        JalenMiddleware::register($middleware);
        // SEO：全局前置中间件，在路由匹配前统一大小写/尾斜杠/重复斜杠，再查失效路径 301。
        $middleware->prepend([
            AttachRequestContext::class,
            NormalizeUrl::class,
            ApplyUrlRedirect::class,
        ]);
        // 支付回调与 Stripe Webhook 由签名验证保护。
        $middleware->validateCsrfTokens(except: ['payments/callback/*', 'stripe/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
