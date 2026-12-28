<?php

declare(strict_types=1);

namespace App\Support\Forum\Social;

use App\Models\Forum\ForumBlock;
use App\Models\Forum\ForumFollow;
use App\Models\Forum\ForumNotification;
use App\Models\Forum\ForumProfile;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumCounters;
use App\Support\Forum\ForumNotifier;
use App\Support\Forum\Play\ForumMedals;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Once;

final class ForumFollows
{
    private const NOTICE_COOLDOWN_DAYS = 7;

    public static function follow(ForumProfile $actor, int $targetId): bool
    {
        ForumSocialMembers::assertNotBanned($actor);
        ForumSocialMembers::target($actor, $targetId);
        $actorId = (int) $actor->customer_id;

        return DB::transaction(function () use ($actorId, $targetId): bool {
            [$actor, $target] = ForumSocialMembers::lockPair($actorId, $targetId);
            ForumSocialMembers::assertNotBanned($actor);
            if ($target->isBanned()) {
                ForumAccess::fail('forum_social.error_unavailable');
            }
            if (ForumRelations::isBlockedEitherWay($actorId, $targetId)) {
                ForumAccess::fail('forum_social.error_blocked');
            }
            if (! ForumSocialMembers::insertOnce(ForumFollow::class, ['follower_id' => $actorId, 'followee_id' => $targetId])) {
                return false;
            }
            self::bump($actorId, $targetId, 1);
            self::notify($actorId, $targetId);
            DB::afterCommit(fn () => rescue(fn () => ForumMedals::evaluate($targetId)));

            return true;
        });
    }

    public static function unfollow(ForumProfile $actor, int $targetId): bool
    {
        $actorId = (int) $actor->customer_id;
        if ($actorId === $targetId) {
            ForumAccess::fail('forum_social.error_self');
        }

        return DB::transaction(function () use ($actorId, $targetId): bool {
            ForumSocialMembers::lockPair($actorId, $targetId);

            return self::remove($actorId, $targetId);
        });
    }

    public static function block(ForumProfile $actor, int $targetId): bool
    {
        ForumSocialMembers::assertNotBanned($actor);
        ForumSocialMembers::target($actor, $targetId);
        $actorId = (int) $actor->customer_id;

        $created = DB::transaction(function () use ($actorId, $targetId): bool {
            ForumSocialMembers::lockPair($actorId, $targetId);
            $created = ForumSocialMembers::insertOnce(ForumBlock::class, ['customer_id' => $actorId, 'blocked_id' => $targetId]);
            self::remove($actorId, $targetId);
            self::remove($targetId, $actorId);

            return $created;
        });
        Once::flush();

        return $created;
    }

    public static function unblock(ForumProfile $actor, int $targetId): bool
    {
        $removed = ForumBlock::query()
            ->where('customer_id', $actor->customer_id)
            ->where('blocked_id', $targetId)
            ->delete() > 0;
        Once::flush();

        return $removed;
    }

    public static function isFollowing(int $followerId, int $followeeId): bool
    {
        return ForumFollow::query()->where('follower_id', $followerId)->where('followee_id', $followeeId)->exists();
    }

    private static function remove(int $followerId, int $followeeId): bool
    {
        $removed = ForumFollow::query()->where('follower_id', $followerId)->where('followee_id', $followeeId)->delete() > 0;
        if ($removed) {
            self::bump($followerId, $followeeId, -1);
        }

        return $removed;
    }

    private static function bump(int $followerId, int $followeeId, int $delta): void
    {
        ForumCounters::bump(ForumProfile::query()->where('customer_id', $followerId), 'following_count', $delta);
        ForumCounters::bump(ForumProfile::query()->where('customer_id', $followeeId), 'follower_count', $delta);
    }

    private static function notify(int $actorId, int $targetId): void
    {
        $recent = ForumNotification::query()
            ->where('customer_id', $targetId)
            ->where('type', ForumNotifier::FOLLOW)
            ->where('actor_id', $actorId)
            ->where('created_at', '>=', now()->subDays(self::NOTICE_COOLDOWN_DAYS))
            ->exists();
        if (! $recent) {
            ForumNotifier::send($targetId, ForumNotifier::FOLLOW, $actorId, null);
        }
    }
}
