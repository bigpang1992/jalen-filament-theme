<?php

namespace Jalen\FilamentTheme\Ai\Contracts;

use Jalen\FilamentTheme\Ai\Models\AiSetting;

interface AiChatDriver
{
    /**
     * @param  list<array{role: string, content: string}>  $messages
     */
    public function chat(AiSetting $settings, array $messages, ?float $temperature = 0.7): string;
}
