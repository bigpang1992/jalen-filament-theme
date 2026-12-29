<?php

namespace App\Http\Middleware;

use App\Support\FrontLocale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * 无前缀请求落到默认语言；非默认语言走 /{locale} 前缀。
 * 默认语言前缀 301 到无前缀地址。未启用的语言前缀跳到当前默认语言。
 */
class SetFrontLocale
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $routeLocale = $route?->parameter('locale');

        if (! is_string($routeLocale) || $routeLocale === '') {
            // 无前缀 URL 始终服务默认语言，保住 SEO / 路由约定；不覆盖已记住的语言偏好。
            $active = FrontLocale::defaultCode();
            if (FrontLocale::storedPreference($request) === null) {
                FrontLocale::persist($active, $request);
            } else {
                FrontLocale::apply($active);
            }
            $this->injectLocale($route, $active);

            return $next($request);
        }

        $requested = FrontLocale::normalize($routeLocale);
        $default = FrontLocale::defaultCode();

        if ($requested === $default) {
            return FrontLocale::redirectStrippingDefaultPrefix(
                $this->unprefixedTarget($request, (string) $routeLocale)
            );
        }

        $active = FrontLocale::resolveActive($requested);

        if ($active !== $requested) {
            $path = (string) $request->path();
            $rest = str_starts_with($path, (string) $routeLocale)
                ? substr($path, strlen((string) $routeLocale))
                : '';

            return redirect(FrontLocale::urlFor(
                $active,
                $rest === '' ? '/' : $rest,
                $request->getQueryString()
            ));
        }

        FrontLocale::persist($active, $request);

        return $next($request);
    }

    private function unprefixedTarget(Request $request, string $prefix): string
    {
        $path = (string) $request->path();
        $rest = str_starts_with($path, $prefix) ? substr($path, strlen($prefix)) : '';
        $target = ($rest === '' || $rest === '/') ? '/' : $rest;
        if (! str_starts_with($target, '/')) {
            $target = '/'.$target;
        }
        $query = $request->getQueryString();

        return $query ? $target.'?'.$query : $target;
    }

    private function injectLocale(mixed $route, string $locale): void
    {
        if (! $route instanceof Route || $route->hasParameter('locale')) {
            return;
        }

        $existing = $route->parameters();
        foreach (array_keys($existing) as $key) {
            $route->forgetParameter($key);
        }
        $route->setParameter('locale', $locale);
        foreach ($existing as $key => $value) {
            $route->setParameter($key, $value);
        }
    }
}
