<?php

namespace App\Http\Middleware;

use App\Support\FrontLocale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 从路由 {locale} 应用前台语言，并写入 session/cookie。
 */
class SetFrontLocale
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = FrontLocale::normalize($request->route('locale'));
        FrontLocale::persist($locale, $request);

        return $next($request);
    }
}
