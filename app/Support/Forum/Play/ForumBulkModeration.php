<?php

declare(strict_types=1);

namespace App\Support\Forum\Play;

use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumActor;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumModeration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** 批量管理逐项复用 ForumModeration，整批在同一事务内完成。 */
final class ForumBulkModeration
{
    public const LIMIT = 50;

    public const BOARD_ACTIONS = [
        ForumModeration::STICKY,
        ForumModeration::UNSTICKY,
        ForumModeration::DIGEST,
        ForumModeration::UNDIGEST,
        ForumModeration::CLOSE,
        ForumModeration::OPEN,
        ForumModeration::MOVE,
        ForumModeration::DELETE,
    ];

    public const REVIEW_ACTIONS = [ForumModeration::APPROVE, ForumModeration::REJECT];

    /** @param  list<int>  $ids */
    public static function threads(ForumProfile $moderator, array $ids, string $action, ?string $reason = null, ?int $targetBoardId = null): int
    {
        if (! in_array($action, self::BOARD_ACTIONS, true)) {
            ForumAccess::deny('no_permission');
        }
        $ids = self::normalize($ids);
        $threads = ForumThread::query()->whereKey($ids)->orderBy('id')->get();
        if ($threads->count() !== count($ids)) {
            ForumAccess::deny('not_found');
        }
        foreach ($threads as $thread) {
            self::assertModerator($moderator, (int) $thread->board_id);
            if (! $thread->isPublished()) {
                ForumAccess::deny('not_found');
            }
        }
        if ($action === ForumModeration::MOVE) {
            self::assertModerator($moderator, (int) $targetBoardId);
        }

        DB::transaction(function () use ($moderator, $ids, $action, $reason, $targetBoardId): void {
            $locked = ForumThread::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get();
            if ($locked->count() !== count($ids) || $locked->contains(fn (ForumThread $thread): bool => ! $thread->isPublished())) {
                ForumAccess::deny('not_found');
            }
            foreach ($locked as $thread) {
                ForumModeration::moderateThread($moderator, $thread, $action, $reason, $targetBoardId);
            }
        });

        return $threads->count();
    }

    /** @param  list<int>  $ids */
    public static function review(ForumProfile $moderator, array $ids, string $action, ?string $reason = null): int
    {
        if (! in_array($action, self::REVIEW_ACTIONS, true)) {
            ForumAccess::deny('no_permission');
        }
        $ids = self::normalize($ids);
        $posts = ForumPost::query()->with('thread')->whereKey($ids)->orderBy('thread_id')->orderBy('floor')->get();
        if ($posts->count() !== count($ids)) {
            ForumAccess::deny('not_found');
        }
        foreach ($posts as $post) {
            self::assertModerator($moderator, (int) $post->thread->board_id);
            if ($post->status !== ForumThread::PENDING || $post->thread->status === ForumThread::DELETED) {
                ForumAccess::fail('forum_play.error_not_pending');
            }
        }

        DB::transaction(function () use ($moderator, $posts, $ids, $action, $reason): void {
            ForumThread::query()->whereKey($posts->pluck('thread_id')->unique()->all())->orderBy('id')->lockForUpdate()->get(['id']);
            $pending = ForumPost::query()->whereKey($ids)->where('status', ForumThread::PENDING)->orderBy('id')->lockForUpdate()->get(['id']);
            if ($pending->count() !== count($ids)) {
                ForumAccess::fail('forum_play.error_not_pending');
            }
            foreach ($posts as $post) {
                ForumModeration::moderatePost($moderator, $post, $action, $reason);
            }
        });

        return $posts->count();
    }

    /** @param  Collection<int, ForumThread|ForumPost>  $records */
    public static function applyAsAdmin(Collection $records, string $action, ForumActor $actor, ?string $reason = null, ?int $targetBoardId = null): int
    {
        self::normalize($records->map(fn ($record): int => (int) $record->getKey())->all());

        DB::transaction(function () use ($records, $action, $actor, $reason, $targetBoardId): void {
            foreach ($records->sortBy(fn ($record): int => (int) $record->getKey()) as $record) {
                if ($action === ForumTrash::RESTORE) {
                    self::restoreRecord($record, $actor);

                    continue;
                }
                if ($record->getAttribute('status') === ForumThread::DELETED) {
                    ForumAccess::fail('forum_play.error_trashed');
                }
                if ($record instanceof ForumThread) {
                    ForumModeration::applyToThread($record, $action, $actor, $reason, $targetBoardId);
                } else {
                    ForumModeration::applyToPost($record, $action, $actor, $reason);
                }
            }
        });

        return $records->count();
    }

    public static function restoreRecord(ForumThread|ForumPost $record, ForumActor $actor): void
    {
        ForumTrash::restore(self::postOf($record), $actor);
    }

    public static function postOf(ForumThread|ForumPost $record): ForumPost
    {
        if ($record instanceof ForumPost) {
            return $record;
        }

        return $record->firstPost ?? ForumAccess::deny('not_found');
    }

    /** @return array<int, string> */
    public static function moveTargets(ForumProfile $moderator): array
    {
        $targets = [];
        foreach (ForumAccess::managedBoardIds($moderator) as $id) {
            $board = ForumBoards::find($id);
            if ($board && ! $board->isCategory()) {
                $targets[$id] = ForumBoards::label($board);
            }
        }

        return $targets;
    }

    /**
     * @param  array<int, int>  $ids
     * @return list<int>
     */
    private static function normalize(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ($ids === [] || count($ids) > self::LIMIT) {
            ForumAccess::fail('forum_play.error_bulk_size', ['n' => self::LIMIT]);
        }

        return $ids;
    }

    private static function assertModerator(ForumProfile $moderator, int $boardId): void
    {
        $board = ForumBoards::find($boardId);
        if (! $board || $moderator->isMuted() || ! ForumAccess::isModerator($moderator, $board)) {
            ForumAccess::deny('no_permission');
        }
    }
}
