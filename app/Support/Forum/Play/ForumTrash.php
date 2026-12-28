<?php

declare(strict_types=1);

namespace App\Support\Forum\Play;

use App\Enums\ProductKind;
use App\Models\Forum\ForumAttachment;
use App\Models\Forum\ForumAttachmentDownload;
use App\Models\Forum\ForumBoard;
use App\Models\Forum\ForumModerationLog;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Models\Forum\ForumThreadPurchase;
use App\Models\Shop\OrderItem;
use App\Models\Shop\Product;
use App\Support\Forum\Content\ForumContentHooks;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumActor;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumCounters;
use App\Support\Forum\ForumModeration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class ForumTrash
{
    public const RESTORE = 'restore';

    public const PURGE = 'purge';

    public const THREADS = 'threads';

    public const REPLIES = 'replies';

    /**
     * @param  list<int>  $boardIds
     * @return Builder<ForumPost>
     */
    public static function listing(array $boardIds, string $tab): Builder
    {
        return ForumPost::query()
            ->where('status', ForumThread::DELETED)
            ->where('is_first', $tab === self::THREADS)
            ->whereHas('thread', fn (Builder $query) => $query->whereIn('board_id', $boardIds))
            ->with(['thread', 'author.forumProfile'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id');
    }

    public static function moderate(ForumProfile $moderator, int $postId, string $action): void
    {
        $post = ForumPost::query()->with('thread')->find($postId) ?? ForumAccess::deny('not_found');
        $board = ForumBoards::find((int) $post->thread->board_id);
        if (! $board || $moderator->isMuted() || ! ForumAccess::isModerator($moderator, $board)) {
            ForumAccess::deny('no_permission');
        }
        $actor = new ForumActor(customerId: (int) $moderator->customer_id);

        match ($action) {
            self::RESTORE => self::restore($post, $actor),
            self::PURGE => self::purge($post, $actor),
            default => ForumAccess::deny('no_permission'),
        };
    }

    public static function restore(ForumPost $post, ForumActor $actor): void
    {
        DB::transaction(function () use ($post, $actor): void {
            [$thread, $locked] = self::lockDeleted($post);
            $status = in_array($locked->deleted_from, [ForumThread::PENDING, ForumThread::REJECTED], true)
                ? (string) $locked->deleted_from
                : ForumThread::PUBLISHED;
            $locked->forceFill(['status' => $status, 'deleted_from' => null])->save();

            if ($locked->is_first) {
                $thread->forceFill(['status' => $status])->save();
                if ($status === ForumThread::PUBLISHED) {
                    ForumCounters::addThread($thread, 1);
                }
            } elseif ($status === ForumThread::PUBLISHED) {
                self::restoreReplyCount($thread, $locked);
            }
            ForumModeration::restoreRewards($thread, $locked);
            ForumContentHooks::statusChanged($thread);
            self::log($actor, $thread, $locked, self::RESTORE);
        });
    }

    public static function purge(ForumPost $post, ForumActor $actor): void
    {
        DB::transaction(function () use ($post, $actor): void {
            [$thread, $locked] = self::lockDeleted($post);
            self::assertPurgeable($thread, $locked);
            self::log($actor, $thread, $locked, self::PURGE, (string) $thread->title);
            ForumContentHooks::purging($thread, $locked);

            if ($locked->is_first) {
                ForumBounties::refund($thread);
                self::dropReplyCounts($thread);
                $productId = (int) $thread->paid_product_id;
                $thread->delete();
                if ($productId > 0) {
                    Product::query()->whereKey($productId)->where('product_kind', ProductKind::PaidThread->value)->delete();
                }

                return;
            }
            $locked->delete();
        });
    }

    /** @return array{0: ForumThread, 1: ForumPost} */
    private static function lockDeleted(ForumPost $post): array
    {
        $thread = ForumThread::query()->lockForUpdate()->find($post->thread_id) ?? ForumAccess::deny('not_found');
        $locked = ForumPost::query()->lockForUpdate()->find($post->id) ?? ForumAccess::deny('not_found');
        if ($locked->status !== ForumThread::DELETED || ($locked->is_first && $thread->status !== ForumThread::DELETED)) {
            ForumAccess::fail('forum_play.error_not_trashed');
        }

        return [$thread, $locked];
    }

    private static function restoreReplyCount(ForumThread $thread, ForumPost $post): void
    {
        $isLatest = $thread->last_posted_at === null || ($post->created_at !== null && $post->created_at->gte($thread->last_posted_at));
        if ($thread->isPublished() && $isLatest) {
            ForumCounters::addReply($thread, $post, 1);

            return;
        }

        ForumCounters::bump(ForumThread::query()->whereKey($thread->id), 'reply_count', 1);
        ForumCounters::bump(ForumProfile::query()->where('customer_id', $post->customer_id), 'reply_count', 1);
        if ($thread->isPublished()) {
            ForumCounters::bump(ForumBoard::query()->whereKey($thread->board_id), 'post_count', 1);
        }
    }

    /** 删除主题时回复作者的计数仍保留，彻底删除前一并扣除。 */
    private static function dropReplyCounts(ForumThread $thread): void
    {
        $count = '(SELECT COUNT(*) FROM forum_posts WHERE forum_posts.customer_id = forum_profiles.customer_id'
            .' AND forum_posts.thread_id = ? AND forum_posts.is_first = ? AND forum_posts.status = ?)';
        $bindings = [(int) $thread->id, false, ForumThread::PUBLISHED];

        DB::update(
            "UPDATE forum_profiles SET reply_count = CASE WHEN reply_count >= {$count} THEN reply_count - {$count} ELSE 0 END"
            .' WHERE customer_id IN (SELECT customer_id FROM forum_posts WHERE thread_id = ? AND is_first = ? AND status = ?)',
            [...$bindings, ...$bindings, ...$bindings],
        );
    }

    private static function assertPurgeable(ForumThread $thread, ForumPost $post): void
    {
        if ($post->is_first) {
            $sold = ForumThreadPurchase::query()->where('thread_id', $thread->id)->exists()
                || ($thread->paid_product_id && OrderItem::query()->where('product_id', $thread->paid_product_id)->exists());
            if ($sold) {
                ForumAccess::fail('forum_play.error_purge_paid');
            }
        }

        $attachments = ForumAttachment::query()
            ->select('id')
            ->where($post->is_first ? 'thread_id' : 'post_id', $post->is_first ? $thread->id : $post->id);
        if (ForumAttachmentDownload::query()->whereIn('attachment_id', $attachments)->where('credits', '>', 0)->exists()) {
            ForumAccess::fail('forum_play.error_purge_paid');
        }
    }

    private static function log(ForumActor $actor, ForumThread $thread, ForumPost $post, string $action, ?string $reason = null): void
    {
        ForumModerationLog::query()->create([
            'customer_id' => $actor->customerId,
            'admin_id' => $actor->adminId,
            'board_id' => $thread->board_id,
            'thread_id' => $thread->id,
            'post_id' => $post->id,
            'action' => $action,
            'reason' => $reason !== null ? mb_substr($reason, 0, 255) : null,
        ]);
    }
}
