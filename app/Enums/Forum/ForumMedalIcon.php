<?php

declare(strict_types=1);

namespace App\Enums\Forum;

enum ForumMedalIcon: string
{
    case Star = 'star';
    case Diamond = 'diamond';
    case Crown = 'crown';
    case Heart = 'heart';
    case Flower = 'flower';
    case Shield = 'shield';
    case Sun = 'sun';
    case Moon = 'moon';

    public function glyph(): string
    {
        return match ($this) {
            self::Star => '★',
            self::Diamond => '◆',
            self::Crown => '♛',
            self::Heart => '♥',
            self::Flower => '✿',
            self::Shield => '⛨',
            self::Sun => '☀',
            self::Moon => '☾',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->glyph().' '.__('forum_play.icon_'.$case->value);
        }

        return $out;
    }
}
