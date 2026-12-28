<?php

declare(strict_types=1);

namespace App\Support\Forum\Play\Props;

use App\Enums\Forum\ForumPropTarget;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\Play\ForumMedals;
use Illuminate\Support\Facades\DB;

/** 每张补签卡补上最近一次签到之后漏掉的一天，只延续连续天数，不补发签到奖励。 */
final class CheckinEffect implements PropEffect
{
    public function target(): ForumPropTarget
    {
        return ForumPropTarget::Self;
    }

    public function isTimed(): bool
    {
        return false;
    }

    public function apply(PropUsage $usage): string
    {
        if (! ForumSettings::bool('checkin_enabled')) {
            ForumAccess::fail('forum_play.error_checkin_off');
        }
        $profile = $usage->profile;
        $last = $profile->last_checkin_on;
        if ($last === null || $last->copy()->startOfDay()->gte(today()->subDay())) {
            ForumAccess::fail('forum_play.error_no_missed_checkin');
        }

        $day = $last->copy()->addDay();
        $profile->forceFill([
            'last_checkin_on' => $day,
            'checkin_streak' => (int) $profile->checkin_streak + 1,
        ])->save();

        $customerId = (int) $profile->customer_id;
        DB::afterCommit(fn () => rescue(fn () => ForumMedals::evaluate($customerId)));

        return $day->toDateString();
    }
}
