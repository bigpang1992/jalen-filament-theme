<?php

declare(strict_types=1);

namespace App\Support\Forum\Play\Medals;

use App\Enums\Forum\ForumMedalCondition;
use App\Models\Forum\ForumMedal;
use App\Models\Forum\ForumProfile;

final class MedalConditions
{
    public static function for(ForumMedalCondition $condition): ?MedalCondition
    {
        return match ($condition) {
            ForumMedalCondition::Manual => null,
            ForumMedalCondition::Exp => new ProfileColumnCondition('exp'),
            ForumMedalCondition::Threads => new ProfileColumnCondition('thread_count'),
            ForumMedalCondition::Replies => new ProfileColumnCondition('reply_count'),
            ForumMedalCondition::CheckinStreak => new ProfileColumnCondition('checkin_streak'),
            ForumMedalCondition::Digests => new DigestCountCondition,
            ForumMedalCondition::Followers => new ProfileColumnCondition('follower_count'),
        };
    }

    /**
     * 每种条件只计算一次。
     *
     * @param  iterable<ForumMedal>  $medals
     * @return array<string, int>
     */
    public static function measureAll(ForumProfile $profile, iterable $medals): array
    {
        $values = [];
        foreach ($medals as $medal) {
            $type = $medal->conditionType();
            if ($type === null || isset($values[$type->value])) {
                continue;
            }
            $strategy = self::for($type);
            if ($strategy !== null) {
                $values[$type->value] = $strategy->measure($profile);
            }
        }

        return $values;
    }
}
