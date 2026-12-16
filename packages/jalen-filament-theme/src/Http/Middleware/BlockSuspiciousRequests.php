<?php

namespace Jalen\FilamentTheme\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Jalen\FilamentTheme\Support\Security;
use Symfony\Component\HttpFoundation\Response;

/**
 * 拦截明显的扫描器请求（返回 404）。
 *
 * 路径按「整段」匹配而非子串，避免 /files/report.zip、/console/xxx 这类正常业务被误杀；
 * python-requests 等脚本 UA 默认放行（对接方 / 监控常用），需要时用 SECURITY_BLOCK_SCRIPT_UA=true 打开。
 */
class BlockSuspiciousRequests
{
    /** 任一路径段等于它，或以「它 + .」开头（.env.bak、wp-login.php） */
    private const SCAN_SEGMENTS = [
        '.env', '.git', '.svn', '.aws', '.ssh', '.ds_store',
        'wp-admin', 'wp-login', 'wp-content', 'wp-includes', 'wp-config',
        'xmlrpc', 'phpmyadmin', 'adminer', 'cgi-bin', 'eval-stdin', 'actuator',
    ];

    /** 路径以此结尾 */
    private const SCAN_SUFFIXES = ['.sql', '.bak', '.old', '.swp', 'config.php~', 'shell.php'];

    /** 路径包含 */
    private const SCAN_CONTAINS = ['vendor/phpunit'];

    private const SCANNER_UA = [
        'sqlmap', 'nikto', 'nmap', 'masscan', 'zmeu', 'dirbuster', 'gobuster',
        'wpscan', 'acunetix', 'netsparker', 'nessus', 'openvas', 'zgrab',
    ];

    private const SCRIPT_UA = ['python-requests', 'go-http-client', 'scrapy', 'httpclient/'];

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
        $path = strtolower(str_replace('\\', '/', rawurldecode($request->getPathInfo())));

        foreach (explode('/', $path) as $segment) {
            foreach (self::SCAN_SEGMENTS as $needle) {
                if ($segment === $needle || str_starts_with($segment, $needle.'.')) {
                    return true;
                }
            }
        }

        foreach (self::SCAN_SUFFIXES as $suffix) {
            if (str_ends_with($path, $suffix)) {
                return true;
            }
        }

        $contains = [...self::SCAN_CONTAINS, ...array_map('strtolower', (array) config('security.block.extra_paths', []))];

        foreach ($contains as $needle) {
            if ($needle !== '' && str_contains($path, $needle)) {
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

        $needles = self::SCANNER_UA;

        if ((bool) config('security.block.script_user_agents', false)) {
            $needles = [...$needles, ...self::SCRIPT_UA];
        }

        foreach ($needles as $needle) {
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
