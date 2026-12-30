<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\MarketRegion;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * 为每个 HTTP 请求注入结构化上下文（request_id / market_region），
 * 日志与异步队列 Job 会自动透传，便于双市场线上排障。
 */
final class AttachRequestContext
{
    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $incoming = trim((string) $request->headers->get('X-Request-Id', ''));
        $requestId = $incoming !== '' && preg_match('/^[A-Za-z0-9\-_]{8,64}$/', $incoming) === 1
            ? $incoming
            : (string) Str::uuid();

        Context::add([
            'request_id' => $requestId,
            'market_region' => MarketRegion::current(),
            'locale' => app()->getLocale(),
        ]);

        $response = $next($request);
        $response->headers->set('X-Request-Id', $requestId);

        return $response;
    }
}
