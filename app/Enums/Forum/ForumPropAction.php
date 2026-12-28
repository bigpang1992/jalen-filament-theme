<?php

declare(strict_types=1);

namespace App\Enums\Forum;

enum ForumPropAction: string
{
    case Buy = 'buy';
    case Use = 'use';

    public function label(): string
    {
        return (string) __('forum_play.prop_action_'.$this->value);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }
}
