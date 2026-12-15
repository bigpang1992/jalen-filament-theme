<?php

namespace Jalen\FilamentTheme\Security;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Jalen\FilamentTheme\Support\Security;

/**
 * 安全审计日志（登录、限流、敏感操作）。
 *
 * 默认写入 logging 通道 `security`（宿主 config/logging.php 需配置；
 * 未配置时回退到 default 通道）。
 */
class AuditLogger
{
    public function loginSucceeded(Request $request, string $guard, ?string $identifier = null): void
    {
        $this->write('auth.login_succeeded', $request, [
            'guard' => $guard,
            'identifier' => $identifier ? Security::maskEmail($identifier) : null,
        ]);
    }

    public function loginFailed(Request $request, string $guard, ?string $identifier = null, string $reason = 'invalid_credentials'): void
    {
        $this->write('auth.login_failed', $request, [
            'guard' => $guard,
            'identifier' => $identifier ? Security::maskEmail($identifier) : null,
            'reason' => $reason,
        ], 'warning');
    }

    public function logout(Request $request, string $guard): void
    {
        $this->write('auth.logout', $request, [
            'guard' => $guard,
            'admin' => $request->user($guard)?->getAuthIdentifier(),
        ]);
    }

    public function throttled(Request $request, string $limiter): void
    {
        $this->write('security.throttled', $request, ['limiter' => $limiter], 'warning');
    }

    public function adminAccessDenied(Request $request): void
    {
        $this->write('security.admin_denied', $request, [], 'warning');
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function event(string $event, Request $request, array $context = [], string $level = 'info'): void
    {
        $this->write($event, $request, $context, $level);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function write(string $event, Request $request, array $context = [], string $level = 'info'): void
    {
        $channel = config('logging.channels.security') ? 'security' : config('logging.default', 'stack');

        Log::channel($channel)->{$level}($event, array_merge($context, [
            'ip' => Security::clientIp($request),
            'method' => $request->getMethod(),
            'path' => mb_substr($request->getPathInfo(), 0, 200),
            'ua' => Security::uaFamily($request),
        ]));
    }
}
