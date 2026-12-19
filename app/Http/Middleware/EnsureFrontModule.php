<?php

namespace App\Http\Middleware;

use App\Support\AppModules;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFrontModule
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $module): Response
    {
        if (! AppModules::enabled($module)) {
            abort(404);
        }

        return $next($request);
    }
}
