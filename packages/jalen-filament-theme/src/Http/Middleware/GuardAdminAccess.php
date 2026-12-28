<?php

namespace Jalen\FilamentTheme\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Jalen\FilamentTheme\Support\Security;
use Symfony\Component\HttpFoundation\Response;

class GuardAdminAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('security.middleware.guard_admin_access', true)) {
            return $next($request);
        }

        $allowed = (array) config('security.admin.allowed_ips', []);

        if ($allowed === []) {
            return $next($request);
        }

        if (! $this->isAdminRequest($request)) {
            return $next($request);
        }

        $ip = Security::clientIp($request);

        if (Security::ipAllowed($ip, $allowed)) {
            return $next($request);
        }

        Log::warning('security.admin_denied', [
            'ip' => $ip,
            'path' => mb_substr($request->getPathInfo(), 0, 200),
            'ua' => Security::uaFamily($request),
        ]);

        abort(404);
    }

    private function isAdminRequest(Request $request): bool
    {
        $prefix = Security::adminPathPrefix();

        if ($prefix !== '' && ($request->is($prefix) || $request->is($prefix.'/*'))) {
            return true;
        }

        $requestPath = $request->path();
        if (str_starts_with($requestPath, 'livewire-') || $request->is('livewire/*')) {
            // Livewire 面板更新/资源请求统一按后台请求校验 IP，
            // 不依赖 Referer 与会话状态（本中间件在 StartSession 之前执行）。
            return true;
        }

        return false;
    }
}
