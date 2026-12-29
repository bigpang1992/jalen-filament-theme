<?php

declare(strict_types=1);

namespace App\Support\AiCs;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

final class AiCsRateLimit
{
    public static function tooManyAsks(Request $request): bool
    {
        $ipKey = 'ai-cs-ask-ip:'.sha1((string) $request->ip());
        $visitorKey = 'ai-cs-ask-v:'.AiCsSessions::visitorHash($request);
        $ipMax = max(1, (int) config('ai-cs.ask_per_minute_ip', 20));
        $vMax = max(1, (int) config('ai-cs.ask_per_minute_visitor', 12));

        return RateLimiter::tooManyAttempts($ipKey, $ipMax) || RateLimiter::tooManyAttempts($visitorKey, $vMax);
    }

    public static function hitAsk(Request $request): void
    {
        RateLimiter::hit('ai-cs-ask-ip:'.sha1((string) $request->ip()), 60);
        RateLimiter::hit('ai-cs-ask-v:'.AiCsSessions::visitorHash($request), 60);
    }

    public static function tooManySessions(Request $request): bool
    {
        $key = 'ai-cs-session-ip:'.sha1((string) $request->ip());

        return RateLimiter::tooManyAttempts($key, max(1, (int) config('ai-cs.session_per_minute_ip', 30)));
    }

    public static function hitSession(Request $request): void
    {
        RateLimiter::hit('ai-cs-session-ip:'.sha1((string) $request->ip()), 60);
    }
}
