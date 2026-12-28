<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Models\Forum\ForumSensitiveWord;
use Illuminate\Database\Eloquent\Collection;

final class ForumFilter
{
    /** @return array{text: string, review: bool} */
    public static function apply(string $text): array
    {
        $review = false;
        foreach (self::words() as $word) {
            $needle = (string) $word->word;
            if ($needle === '' || mb_stripos($text, $needle) === false) {
                continue;
            }
            if ($word->action === ForumSensitiveWord::BLOCK) {
                ForumAccess::deny('sensitive');
            }
            if ($word->action === ForumSensitiveWord::REVIEW) {
                $review = true;

                continue;
            }
            $replacement = filled($word->replacement) ? (string) $word->replacement : str_repeat('*', mb_strlen($needle));
            $text = str_ireplace($needle, $replacement, $text);
        }

        return ['text' => $text, 'review' => $review];
    }

    public static function isClean(string $text): bool
    {
        foreach (self::words() as $word) {
            $needle = (string) $word->word;
            if ($needle !== '' && mb_stripos($text, $needle) !== false) {
                return false;
            }
        }

        return true;
    }

    /** @return Collection<int, ForumSensitiveWord> */
    private static function words(): Collection
    {
        return once(fn (): Collection => ForumSensitiveWord::query()->where('is_active', true)->get());
    }
}
