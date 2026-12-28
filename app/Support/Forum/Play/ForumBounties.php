<?php

declare(strict_types=1);

namespace App\Support\Forum\Play;

use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumNotifier;
use App\Support\Forum\ForumRewards;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\Social\ForumRelations;
use Illuminate\Support\Facades\DB;

/** 悬赏积分在发帖时从作者扣除托管，结算时以 bounty_closed_at 为唯一闸门。 */
final class ForumBounties
{
    public static function isEnabled(): bool
    {
        return ForumSettings::bool('bounty_enabled') && ForumSettings::int('bounty_max') > 0;
    }

    public static function hold(ForumProfile $profile, ForumThread $thread, int $amount): void
    {
        if ($amount === 0) {
            return;
        }
        if (! self::isEnabled()) {
            ForumAccess::fail('forum_play.error_bounty_off');
        }
        $max = ForumSettings::int('bounty_max');
        if ($amount < 0 || $amount > $max) {
            ForumAccess::fail('forum_play.error_bounty_max', ['n' => $max]);
        }
        if ((int) $thread->bounty > 0 || ! $thread->isOwnedBy((int) $profile->customer_id)) {
            return;
        }

        ForumRewards::changeCredit((int) $thread->customer_id, -$amount, ForumRewards::BOUNTY, 'bounty:'.$thread->id.':hold');
        $thread->forceFill(['bounty' => $amount])->save();
    }

    public static function accept(ForumProfile $profile, ForumPost $answer): void
    {
        self::assertActive($profile);
        DB::transaction(function () use ($profile, $answer): void {
            $thread = self::lockOwned($profile, (int) $answer->thread_id);
            $post = ForumPost::query()->lockForUpdate()->findOrFail($answer->id);
            if (! $thread->isPublished() || ! $post->isPublished() || $post->is_first) {
                ForumAccess::fail('forum_play.error_bounty_answer');
            }
            $ownerId = (int) $thread->customer_id;
            $answerId = (int) $post->customer_id;
            if ($ownerId === $answerId) {
                ForumAccess::fail('forum_play.error_bounty_answer');
            }
            if (ForumRelations::isBlockedEitherWay($ownerId, $answerId)) {
                ForumAccess::deny('blocked');
            }
            if (! self::close($thread, (int) $post->id)) {
                ForumAccess::fail('forum_play.error_bounty_closed');
            }

            ForumRewards::changeCredit($answerId, (int) $thread->bounty, ForumRewards::BOUNTY, 'bounty:'.$thread->id.':award');
            ForumNotifier::send($answerId, ForumNotifier::BOUNTY, $ownerId, (int) $thread->id, (int) $post->id);
        });
    }

    public static function cancel(ForumProfile $profile, ForumThread $thread): void
    {
        if ($profile->isBanned()) {
            ForumAccess::deny('banned');
        }
        DB::transaction(function () use ($profile, $thread): void {
            $locked = self::lockOwned($profile, (int) $thread->id);
            if (! self::refund($locked)) {
                ForumAccess::fail('forum_play.error_bounty_closed');
            }
        });
    }

    /** 调用方须已在事务内锁住主题。 */
    public static function refund(ForumThread $thread): bool
    {
        if (! self::close($thread, null)) {
            return false;
        }
        ForumRewards::changeCredit((int) $thread->customer_id, (int) $thread->bounty, ForumRewards::BOUNTY, 'bounty:'.$thread->id.':refund');

        return true;
    }

    private static function close(ForumThread $thread, ?int $postId): bool
    {
        if (! $thread->hasOpenBounty()) {
            return false;
        }
        $values = ['bounty_closed_at' => now(), 'bounty_post_id' => $postId];
        $closed = ForumThread::query()->whereKey($thread->id)->whereNull('bounty_closed_at')->update($values);
        if ($closed !== 1) {
            return false;
        }
        $thread->forceFill($values)->syncOriginalAttributes(array_keys($values));

        return true;
    }

    private static function lockOwned(ForumProfile $profile, int $threadId): ForumThread
    {
        $thread = ForumThread::query()->lockForUpdate()->findOrFail($threadId);
        if (! $thread->isOwnedBy((int) $profile->customer_id) || $thread->status === ForumThread::DELETED) {
            ForumAccess::deny('no_permission');
        }
        if (! $thread->hasOpenBounty()) {
            ForumAccess::fail('forum_play.error_bounty_closed');
        }

        return $thread;
    }

    private static function assertActive(ForumProfile $profile): void
    {
        if ($profile->isBanned()) {
            ForumAccess::deny('banned');
        }
        if ($profile->isMuted()) {
            ForumAccess::deny('muted');
        }
    }
}
