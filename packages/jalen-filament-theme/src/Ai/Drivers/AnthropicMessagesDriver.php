<?php

namespace Jalen\FilamentTheme\Ai\Drivers;

use Illuminate\Http\Client\ConnectionException;
use Jalen\FilamentTheme\Ai\Contracts\AiChatDriver;
use Jalen\FilamentTheme\Ai\Exceptions\AiProviderException;
use Jalen\FilamentTheme\Ai\Models\AiSetting;
use Jalen\FilamentTheme\Ai\Support\ExternalHttpClient;

/**
 * Anthropic 原生 Messages API（与 OpenAI /chat/completions 不同）。
 */
final class AnthropicMessagesDriver implements AiChatDriver
{
    public function chat(AiSetting $settings, array $messages, ?float $temperature = 0.7): string
    {
        $system = '';
        $converted = [];

        foreach ($messages as $message) {
            $role = (string) ($message['role'] ?? 'user');
            $content = (string) ($message['content'] ?? '');

            if ($role === 'system') {
                $system = trim($system === '' ? $content : $system."\n\n".$content);

                continue;
            }

            $converted[] = [
                'role' => $role === 'assistant' ? 'assistant' : 'user',
                'content' => $content,
            ];
        }

        if ($converted === []) {
            $converted[] = ['role' => 'user', 'content' => 'ping'];
        }

        $base = $settings->normalizedBaseUrl();
        $url = str_ends_with($base, '/v1')
            ? $base.'/messages'
            : $base.'/v1/messages';

        $timeout = max(5, (int) $settings->timeout);
        $payload = [
            'model' => $settings->model,
            'max_tokens' => 2048,
            'messages' => $converted,
            'temperature' => $temperature,
        ];

        if ($system !== '') {
            $payload['system'] = $system;
        }

        try {
            $response = ExternalHttpClient::postJson(
                service: 'ai.chat.anthropic',
                url: $url,
                payload: $payload,
                headers: [
                    'x-api-key' => (string) $settings->apiKeyPlain(),
                    'anthropic-version' => '2023-06-01',
                ],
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

        $blocks = data_get($response->json(), 'content', []);
        $text = '';

        if (is_array($blocks)) {
            foreach ($blocks as $block) {
                if (($block['type'] ?? '') === 'text') {
                    $text .= (string) ($block['text'] ?? '');
                }
            }
        }

        $text = trim($text);

        if ($text === '') {
            throw new AiProviderException('ai_empty_response', (string) __('jalen-filament-theme::foundation.ai.errors.empty'), 502);
        }

        return $text;
    }
}
