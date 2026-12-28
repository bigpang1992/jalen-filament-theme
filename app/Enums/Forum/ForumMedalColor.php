<?php

declare(strict_types=1);

namespace App\Enums\Forum;

enum ForumMedalColor: string
{
    case Gold = 'gold';
    case Silver = 'silver';
    case Bronze = 'bronze';
    case Teal = 'teal';
    case Blue = 'blue';
    case Red = 'red';
    case Purple = 'purple';

    /** @return array<string, string> */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = (string) __('forum_play.color_'.$case->value);
        }

        return $out;
    }
}
