<?php

namespace Jalen\FilamentTheme\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Jalen\FilamentTheme\Support\Security;
use Symfony\Component\HttpFoundation\Response;

class BlockSuspiciousRequests
{
    private const SCAN_PATHS = [
        '.env', '.git/', '.git\\', 'wp-admin', 'wp-login', 'wp-content',
        'phpmyadmin', 'pma/', 'adminer', '.sql', '.bak', '.zip', '.tar',
        'xmlrpc.php', 'wp-config', 'config.php~', '.ds_store',
        'cgi-bin/', 'vendor/phpunit', 'eval-stdin', 'shell.php',
        'actuator/', 'console/', '.aws/', '.ssh/',
    ];

    private const BAD_UA = [
        'sqlmap', 'nikto', 'nmap', 'masscan', 'zmeu', 'dirbuster', 'gobuster',
        'wpscan', 'acunetix', 'netsparker', 'nessus', 'openvas', 'zgrab',
        'python-requests', 'go-http-client', 'scrapy', 'httpclient/',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('security.middleware.block_suspicious_requests', true)) {
            return $next($request);
        }

        if ($this->isScanPath($request) || $this->hasBadUserAgent($request) || $this->isBlankUaWrite($request)) {
            Log::warning('security.request.blocked', [
                'ip' => Security::clientIp($request),
                'method' => $request->getMethod(),
                'path' => mb_substr($request->getPathInfo(), 0, 200),
                'ua' => Security::uaFamily($request),
            ]);

            abort(404);
        }

        return $next($request);
    }

    private function isScanPath(Request $request): bool
    {
        $path = strtolower(rawurldecode($request->getPathInfo()));

        foreach (self::SCAN_PATHS as $needle) {
            if (str_contains($path, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function hasBadUserAgent(Request $request): bool
    {
        $ua = strtolower((string) $request->userAgent());

        if ($ua === '') {
            return false;
        }

        foreach (self::BAD_UA as $needle) {
            if (str_contains($ua, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function isBlankUaWrite(Request $request): bool
    {
        if (in_array($request->getMethod(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return false;
        }

        return trim((string) $request->userAgent()) === '';
    }
}