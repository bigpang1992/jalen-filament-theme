<?php

declare(strict_types=1);

namespace App\Support\Shared;

use App\Contracts\TextModerationPort;

final class NullTextModerationService implements TextModerationPort
{
    /** @return array{text: string, review: bool} */
    public function apply(string $text): array
    {
        return ['text' => $text, 'review' => false];
    }
}
