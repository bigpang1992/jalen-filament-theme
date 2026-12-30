<?php

namespace App\Http\Middleware;

use App\Models\UrlRedirect;
use App\Support\FrontLocale;
use App\Support\TableExists;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 命中 url_redirects 表时 301 到新规范路径（保留语言前缀与 query）。
 *
 * 放在 NormalizeUrl 之后：先统一大小写/尾斜杠，再查失效映射。
 */
class ApplyUrlRedirect
{
    /** @var list<string> */
    private const SKIP_PREFIXES = ['api', 'livewire', '_debugbar', '_ignition', 'up', 'uploads', 'storage', 'payments'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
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

        if (! TableExists::has('url_redirects')) {
            return $next($request);
        }

        [$localePrefix, $canonical] = $this->splitLocale($path);
        if ($canonical === '') {
            return $next($request);
        }

        $redirect = UrlRedirect::query()->where('from_path', $canonical)->first();
        if ($redirect === null) {
            return $next($request);
        }

        $redirect->increment('hits');

        $target = ($localePrefix !== '' ? '/'.$localePrefix : '').$redirect->to_path;
        $query = $request->getQueryString();

        return redirect()->to($target.($query !== null && $query !== '' ? '?'.$query : ''), 301);
    }

    /**
     * @return array{0: string, 1: string} [语言前缀或空串, 规范路径]
     */
    private function splitLocale(string $path): array
    {
        $trimmed = trim($path, '/');
        if ($trimmed === '') {
            return ['', ''];
        }

        $segments = explode('/', $trimmed);
        $first = strtolower($segments[0]);

        $codes = array_map('strtolower', FrontLocale::codes());
        if ($first !== '' && in_array($first, $codes, true)) {
            array_shift($segments);
            $rest = implode('/', $segments);

            return [$first, $rest === '' ? '' : '/'.$rest];
        }

        return ['', '/'.$trimmed];
    }
}
