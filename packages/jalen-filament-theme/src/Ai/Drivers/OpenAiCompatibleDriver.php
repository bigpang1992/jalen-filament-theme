<?php

namespace Jalen\FilamentTheme\Ai\Drivers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Jalen\FilamentTheme\Ai\Contracts\AiChatDriver;
use Jalen\FilamentTheme\Ai\Models\AiSetting;
use RuntimeException;

final class OpenAiCompatibleDriver implements AiChatDriver
{
    public function chat(AiSetting $settings, array $messages, ?float $temperature = 0.7): string
    {
        $url = $settings->normalizedBaseUrl().'/chat/completions';
        $timeout = max(5, (int) $settings->timeout);

        try {
            $response = Http::withToken((string) $settings->apiKeyPlain())
                ->acceptJson()
                ->withoutRedirecting()
                ->timeout($timeout)
                ->post($url, [
                    'model' => $settings->model,
                    'messages' => $messages,
                    'temperature' => $temperature,
                ]);
        } catch (ConnectionException $e) {
            throw new RuntimeException(__('jalen-filament-theme::foundation.ai.errors.connection', [
                'message' => $e->getMessage(),
            ]), 0, $e);
        }

        if (! $response->successful()) {
            throw new RuntimeException(__('jalen-filament-theme::foundation.ai.errors.http', [
                'status' => $response->status(),
                'body' => mb_substr($response->body(), 0, 240),
            ]));
        }

        $content = data_get($response->json(), 'choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException(__('jalen-filament-theme::foundation.ai.errors.empty'));
        }

        return trim($content);
    }
}
