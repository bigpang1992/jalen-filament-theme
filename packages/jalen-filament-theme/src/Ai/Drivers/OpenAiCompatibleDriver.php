<?php

namespace Jalen\FilamentTheme\Ai\Drivers;

use Illuminate\Http\Client\ConnectionException;
use Jalen\FilamentTheme\Ai\Contracts\AiChatDriver;
use Jalen\FilamentTheme\Ai\Exceptions\AiProviderException;
use Jalen\FilamentTheme\Ai\Models\AiSetting;
use Jalen\FilamentTheme\Ai\Support\ExternalHttpClient;

final class OpenAiCompatibleDriver implements AiChatDriver
{
    public function chat(AiSetting $settings, array $messages, ?float $temperature = 0.7): string
    {
        $url = $settings->normalizedBaseUrl().'/chat/completions';
        $timeout = max(5, (int) $settings->timeout);

        try {
            $response = ExternalHttpClient::postJson(
                service: 'ai.chat.openai',
                url: $url,
                payload: [
                    'model' => $settings->model,
                    'messages' => $messages,
                    'temperature' => $temperature,
                ],
                bearerToken: (string) $settings->apiKeyPlain(),
                timeoutSeconds: $timeout,
                maxTimeoutSeconds: 30,
            );
        } catch (ConnectionException $e) {
            throw new AiProviderException('ai_connection_failed', (string) __('jalen-filament-theme::foundation.ai.errors.connection', [
                'message' => $e->getMessage(),
            ]), 504, $e);
        }

        if (! $response->successful()) {
            throw new AiProviderException('ai_http_error', (string) __('jalen-filament-theme::foundation.ai.errors.http', [
                'status' => $response->status(),
                'body' => mb_substr($response->body(), 0, 240),
            ]), 502);
        }

        $content = data_get($response->json(), 'choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            throw new AiProviderException('ai_empty_response', (string) __('jalen-filament-theme::foundation.ai.errors.empty'), 502);
        }

        return trim($content);
    }
}
