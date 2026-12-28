<?php

declare(strict_types=1);

namespace App\Enums\Forum;

enum ForumSearchRange: string
{
    case Any = 'any';
    case Day = 'day';
    case Week = 'week';
    case Month = 'month';
    case Year = 'year';

    public function days(): ?int
    {
        return match ($this) {
            self::Any => null,
            self::Day => 1,
            self::Week => 7,
            self::Month => 30,
            self::Year => 365,
        };
    }

    public function label(): string
    {
        return (string) __('forum_play.range_'.$this->value);
    }
}
