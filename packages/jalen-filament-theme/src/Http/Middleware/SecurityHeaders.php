<?php

namespace Jalen\FilamentTheme\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! config('security.middleware.security_headers', true) || ! config('security.headers.enabled', true)) {
            return $response;
        }

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'geolocation=(), microphone=(), camera=(), payment=()',
            'X-Permitted-Cross-Domain-Policies' => 'none',
            'Content-Security-Policy' => (string) config('security.headers.csp'),
        ];

        if (config('security.headers.hsts', false) && $request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age='.(int) config('security.headers.hsts_max_age', 31536000).'; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            if ($value !== '') {
                $response->headers->set($name, $value);
            }
        }

        $response->headers->remove('X-Powered-By');
        $response->headers->remove('Server');

        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        return $response;
    }
}
