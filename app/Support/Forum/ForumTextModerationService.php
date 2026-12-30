<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Contracts\TextModerationPort;

final class ForumTextModerationService implements TextModerationPort
{
    /** @return array{text: string, review: bool} */
    public function apply(string $text): array
    {
        return ForumFilter::apply($text);
    }
}
