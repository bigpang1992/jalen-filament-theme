<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Models\Forum\ForumBoard;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use Illuminate\Database\Eloquent\Builder;

/** 冗余计数只统计已发布内容。 */
final class ForumCounters
{
    public static function addThread(ForumThread $thread, int $sign): void
    {
        // 先锁会员资料再更新版块，与发帖流程的加锁顺序一致。
        self::lockAuthor((int) $thread->customer_id);
        self::bump(ForumProfile::query()->where('customer_id', $thread->customer_id), 'thread_count', $sign);
        self::bump(ForumBoard::query()->whereKey($thread->board_id), 'thread_count', $sign);
        self::bump(ForumBoard::query()->whereKey($thread->board_id), 'post_count', $sign * (1 + (int) $thread->reply_count));
        self::refreshBoardLast((int) $thread->board_id);
    }

    public static function addReply(ForumThread $thread, ForumPost $post, int $sign): void
    {
        self::bump(ForumThread::query()->whereKey($thread->id), 'reply_count', $sign);
        self::lockAuthor((int) $post->customer_id);
        self::bump(ForumProfile::query()->where('customer_id', $post->customer_id), 'reply_count', $sign);
        self::bump(ForumBoard::query()->whereKey($thread->board_id), 'post_count', $sign);

        if ($sign > 0) {
            $at = $post->created_at ?? now();
            ForumThread::query()->whereKey($thread->id)
                ->where(fn (Builder $query) => $query->whereNull('last_posted_at')->orWhere('last_posted_at', '<=', $at))
                ->update([
                    'last_posted_at' => $at,
                    'last_poster_id' => $post->customer_id,
                ]);
        } else {
            $last = ForumPost::query()->published()->where('thread_id', $thread->id)->orderByDesc('floor')->first();
            if ($last) {
                ForumThread::query()->whereKey($thread->id)->update([
                    'last_posted_at' => $last->created_at,
                    'last_poster_id' => $last->customer_id,
                ]);
            }
        }
        self::refreshBoardLast((int) $thread->board_id);
    }

    public static function moveThread(ForumThread $thread, int $fromBoardId, int $toBoardId): void
    {
        if (! $thread->isPublished()) {
            return;
        }
        $posts = 1 + (int) $thread->reply_count;
        self::bump(ForumBoard::query()->whereKey($fromBoardId), 'thread_count', -1);
        self::bump(ForumBoard::query()->whereKey($fromBoardId), 'post_count', -$posts);
        self::bump(ForumBoard::query()->whereKey($toBoardId), 'thread_count', 1);
        self::bump(ForumBoard::query()->whereKey($toBoardId), 'post_count', $posts);
        self::refreshBoardLast($fromBoardId);
        self::refreshBoardLast($toBoardId);
    }

    public static function bump(Builder $query, string $column, int $delta): void
    {
        if ($delta > 0) {
            $query->increment($column, $delta);

            return;
        }
        if ($delta < 0) {
            $query->where($column, '>=', -$delta)->decrement($column, -$delta);
        }
    }

    private static function lockAuthor(int $customerId): void
    {
        ForumProfile::query()->where('customer_id', $customerId)->lockForUpdate()->value('id');
    }

    private static function refreshBoardLast(int $boardId): void
    {
        $last = ForumThread::query()->published()->where('board_id', $boardId)->orderByDesc('last_posted_at')->orderByDesc('id')->first(['id', 'last_posted_at']);
        ForumBoard::query()->whereKey($boardId)->update([
            'last_thread_id' => $last?->id,
            'last_posted_at' => $last?->last_posted_at,
        ]);
    }
}
