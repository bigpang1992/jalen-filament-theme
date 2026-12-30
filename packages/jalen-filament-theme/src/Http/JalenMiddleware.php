<?php

namespace Jalen\FilamentTheme\Http;

use Illuminate\Foundation\Configuration\Middleware;
use Jalen\FilamentTheme\Http\Middleware\BlockSuspiciousRequests;
use Jalen\FilamentTheme\Http\Middleware\ClarifyLivewireUploadErrors;
use Jalen\FilamentTheme\Http\Middleware\GuardAdminAccess;
use Jalen\FilamentTheme\Http\Middleware\SecurityHeaders;
use Jalen\FilamentTheme\Http\Middleware\ThrottleCaptchaRequests;

/**
 * bootstrap/app.php 一行接入包内全局中间件：
 *
 *   ->withMiddleware(fn (Middleware $m) => JalenMiddleware::register($m))
 */
final class JalenMiddleware
{
  public static function register(Middleware $middleware): void
  {
    // TRUSTED_PROXIES 在 AppServiceProvider::boot() 中读取 config('security.trusted_proxies') 后调用 TrustProxies::at()，
    // 确保 config:cache 后依然生效且包内不越界调用 env()。
    $middleware->append(SecurityHeaders::class);
    $middleware->append(GuardAdminAccess::class);
    $middleware->prependToGroup('web', ThrottleCaptchaRequests::class);
    $middleware->prependToGroup('web', BlockSuspiciousRequests::class);
    $middleware->prependToGroup('web', ClarifyLivewireUploadErrors::class);
  }
}
