<?php

declare(strict_types=1);

namespace App\Support\AiCs;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
use Jalen\FilamentTheme\Ai\Models\AiSetting;
use Jalen\FilamentTheme\Ai\Providers\AiProviderCatalog;
use Jalen\FilamentTheme\Ai\Support\AiEndpointGuard;
use Jalen\FilamentTheme\Ai\Support\ExternalHttpClient;

final class AiCsEmbedder
{
    public static function supported(?AiSetting $settings = null): bool
    {
        $settings ??= AiSetting::current();
        if (! $settings->isReady()) {
            return false;
        }

        $provider = (string) ($settings->getAttribute('provider') ?: 'custom');
        $model = (string) $settings->getAttribute('model');
        if (str_contains(strtolower($model), 'embed')) {
            return AiProviderCatalog::driverFor($provider) === AiProviderCatalog::DRIVER_OPENAI;
        }

        return in_array($provider, ['openai', 'qwen', 'zhipu'], true);
    }

    /**
     * @param  list<string>  $texts
     * @return list<list<float>>|null
     */
    public static function embed(array $texts, ?AiSetting $settings = null): ?array
    {
        $settings ??= AiSetting::current();
        if ($texts === [] || ! self::supported($settings)) {
            return null;
        }

        try {
            AiEndpointGuard::assertAllowed($settings->normalizedBaseUrl());
            $response = ExternalHttpClient::postJson(
                service: 'ai.embeddings',
                url: $settings->normalizedBaseUrl().'/embeddings',
                payload: [
                    'model' => self::modelName($settings),
                    'input' => $texts,
                ],
                bearerToken: (string) $settings->apiKeyPlain(),
                timeoutSeconds: max(5, (int) $settings->getAttribute('timeout')),
                maxTimeoutSeconds: 10,
                retries: 1,
            );
        } catch (ConnectionException $e) {
            Log::warning('ai-cs embeddings connection failed', ['message' => $e->getMessage()]);

            return null;
        } catch (\Throwable $e) {
            Log::warning('ai-cs embeddings failed', ['message' => $e->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            Log::info('ai-cs embeddings http '.$response->status());

            return null;
        }

        $rows = $response->json('data');
        if (! is_array($rows) || $rows === []) {
            return null;
        }

        usort($rows, static fn (mixed $a, mixed $b): int => ((int) ($a['index'] ?? 0)) <=> ((int) ($b['index'] ?? 0)));
        $vectors = [];
        foreach ($rows as $row) {
            $embedding = is_array($row) ? ($row['embedding'] ?? null) : null;
            if (! is_array($embedding) || $embedding === []) {
                return null;
            }
            $vectors[] = array_map(static fn (mixed $n): float => (float) $n, $embedding);
        }

        return count($vectors) === count($texts) ? $vectors : null;
    }

    /** @param  list<float>  $a @param  list<float>  $b */
    public static function cosine(array $a, array $b): float
    {
        $n = min(count($a), count($b));
        if ($n === 0) {
            return 0.0;
        }
        $dot = 0.0;
        $na = 0.0;
        $nb = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $dot += $a[$i] * $b[$i];
            $na += $a[$i] * $a[$i];
            $nb += $b[$i] * $b[$i];
        }
        if ($na <= 0.0 || $nb <= 0.0) {
            return 0.0;
        }

        return $dot / (sqrt($na) * sqrt($nb));
    }

    public static function modelName(?AiSetting $settings = null): string
    {
        $settings ??= AiSetting::current();
        $model = (string) $settings->getAttribute('model');
        if (str_contains($model, 'embed')) {
            return $model;
        }

        return match ((string) $settings->getAttribute('provider')) {
            'openai' => 'text-embedding-3-small',
            'qwen' => 'text-embedding-v3',
            'zhipu' => 'embedding-3',
            default => $model,
        };
    }
}
