<?php

namespace Jalen\FilamentTheme\Ai;

use Jalen\FilamentTheme\Ai\Contracts\AiChatDriver;
use Jalen\FilamentTheme\Ai\Drivers\AnthropicMessagesDriver;
use Jalen\FilamentTheme\Ai\Drivers\OpenAiCompatibleDriver;
use Jalen\FilamentTheme\Ai\Exceptions\AiProviderException;
use Jalen\FilamentTheme\Ai\Models\AiSetting;
use Jalen\FilamentTheme\Ai\Providers\AiProviderCatalog;
use Jalen\FilamentTheme\Ai\Support\AiEndpointGuard;

/**
 * 按厂商驱动分发：OpenAI 兼容 / Anthropic Messages。
 */
final class AiChatClient
{
    public function __construct(
        private readonly AiSetting $settings = new AiSetting(),
    ) {}

    public static function fromCurrent(): self
    {
        return new self(AiSetting::current());
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     */
    public function chat(array $messages, ?float $temperature = 0.7): string
    {
        if (! $this->settings->isReady()) {
            throw new AiProviderException('ai_not_ready', (string) __('jalen-filament-theme::foundation.ai.errors.not_ready'), 503);
        }

        AiEndpointGuard::assertAllowed($this->settings->normalizedBaseUrl());

        return $this->driver()->chat($this->settings, $messages, $temperature);
    }

    public function ping(): string
    {
        return $this->chat([
            ['role' => 'system', 'content' => 'Reply with exactly: ok'],
            ['role' => 'user', 'content' => 'ping'],
        ], 0);
    }

    private function driver(): AiChatDriver
    {
        $provider = (string) ($this->settings->provider ?: 'custom');
        $driver = AiProviderCatalog::driverFor($provider);

        return match ($driver) {
            AiProviderCatalog::DRIVER_ANTHROPIC => new AnthropicMessagesDriver(),
            default => new OpenAiCompatibleDriver(),
        };
    }
}
