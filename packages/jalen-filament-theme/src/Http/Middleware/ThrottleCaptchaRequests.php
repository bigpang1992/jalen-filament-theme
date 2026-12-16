<?php

namespace Jalen\FilamentTheme\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Jalen\FilamentTheme\Security\AuditLogger;
use Jalen\FilamentTheme\Support\Security;
use Symfony\Component\HttpFoundation\Response;

/**
 * mews/captcha 的 /captcha/* 路由自带 web 组、无限流；每张图都要 GD 绘制，按 IP 限频防被刷 CPU。
 */
class ThrottleCaptchaRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('captcha', 'captcha/*')) {
            return $next($request);
        }

        $key = 'captcha:'.Security::clientIp($request);
        $limit = max(1, (int) config('security.limits.captcha_per_minute', 30));

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            app(AuditLogger::class)->throttled($request, 'captcha');

            abort(429);
        }

        RateLimiter::hit($key, 60);

        return $next($request);
    }
}
