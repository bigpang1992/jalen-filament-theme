<?php

namespace App\Http\Middleware;

use App\Support\AppModules;
use App\Support\Distribution\DistributionAttribution;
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
        if (! AppModules::hasStorefront()) {
            abort(404);
        }

        if ($request->query->has('ref')) {
            DistributionAttribution::capture($request);
        }

        return $next($request);
    }
}
