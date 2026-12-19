<?php

namespace App\Http\Middleware;

use App\Support\AppModules;
use App\Support\SiteKind;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureShopFront
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! SiteKind::is(SiteKind::SHOP) || ! AppModules::enabled('shop')) {
            abort(404);
        }

        return $next($request);
    }
}
