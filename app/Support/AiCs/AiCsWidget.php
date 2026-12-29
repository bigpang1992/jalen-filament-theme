<?php

declare(strict_types=1);

namespace App\Support\AiCs;

final class AiCsWidget
{
    /** @return array<string, mixed>|null */
    public static function payload(): ?array
    {
        if (! AiCsGate::widgetVisible()) {
            return null;
        }

        $handoff = AiCsHandoff::entry();

        return [
            'welcome' => AiCsSettings::welcome(),
            'handoff' => $handoff,
            'sessionUrl' => route('front.ai-cs.session'),
            'askUrl' => route('front.ai-cs.ask'),
            'historyUrl' => route('front.ai-cs.history'),
            'csrf' => csrf_token(),
            'max' => (int) config('ai-cs.max_question_chars', 500),
        ];
    }
}
