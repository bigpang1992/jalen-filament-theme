<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Models\Forum\ForumFavorite;
use App\Models\Forum\ForumLike;
use App\Models\Forum\ForumNotification;
use App\Models\Forum\ForumPollOption;
use App\Models\Forum\ForumPollVote;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumReport;
use App\Models\Forum\ForumThread;
use App\Support\Forum\Social\ForumRelations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class ForumEngagement
{
    public static function toggleLike(ForumProfile $profile, ForumPost $post): bool
    {
        $thread = $post->thread;
        self::assertInteractive($profile, $thread, $post);
        if ($post->isOwnedBy((int) $profile->customer_id)) {
            ForumAccess::deny('self_like');
        }
        if (ForumRelations::isBlockedEitherWay((int) $profile->customer_id, (int) $post->customer_id)) {
            ForumAccess::deny('blocked');
        }

        return DB::transaction(function () use ($profile, $post, $thread): bool {
            ForumThread::query()->whereKey($thread->id)->lockForUpdate()->value('id');
            $key = ['post_id' => $post->id, 'customer_id' => $profile->customer_id];
            $removed = ForumLike::query()->where($key)->delete() > 0;
            if (! $removed && ! self::insertOnce(ForumLike::class, $key)) {
                return true;
            }
            $delta = $removed ? -1 : 1;
            ForumCounters::bump(ForumPost::query()->whereKey($post->id), 'like_count', $delta);
            if ($post->is_first) {
                ForumCounters::bump(ForumThread::query()->whereKey($thread->id), 'like_count', $delta);
            }
            $notified = ! $removed && ForumNotification::query()
                ->where('customer_id', $post->customer_id)
                ->where('type', ForumNotifier::LIKE)
                ->where('actor_id', $profile->customer_id)
                ->where('post_id', $post->id)
                ->exists();
            if (! $removed && ! $notified) {
                ForumNotifier::send((int) $post->customer_id, ForumNotifier::LIKE, (int) $profile->customer_id, (int) $thread->id, (int) $post->id);
            }

            return ! $removed;
        });
    }

    public static function toggleFavorite(ForumProfile $profile, ForumThread $thread): bool
    {
        self::assertInteractive($profile, $thread, null, false);

        return DB::transaction(function () use ($profile, $thread): bool {
            $key = ['thread_id' => $thread->id, 'customer_id' => $profile->customer_id];
            $removed = ForumFavorite::query()->where($key)->delete() > 0;
            if (! $removed && ! self::insertOnce(ForumFavorite::class, $key)) {
                return true;
            }
            ForumCounters::bump(ForumThread::query()->whereKey($thread->id), 'favorite_count', $removed ? -1 : 1);

            return ! $removed;
        });
    }

    public static function report(ForumProfile $profile, ForumPost $post, string $reason): void
    {
        self::assertInteractive($profile, $post->thread, $post);
        if ($post->isOwnedBy((int) $profile->customer_id)) {
            ForumAccess::deny('no_permission');
        }
        $created = self::insertOnce(ForumReport::class, [
            'post_id' => $post->id,
            'customer_id' => $profile->customer_id,
            'reason' => mb_substr($reason, 0, 255),
            'status' => ForumReport::PENDING,
        ]);
        if (! $created) {
            ForumAccess::deny('reported');
        }
    }

    public static function vote(ForumProfile $profile, ForumThread $thread, int $optionId): void
    {
        self::assertInteractive($profile, $thread);
        if (! ForumSettings::bool('poll_enabled') || $thread->is_closed) {
            ForumAccess::deny('closed');
        }
        $option = ForumPollOption::query()->where('thread_id', $thread->id)->find($optionId) ?? ForumAccess::deny('not_found');

        DB::transaction(function () use ($profile, $thread, $option): void {
            $created = self::insertOnce(ForumPollVote::class, [
                'thread_id' => $thread->id,
                'option_id' => $option->id,
                'customer_id' => $profile->customer_id,
            ]);
            if (! $created) {
                ForumAccess::deny('voted');
            }
            ForumPollOption::query()->whereKey($option->id)->increment('votes');
        });
    }

    public static function checkin(ForumProfile $profile): ForumProfile
    {
        if (! ForumSettings::bool('checkin_enabled')) {
            ForumAccess::deny('no_permission');
        }
        if ($profile->isBanned()) {
            ForumAccess::deny('banned');
        }

        return DB::transaction(function () use ($profile): ForumProfile {
            $locked = ForumProfile::query()->lockForUpdate()->findOrFail($profile->id);
            if ($locked->hasCheckedInToday()) {
                ForumAccess::deny('checked_in');
            }
            $streak = $locked->last_checkin_on?->isYesterday() ? (int) $locked->checkin_streak + 1 : 1;
            $locked->forceFill(['last_checkin_on' => today(), 'checkin_streak' => $streak])->save();
            ForumRewards::award((int) $locked->customer_id, ForumRewards::CHECKIN, $locked->customer_id.':'.today()->toDateString());

            return $locked->refresh();
        });
    }

    private static function assertInteractive(ForumProfile $profile, ForumThread $thread, ?ForumPost $post = null, bool $needBody = true): void
    {
        if ($profile->isBanned()) {
            ForumAccess::deny('banned');
        }
        if (! $thread->isPublished() || ! ForumAccess::canOpenThread($profile, $thread) || ($post && ! $post->isPublished())) {
            ForumAccess::deny('not_found');
        }
        if ($needBody && ! ForumAccess::canReadBody($profile, $thread)) {
            ForumAccess::deny('locked');
        }
    }

    /**
     * @param  class-string<Model>  $model
     * @param  array<string, mixed>  $attributes
     */
    private static function insertOnce(string $model, array $attributes): bool
    {
        try {
            DB::transaction(fn () => $model::query()->create($attributes));

            return true;
        } catch (UniqueConstraintViolationException) {
            return false;
        }
    }
}
