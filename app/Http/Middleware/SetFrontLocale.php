<?php

namespace App\Http\Middleware;

use App\Support\FrontLocale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 从路由 {locale} 应用前台语言，并写入 session/cookie。
 * 未启用的语言前缀统一跳到默认语言，避免靠 /en 这类地址切走。
 */
class SetFrontLocale
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $requested = FrontLocale::normalize($request->route('locale'));
        $active = FrontLocale::resolveActive($requested);

        if ($active !== $requested) {
            $path = (string) $request->path();
            $prefix = (string) $request->route('locale');
            $rest = str_starts_with($path, $prefix) ? substr($path, strlen($prefix)) : '';
            $target = '/'.$active.$rest;
            $query = $request->getQueryString();

            return redirect($query ? $target.'?'.$query : $target);
        }

        FrontLocale::persist($active, $request);

        return $next($request);
    }
}
