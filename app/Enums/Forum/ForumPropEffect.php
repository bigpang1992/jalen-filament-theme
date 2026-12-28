<?php

declare(strict_types=1);

namespace App\Enums\Forum;

/** 新增道具效果时在此登记，并在 PropEffects 注册对应策略。 */
enum ForumPropEffect: string
{
    case Sticky = 'sticky';
    case Highlight = 'highlight';
    case Bump = 'bump';
    case Rename = 'rename';
    case Checkin = 'checkin';

    public function label(): string
    {
        return (string) __('forum_play.effect_'.$this->value);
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
