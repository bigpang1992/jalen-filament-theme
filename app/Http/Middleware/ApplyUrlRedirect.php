<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\UrlRedirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 命中 url_redirects 缓存映射时 301 到新规范路径（保留标准语言前缀与 query）。
 */
class ApplyUrlRedirect
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $path = $request->getPathInfo();
        if (NormalizeUrl::shouldSkip($path)) {
            return $next($request);
        }

        [$localePrefix, $canonical] = NormalizeUrl::splitCanonicalLocale($path);
        if ($canonical === '') {
            return $next($request);
        }

        $map = UrlRedirect::cachedMap();
        $lookup = strtolower($canonical);
        $entry = $map[$lookup] ?? null;
        if ($entry === null) {
            return $next($request);
        }

        $toPath = $entry['to_path'];
        if (! UrlRedirect::isSafeRelativePath($toPath) || $toPath === $lookup) {
            return $next($request);
        }

        UrlRedirect::query()->whereKey($entry['id'])->increment('hits');

        $target = ($localePrefix !== '' ? '/'.$localePrefix : '').$toPath;
        $query = $request->getQueryString();

        return redirect()->to($target.($query !== null && $query !== '' ? '?'.$query : ''), 301);
    }
}
