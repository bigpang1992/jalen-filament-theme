<?php

declare(strict_types=1);

namespace App\Enums\Forum;

/** 新增自动条件时在此登记，并在 MedalConditions 注册对应策略。 */
enum ForumMedalCondition: string
{
    case Manual = 'manual';
    case Exp = 'exp';
    case Threads = 'threads';
    case Replies = 'replies';
    case CheckinStreak = 'checkin_streak';
    case Digests = 'digests';
    case Followers = 'followers';

    public function isAutomatic(): bool
    {
        return $this !== self::Manual;
    }

    public function label(): string
    {
        return (string) __('forum_play.condition_'.$this->value);
    }

    /** @return list<string> */
    public static function automatic(): array
    {
        return array_values(array_map(
            fn (self $case): string => $case->value,
            array_filter(self::cases(), fn (self $case): bool => $case->isAutomatic()),
        ));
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
