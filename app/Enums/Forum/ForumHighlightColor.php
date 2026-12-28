<?php

declare(strict_types=1);

namespace App\Enums\Forum;

/** 每个值对应 front-forum-play.css 中的 .jf-forum-hl--{value}。 */
enum ForumHighlightColor: string
{
    case Red = 'red';
    case Orange = 'orange';
    case Green = 'green';
    case Blue = 'blue';
    case Purple = 'purple';

    public function label(): string
    {
        return (string) __('forum_play.color_'.$this->value);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $case): string => $case->value, self::cases());
    }
}
