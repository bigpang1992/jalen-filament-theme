<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Mobile\FrontDevice;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class DetectFrontDevice
{
    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        FrontDevice::detect($request);
        $response = $next($request);

        if (FrontDevice::enabled() && $this->isHtml($response)) {
            $response->setVary((array) config('front-mobile.vary', []), false);
        }

        return $response;
    }

    private function isHtml(Response $response): bool
    {
        return str_starts_with(strtolower((string) $response->headers->get('Content-Type', '')), 'text/html');
    }
}
