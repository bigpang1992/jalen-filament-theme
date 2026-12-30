<?php

declare(strict_types=1);

namespace Jalen\FilamentTheme\Ai\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Jalen\FilamentTheme\Ai\Exceptions\AiProviderException;
use Throwable;

/**
 * 外部 HTTP 调用守门器：连接超时、总超时上限、轻量熔断与结构化耗时日志。
 */
final class ExternalHttpClient
{
    private const CONNECT_TIMEOUT_SECONDS = 3;

    private const BREAKER_THRESHOLD = 5;

    private const BREAKER_COOLDOWN_SECONDS = 60;

    /**
     * @param  array<string, string>  $headers
     * @param  array<string, mixed>  $payload
     */
    public static function postJson(
        string $service,
        string $url,
        array $payload,
        array $headers = [],
        ?string $bearerToken = null,
        int $timeoutSeconds = 15,
        int $maxTimeoutSeconds = 30,
        int $retries = 0,
    ): Response {
        $timeout = max(3, min($maxTimeoutSeconds, $timeoutSeconds));
        $circuitKey = self::openKey($service);
        if (Cache::get($circuitKey) === '1') {
            Log::warning('external.http.circuit_open', [
                'service' => $service,
                'duration_ms' => 0,
            ]);
            throw new AiProviderException('external_circuit_open', 'external_circuit_open:'.$service, 503);
        }

        $started = hrtime(true);
        try {
            $request = Http::acceptJson()
                ->withoutRedirecting()
                ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
                ->timeout($timeout)
                ->withHeaders($headers);

            if ($bearerToken !== null && $bearerToken !== '') {
                $request = $request->withToken($bearerToken);
            }
            if ($retries > 0) {
                $request = $request->retry($retries, 200, throw: false);
            }

            $response = $request->post($url, $payload);
            $durationMs = (int) round((hrtime(true) - $started) / 1_000_000);

            if ($response->serverError()) {
                self::recordFailure($service, $response->status(), $durationMs, null);
            } else {
                self::recordSuccess($service, $response->status(), $durationMs);
            }

            return $response;
        } catch (ConnectionException $e) {
            $durationMs = (int) round((hrtime(true) - $started) / 1_000_000);
            self::recordFailure($service, null, $durationMs, $e::class);
            throw $e;
        } catch (Throwable $e) {
            // 非网络/5xx 异常（如 StrayRequestException、配置错误）不应误触发上游熔断器。
            $durationMs = (int) round((hrtime(true) - $started) / 1_000_000);
            Log::warning('external.http.error', [
                'service' => $service,
                'duration_ms' => $durationMs,
                'error_class' => $e::class,
            ]);
            throw $e;
        }
    }

    public static function resetBreaker(string $service): void
    {
        Cache::forget(self::failKey($service));
        Cache::forget(self::openKey($service));
    }

    private static function recordSuccess(string $service, int $status, int $durationMs): void
    {
        Cache::forget(self::failKey($service));
        Log::info('external.http', [
            'service' => $service,
            'status' => $status,
            'duration_ms' => $durationMs,
        ]);
    }

    private static function recordFailure(string $service, ?int $status, int $durationMs, ?string $errorClass): void
    {
        $failKey = self::failKey($service);
        $count = (int) Cache::get($failKey, 0) + 1;
        Cache::put($failKey, $count, self::BREAKER_COOLDOWN_SECONDS);
        if ($count >= self::BREAKER_THRESHOLD) {
            Cache::put(self::openKey($service), '1', self::BREAKER_COOLDOWN_SECONDS);
        }

        Log::warning('external.http.failed', [
            'service' => $service,
            'status' => $status,
            'duration_ms' => $durationMs,
            'error_class' => $errorClass,
            'consecutive_failures' => $count,
        ]);
    }

    private static function failKey(string $service): string
    {
        return 'ext_http:fail:'.$service;
    }

    private static function openKey(string $service): string
    {
        return 'ext_http:open:'.$service;
    }
}
