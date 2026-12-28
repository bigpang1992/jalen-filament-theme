<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Models\Forum\ForumFavorite;
use App\Models\Forum\ForumLike;
use App\Models\Forum\ForumPollVote;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\Content\ForumContentHooks;
use App\Support\Forum\Play\ForumPlayHooks;
use App\Support\Forum\Social\ForumRelations;
use App\Support\ShopMember;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

/** 主题页数据。未解锁的付费帖不读取任何帖子正文。 */
final class ForumThreadPage
{
    public const PER_PAGE = 15;

    /** @return array<string, mixed> */
    public static function build(ForumThread $thread, ?ForumProfile $profile): array
    {
        $thread->load(['author.forumProfile.group', 'type', 'product']);
        $board = ForumBoards::find((int) $thread->board_id);
        $canRead = ForumAccess::canReadBody($profile, $thread);
        $isModerator = ForumAccess::isModerator($profile, $board);
        $customerId = $profile ? (int) $profile->customer_id : null;

        $posts = $canRead ? self::posts($thread, $customerId, $isModerator) : null;
        $postIds = $posts ? $posts->getCollection()->modelKeys() : [];
        $poll = $canRead && ForumSettings::bool('poll_enabled') ? $thread->pollOptions()->get() : collect();

        return [
            'thread' => $thread,
            'board' => $board,
            'chain' => ForumBoards::chain($board),
            'profile' => $profile,
            'canRead' => $canRead,
            'isModerator' => $isModerator,
            'posts' => $posts,
            'liked' => $customerId && $postIds !== []
                ? ForumLike::query()->where('customer_id', $customerId)->whereIn('post_id', $postIds)->pluck('post_id')->map(fn ($id): int => (int) $id)->all()
                : [],
            'favorited' => $customerId !== null && ForumFavorite::query()->where(['thread_id' => $thread->id, 'customer_id' => $customerId])->exists(),
            'poll' => $poll,
            'votedOption' => $customerId && $poll->isNotEmpty()
                ? ForumPollVote::query()->where(['thread_id' => $thread->id, 'customer_id' => $customerId])->value('option_id')
                : null,
            'canReply' => $profile !== null && $canRead && $thread->isPublished()
                && (! $thread->is_closed || $isModerator) && ForumAccess::can($profile, ForumAccess::REPLY)
                && ($isModerator || ! ForumRelations::isBlockedEitherWay((int) $profile->customer_id, (int) $thread->customer_id)),
            'canUpload' => $profile !== null && ForumAccess::can($profile, ForumAccess::UPLOAD),
            'moveTargets' => $isModerator ? self::moveTargets($profile, (int) $board->id) : [],
            'product' => $thread->product?->is_visible ? $thread->product : null,
            'jsonLd' => self::jsonLd($thread),
            'readLocked' => ! ForumAccess::meetsReadExp($profile, $thread),
            'blockedIds' => $customerId ? ForumRelations::blockedIds($customerId) : [],
            'content' => ForumContentHooks::threadData($thread, $profile, array_map('intval', $postIds)),
            'play' => ForumPlayHooks::threadData(
                $thread,
                $profile,
                array_map('intval', $postIds),
                $posts ? $posts->getCollection()->pluck('customer_id')->map(fn ($id): int => (int) $id)->unique()->values()->all() : [(int) $thread->customer_id],
            ),
        ];
    }

    public static function countView(ForumThread $thread): void
    {
        $key = 'forum:view:'.$thread->id.':'.(ShopMember::id() ?: sha1((string) request()->ip()));
        if ($thread->isPublished() && Cache::add($key, 1, now()->addMinutes(10))) {
            ForumThread::withoutTimestamps(fn () => ForumThread::query()->whereKey($thread->id)->increment('view_count'));
        }
    }

    /** @return LengthAwarePaginator<int, ForumPost> */
    private static function posts(ForumThread $thread, ?int $customerId, bool $isModerator): LengthAwarePaginator
    {
        return ForumPost::query()
            ->where('thread_id', $thread->id)
            ->where(function (Builder $query) use ($customerId, $isModerator): void {
                $query->where('status', ForumThread::PUBLISHED);
                if ($isModerator) {
                    $query->orWhere('status', ForumThread::PENDING);
                } elseif ($customerId !== null) {
                    $query->orWhere(fn (Builder $own) => $own
                        ->where('customer_id', $customerId)
                        ->whereIn('status', [ForumThread::PENDING, ForumThread::REJECTED]));
                }
            })
            ->with(['author.forumProfile.group', 'quoted.author.forumProfile'])
            ->orderBy('floor')
            ->paginate(self::PER_PAGE);
    }

    /** @return array<int, string> */
    private static function moveTargets(ForumProfile $profile, int $currentId): array
    {
        $targets = [];
        foreach (ForumAccess::managedBoardIds($profile) as $id) {
            $board = ForumBoards::find($id);
            if ($board && $id !== $currentId && ! $board->isCategory()) {
                $targets[$id] = ForumBoards::label($board);
            }
        }

        return $targets;
    }

    /** @return array<string, mixed> */
    private static function jsonLd(ForumThread $thread): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'DiscussionForumPosting',
            'headline' => $thread->title,
            'text' => (int) $thread->read_exp > 0 ? '' : (string) $thread->excerpt,
            'url' => route('front.forum.thread', ['id' => $thread->id]),
            'datePublished' => $thread->created_at?->toAtomString(),
            'author' => ['@type' => 'Person', 'name' => ForumProfiles::displayName($thread->author)],
            'commentCount' => (int) $thread->reply_count,
            'isAccessibleForFree' => ! ForumPosting::isProtected($thread->isPaid(), (int) $thread->read_exp),
        ];
    }
}
