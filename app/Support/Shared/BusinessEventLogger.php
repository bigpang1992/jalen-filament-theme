<?php

declare(strict_types=1);

namespace App\Support\Shared;

use Illuminate\Support\Facades\Log;

/**
 * 核心业务漏斗结构化埋点记录器（自动继承 AttachRequestContext 注入的 request_id / market_region / locale）。
 * 严禁传入密钥、口令、正文或敏感 PII。
 */
final class BusinessEventLogger
{
    /** @param  array<string, bool|float|int|string|null>  $context */
    public static function record(string $domain, string $event, array $context = [], string $level = 'info'): void
    {
        $payload = [
            'domain' => $domain,
            'event' => $event,
            ...$context,
        ];
        $message = $domain.'.'.$event;

        match ($level) {
            'warning' => Log::warning($message, $payload),
            'error' => Log::error($message, $payload),
            default => Log::info($message, $payload),
        };
    }
}
