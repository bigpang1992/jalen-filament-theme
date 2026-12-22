<?php

namespace App\Http\Middleware;

use App\Support\SiteKind;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * /docs、/ai、/templates 只属于演示底座。成品站直接 404，与导航、sitemap 一致。
 */
class EnsureStarterGuide
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (SiteKind::isDeliverable()) {
            abort(404);
        }

        return $next($request);
    }
}
