<?php

declare(strict_types=1);

namespace App\Support\Forum\Social;

use App\Enums\Forum\ForumNoticeType;
use App\Enums\Forum\ForumPmPolicy;
use App\Models\Forum\ForumProfile;
use App\Support\Forum\ForumAccess;

final class ForumSocialPreferences
{
    /** @return list<string> */
    public static function muted(ForumProfile $profile): array
    {
        return array_values(array_intersect(ForumNoticeType::optional(), (array) $profile->muted_notifications));
    }

    /** @param  array<mixed>  $muted */
    public static function save(ForumProfile $profile, array $muted, string $policy): void
    {
        ForumSocialMembers::assertNotBanned($profile);
        $optional = ForumNoticeType::optional();
        foreach ($muted as $type) {
            if (! is_string($type) || ! in_array($type, $optional, true)) {
                ForumAccess::fail('forum_social.error_invalid_notice');
            }
        }
        $pm = ForumPmPolicy::tryFrom($policy) ?? ForumAccess::fail('forum_social.error_invalid_policy');
        $clean = array_values(array_intersect($optional, $muted));

        $profile->forceFill([
            'muted_notifications' => $clean === [] ? null : $clean,
            'pm_policy' => $pm->value,
        ])->save();
    }
}
