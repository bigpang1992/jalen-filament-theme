<?php

namespace App\Http\Middleware;

use App\Support\ShopMember;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureShopMember
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! ShopMember::check()) {
            return redirect()->guest(route('front.shop.login'));
        }

        return $next($request);
    }
}
