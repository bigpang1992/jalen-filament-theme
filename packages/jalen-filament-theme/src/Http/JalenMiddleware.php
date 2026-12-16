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
    // 此处不可用 config()：withMiddleware 回调早于配置容器就绪
    $proxies = env('TRUSTED_PROXIES');

    if ($proxies === '*') {
      $middleware->trustProxies(at: '*');
    } elseif (filled($proxies)) {
      $middleware->trustProxies(at: array_values(array_filter(array_map('trim', explode(',', (string) $proxies)))));
    }

    $middleware->append(SecurityHeaders::class);
    $middleware->append(GuardAdminAccess::class);
    $middleware->prependToGroup('web', ThrottleCaptchaRequests::class);
    $middleware->prependToGroup('web', BlockSuspiciousRequests::class);
    $middleware->prependToGroup('web', ClarifyLivewireUploadErrors::class);
  }
}
