<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Models\Forum\ForumModerationLog;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\Content\ForumContentHooks;
use App\Support\Forum\Play\ForumPlayHooks;
use Illuminate\Support\Facades\DB;

final class ForumModeration
{
    public const STICKY = 'sticky';

    public const UNSTICKY = 'unsticky';

    public const DIGEST = 'digest';

    public const UNDIGEST = 'undigest';

    public const CLOSE = 'close';

    public const OPEN = 'open';

    public const MOVE = 'move';

    public const DELETE = 'delete';

    public const APPROVE = 'approve';

    public const REJECT = 'reject';

    public const THREAD_ACTIONS = [self::STICKY, self::UNSTICKY, self::DIGEST, self::UNDIGEST, self::CLOSE, self::OPEN, self::MOVE, self::DELETE, self::APPROVE, self::REJECT];

    public const POST_ACTIONS = [self::DELETE, self::APPROVE, self::REJECT];

    public static function moderateThread(ForumProfile $moderator, ForumThread $thread, string $action, ?string $reason = null, ?int $targetBoardId = null): void
    {
        $board = ForumBoards::find((int) $thread->board_id);
        if (! $board || $moderator->isMuted() || ! ForumAccess::isModerator($moderator, $board) || ! in_array($action, self::THREAD_ACTIONS, true)) {
            ForumAccess::deny('no_permission');
        }
        if ($action === self::MOVE) {
            $target = $targetBoardId ? ForumBoards::find($targetBoardId) : null;
            if (! $target || $target->isCategory() || ! ForumAccess::isModerator($moderator, $target)) {
                ForumAccess::deny('no_permission');
            }
        }

        self::applyToThread($thread, $action, new ForumActor(customerId: (int) $moderator->customer_id), $reason, $targetBoardId);
    }

    public static function moderatePost(ForumProfile $moderator, ForumPost $post, string $action, ?string $reason = null): void
    {
        $board = ForumBoards::find((int) $post->thread->board_id);
        if (! $board || $moderator->isMuted() || ! ForumAccess::isModerator($moderator, $board) || ! in_array($action, self::POST_ACTIONS, true)) {
            ForumAccess::deny('no_permission');
        }

        self::applyToPost($post, $action, new ForumActor(customerId: (int) $moderator->customer_id), $reason);
    }

    public static function applyToThread(ForumThread $thread, string $action, ForumActor $actor, ?string $reason = null, ?int $targetBoardId = null): void
    {
        if (in_array($action, self::POST_ACTIONS, true)) {
            $first = ForumPost::query()->where('thread_id', $thread->id)->where('is_first', true)->first();
            if ($first) {
                self::applyToPost($first, $action, $actor, $reason);
            }

            return;
        }

        DB::transaction(function () use ($thread, $action, $actor, $reason, $targetBoardId): void {
            $locked = ForumThread::query()->lockForUpdate()->findOrFail($thread->id);
            if ($locked->status === ForumThread::DELETED) {
                ForumAccess::deny('not_found');
            }
            $boardId = (int) $locked->board_id;

            match ($action) {
                self::STICKY => $locked->forceFill(['is_sticky' => true])->save(),
                self::UNSTICKY => $locked->forceFill(['is_sticky' => false, 'sticky_until' => null])->save(),
                self::CLOSE => $locked->forceFill(['is_closed' => true])->save(),
                self::OPEN => $locked->forceFill(['is_closed' => false])->save(),
                self::DIGEST => self::digest($locked, true, $actor),
                self::UNDIGEST => self::digest($locked, false, $actor),
                self::MOVE => self::move($locked, (int) $targetBoardId),
                default => ForumAccess::deny('no_permission'),
            };

            if ($action !== self::DIGEST) {
                ForumNotifier::send((int) $locked->customer_id, ForumNotifier::MODERATED, $actor->customerId, (int) $locked->id);
            }
            self::log($actor, $boardId, (int) $locked->id, null, $action, $reason);
        });
    }

    public static function applyToPost(ForumPost $post, string $action, ForumActor $actor, ?string $reason = null): void
    {
        DB::transaction(function () use ($post, $action, $actor, $reason): void {
            $thread = ForumThread::query()->lockForUpdate()->findOrFail($post->thread_id);
            $locked = ForumPost::query()->lockForUpdate()->findOrFail($post->id);
            if ($locked->status === ForumThread::DELETED) {
                return;
            }

            match ($action) {
                self::APPROVE => self::approve($thread, $locked, $actor),
                self::REJECT => self::reject($thread, $locked, $actor),
                self::DELETE => self::remove($thread, $locked),
                default => ForumAccess::deny('no_permission'),
            };

            if ($action === self::DELETE) {
                ForumNotifier::send((int) $locked->customer_id, ForumNotifier::MODERATED, $actor->customerId, (int) $thread->id, (int) $locked->id);
            }
            self::log($actor, (int) $thread->board_id, (int) $thread->id, (int) $locked->id, $action, $reason);
        });
    }

    public static function delete(ForumPost $post): void
    {
        DB::transaction(function () use ($post): void {
            $thread = ForumThread::query()->lockForUpdate()->findOrFail($post->thread_id);
            self::remove($thread, ForumPost::query()->lockForUpdate()->findOrFail($post->id));
        });
    }

    public static function requeue(ForumThread $thread, ForumPost $post): void
    {
        if ($post->is_first) {
            if ($thread->isPublished()) {
                ForumCounters::addThread($thread, -1);
            }
            $thread->forceFill(['status' => ForumThread::PENDING])->save();
        } elseif ($post->isPublished()) {
            $post->forceFill(['status' => ForumThread::PENDING])->save();
            self::dropReply($thread, $post);

            return;
        }
        $post->forceFill(['status' => ForumThread::PENDING])->save();
    }

    private static function approve(ForumThread $thread, ForumPost $post, ForumActor $actor): void
    {
        if ($post->isPublished() || $post->status === ForumThread::DELETED) {
            return;
        }
        if ($post->is_first) {
            $thread->forceFill(['status' => ForumThread::PUBLISHED])->save();
            $post->forceFill(['status' => ForumThread::PUBLISHED])->save();
            ForumPosting::publishThreadEffects($thread);
        } else {
            if (! $thread->isPublished()) {
                ForumAccess::deny('not_found');
            }
            $post->forceFill(['status' => ForumThread::PUBLISHED])->save();
            ForumPosting::publishReplyEffects($thread, $post);
        }
        ForumNotifier::send((int) $post->customer_id, ForumNotifier::APPROVED, $actor->customerId, (int) $thread->id, (int) $post->id);
    }

    private static function reject(ForumThread $thread, ForumPost $post, ForumActor $actor): void
    {
        if ($post->status === ForumThread::DELETED || $post->status === ForumThread::REJECTED) {
            return;
        }
        self::unpublish($thread, $post, ForumThread::REJECTED);
        ForumNotifier::send((int) $post->customer_id, ForumNotifier::REJECTED, $actor->customerId, (int) $thread->id, (int) $post->id);
    }

    private static function remove(ForumThread $thread, ForumPost $post): void
    {
        if ($post->status === ForumThread::DELETED) {
            return;
        }
        self::unpublish($thread, $post, ForumThread::DELETED);
        ForumContentHooks::statusChanged($thread);

        if (! ForumSettings::bool('credit_clawback_on_delete')) {
            return;
        }
        foreach (self::rewardSources($thread, $post) as $reason => $source) {
            ForumRewards::clawback($reason, $source);
        }
    }

    public static function restoreRewards(ForumThread $thread, ForumPost $post): void
    {
        foreach (self::rewardSources($thread, $post) as $reason => $source) {
            ForumRewards::restore($reason, $source);
        }
    }

    /** @return array<string, string> */
    private static function rewardSources(ForumThread $thread, ForumPost $post): array
    {
        return $post->is_first
            ? [ForumRewards::THREAD => (string) $thread->id, ForumRewards::DIGEST => (string) $thread->id]
            : [ForumRewards::REPLY => (string) $post->id];
    }

    private static function unpublish(ForumThread $thread, ForumPost $post, string $status): void
    {
        $wasPublished = $post->isPublished();
        $post->forceFill([
            'deleted_from' => $status === ForumThread::DELETED ? $post->status : null,
            'status' => $status,
        ])->save();

        ForumPlayHooks::unpublished($thread, $post);

        if ($post->is_first) {
            $thread->forceFill(['status' => $status])->save();
            if ($wasPublished) {
                ForumCounters::addThread($thread, -1);
            }

            return;
        }
        if ($wasPublished) {
            self::dropReply($thread, $post);
        }
    }

    private static function dropReply(ForumThread $thread, ForumPost $post): void
    {
        if ($thread->isPublished()) {
            ForumCounters::addReply($thread, $post, -1);

            return;
        }
        ForumCounters::bump(ForumThread::query()->whereKey($thread->id), 'reply_count', -1);
        ForumCounters::bump(ForumProfile::query()->where('customer_id', $post->customer_id), 'reply_count', -1);
    }

    private static function digest(ForumThread $thread, bool $on, ForumActor $actor): void
    {
        if ($on && ! $thread->isPublished()) {
            ForumAccess::deny('not_found');
        }
        $changed = (bool) $thread->is_digest !== $on;
        $thread->forceFill(['is_digest' => $on])->save();
        if ($on && $changed) {
            if ($actor->customerId !== (int) $thread->customer_id) {
                ForumRewards::award((int) $thread->customer_id, ForumRewards::DIGEST, (string) $thread->id);
            }
            ForumNotifier::send((int) $thread->customer_id, ForumNotifier::DIGEST, $actor->customerId, (int) $thread->id);
        }
    }

    private static function move(ForumThread $thread, int $targetBoardId): void
    {
        $target = ForumBoards::find($targetBoardId);
        if (! $target || $target->isCategory()) {
            ForumAccess::deny('no_permission');
        }
        $from = (int) $thread->board_id;
        if ($from === $targetBoardId) {
            return;
        }
        $thread->forceFill(['board_id' => $targetBoardId, 'type_id' => null])->save();
        ForumCounters::moveThread($thread, $from, $targetBoardId);
    }

    private static function log(ForumActor $actor, int $boardId, int $threadId, ?int $postId, string $action, ?string $reason): void
    {
        ForumModerationLog::query()->create([
            'customer_id' => $actor->customerId,
            'admin_id' => $actor->adminId,
            'board_id' => $boardId,
            'thread_id' => $threadId,
            'post_id' => $postId,
            'action' => $action,
            'reason' => $reason !== null ? mb_substr($reason, 0, 255) : null,
        ]);
    }
}
