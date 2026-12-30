<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\FrontLocale;
use Closure;
use Illuminate\Http\Request;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Symfony\Component\HttpFoundation\Response;

/**
 * URL 规范化（SEO 去重）：重复斜杠、尾斜杠、常规大写路径统一 301。
 * 保留区分大小写的语言前缀（如 zh_TW）与订单号/重置令牌/图片文件名等参数。
 */
class NormalizeUrl
{
    /** @var list<string> */
    public const SKIP_PREFIXES = [
        'api', 'livewire', '_debugbar', '_ignition', 'up',
        'uploads', 'storage', 'payments', 'stripe', 'auth',
        'broadcasting', 'sanctum', 'telescope', 'pulse',
    ];

    /** @var list<string> 语言前缀之后的敏感/区分大小写路由模式 */
    private const CASE_SENSITIVE_PATTERNS = [
        '#^/(orders|groups|checkout/success|reset)/[^/]+#i',
        '#^/account/email/verify/#i',
        '#^/forum/img/[^/]+#i',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodCacheable() || ! in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $path = $request->getPathInfo();

        if (self::shouldSkip($path)) {
            return $next($request);
        }

        $normalized = $this->normalize($path);

        if ($normalized !== $path) {
            $query = $request->getQueryString();

            return redirect()->to($normalized.($query !== null && $query !== '' ? '?'.$query : ''), 301);
        }

        return $next($request);
    }

    public static function shouldSkip(string $path): bool
    {
        $adminPath = FoundationConfig::panelPath();
        $skipPrefixes = $adminPath !== '' ? [...self::SKIP_PREFIXES, $adminPath] : self::SKIP_PREFIXES;

        foreach ($skipPrefixes as $prefix) {
            if ($path === '/'.$prefix || str_starts_with($path, '/'.$prefix.'/')) {
                return true;
            }
        }

        return false;
    }

    private function normalize(string $path): string
    {
        $hadTrailingSlash = strlen($path) > 1 && str_ends_with($path, '/');
        $path = preg_replace('#/{2,}#', '/', $path) ?? $path;

        if (strlen($path) > 1 && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }

        if ($path === '' || $path === '/') {
            return '/';
        }

        [$canonicalLocale, $rest] = self::splitCanonicalLocale($path);

        if ($rest === '') {
            if ($canonicalLocale === '') {
                return '/';
            }

            // 保留 /{locale}/ 尾斜杠，避免与 FrontLocale::homeUrl() 及浏览器已缓存的 301 冲突。
            return '/'.$canonicalLocale.($hadTrailingSlash ? '/' : '');
        }

        foreach (self::CASE_SENSITIVE_PATTERNS as $pattern) {
            if (preg_match($pattern, $rest) === 1) {
                return ($canonicalLocale !== '' ? '/'.$canonicalLocale : '').$rest;
            }
        }

        return ($canonicalLocale !== '' ? '/'.$canonicalLocale : '').strtolower($rest);
    }

    /**
     * @return array{0: string, 1: string} [标准大小写语言代码或空串, 剩余路径（以 / 开头或空串）]
     */
    public static function splitCanonicalLocale(string $path): array
    {
        $trimmed = trim($path, '/');
        if ($trimmed === '') {
            return ['', ''];
        }

        $segments = explode('/', $trimmed);
        $firstLower = strtolower($segments[0]);

        foreach (FrontLocale::codes() as $code) {
            if (strtolower($code) === $firstLower) {
                array_shift($segments);
                $rest = implode('/', $segments);

                return [$code, $rest === '' ? '' : '/'.$rest];
            }
        }

        return ['', '/'.$trimmed];
    }
}
