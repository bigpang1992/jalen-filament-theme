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

        $pulsePath = trim((string) config('pulse.path', 'pulse'), '/');
        if ($pulsePath !== '' && ($request->is($pulsePath) || $request->is($pulsePath.'/*'))) {
            return true;
        }

        if ($this->isLivewireRequest($request)) {
            return $this->livewireLooksLikeAdmin($request, $prefix);
        }

        return false;
    }

    private function isLivewireRequest(Request $request): bool
    {
        // Livewire 3 实际路径是 /livewire-{hash}/...，/livewire/* 仅兼容旧前缀。
        return $request->is('livewire/*') || str_starts_with($request->path(), 'livewire-');
    }

    private function livewireLooksLikeAdmin(Request $request, string $prefix): bool
    {
        if ($prefix === '') {
            return true;
        }

        $source = (string) $request->headers->get('referer', '');
        if ($source === '') {
            $source = (string) $request->headers->get('origin', '');
        }
        if ($source === '') {
            // GET 脚本无头时放行，避免前台加载 Livewire 资源被误伤；无头写请求仍按后台防绕过。
            return ! $request->isMethodSafe();
        }

        $path = (string) (parse_url($source, PHP_URL_PATH) ?: '');
        if ($path === '' || $path === '/') {
            return ! $request->isMethodSafe();
        }

        $admin = '/'.$prefix;

        return $path === $admin || str_starts_with($path, $admin.'/');
    }
}
