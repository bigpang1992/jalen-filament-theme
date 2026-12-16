<?php

namespace Jalen\FilamentTheme\Ai;

use Jalen\FilamentTheme\Ai\Models\AiSetting;

/**
 * @deprecated 请用 AiChatClient；保留别名以免旧调用断裂。
 */
final class OpenAiCompatibleClient
{
    private AiChatClient $inner;

    public function __construct(
        private readonly AiSetting $settings = new AiSetting(),
    ) {
        $this->inner = new AiChatClient($settings);
    }

    public static function fromCurrent(): self
    {
        return new self(AiSetting::current());
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     */
    public function chat(array $messages, ?float $temperature = 0.7): string
    {
        return $this->inner->chat($messages, $temperature);
    }

    public function ping(): string
    {
        return $this->inner->ping();
    }
}
