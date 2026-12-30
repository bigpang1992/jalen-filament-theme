<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * URL 规范化（SEO 去重）：重复斜杠、尾斜杠、大写路径统一 301。
 *
 * 背景：MySQL 的 utf8mb4_unicode_ci 比较不区分大小写，
 * 相同实体可能通过大小写不同的 URL 同时命中，稀释权重。
 *
 * 只处理 GET/HEAD，且跳过后台、API 与静态上传路径。
 */
class NormalizeUrl
{
    /** @var list<string> */
    private const SKIP_PREFIXES = ['api', 'livewire', '_debugbar', '_ignition', 'up', 'uploads', 'storage', 'payments'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodCacheable() || ! in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $path = $request->getPathInfo();

        $adminPath = trim((string) config('jalen-foundation.admin_path', 'admin'), '/');
        $skipPrefixes = $adminPath !== '' ? [...self::SKIP_PREFIXES, $adminPath] : self::SKIP_PREFIXES;

        foreach ($skipPrefixes as $prefix) {
            if ($path === '/'.$prefix || str_starts_with($path, '/'.$prefix.'/')) {
                return $next($request);
            }
        }

        $normalized = $this->normalize($path);

        if ($normalized !== $path) {
            $query = $request->getQueryString();

            return redirect()->to($normalized.($query !== null && $query !== '' ? '?'.$query : ''), 301);
        }

        return $next($request);
    }

    /**
     * 规范化路径：合并重复斜杠 → 去尾斜杠 → 转小写。
     */
    private function normalize(string $path): string
    {
        $path = preg_replace('#/{2,}#', '/', $path) ?? $path;

        if (strlen($path) > 1 && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }

        return strtolower($path);
    }
}
