<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Models\Forum\ForumBoard;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\AppModules;
use App\Support\Forum\Social\ForumRelations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/** 前台列表查询。列表只读取摘要列，不加载正文。 */
final class ForumFeed
{
    public const SORT_LATEST = 'latest';

    public const SORT_NEW = 'new';

    public const SORT_HOT = 'hot';

    public const SORT_DIGEST = 'digest';

    public const SORTS = [self::SORT_LATEST, self::SORT_NEW, self::SORT_HOT, self::SORT_DIGEST];

    private const LIST_COLUMNS = [
        'id', 'board_id', 'type_id', 'customer_id', 'title', 'excerpt', 'status', 'is_sticky', 'is_digest',
        'is_closed', 'view_count', 'reply_count', 'like_count', 'favorite_count', 'last_posted_at',
        'last_poster_id', 'price', 'product_id', 'created_at', 'read_exp', 'has_attachment', 'paid_unlisted',
        'bounty', 'bounty_closed_at', 'sticky_until', 'highlight_until', 'highlight_color',
    ];

    /** @return Builder<ForumThread> */
    public static function listing(): Builder
    {
        return ForumThread::query()
            ->select(self::LIST_COLUMNS)
            ->with(['author.forumProfile', 'lastPoster.forumProfile', 'type']);
    }

    /** @return Builder<ForumThread> */
    public static function visible(?ForumProfile $profile): Builder
    {
        return self::withoutBlocked(self::listing()->published()->whereIn('board_id', ForumAccess::visibleBoardIds($profile)), $profile);
    }

    /**
     * @param  Builder<ForumThread>  $query
     * @return Builder<ForumThread>
     */
    public static function withoutBlocked(Builder $query, ?ForumProfile $profile): Builder
    {
        $blocked = $profile ? ForumRelations::blockedIds((int) $profile->customer_id) : [];

        return $blocked === [] ? $query : $query->whereNotIn('customer_id', $blocked);
    }

    /**
     * @param  Builder<ForumThread>  $query
     * @return Builder<ForumThread>
     */
    public static function pinnedFirst(Builder $query): Builder
    {
        return $query
            ->orderByDesc('is_sticky')
            ->orderByRaw('CASE WHEN sticky_until > ? THEN 1 ELSE 0 END DESC', [now()]);
    }

    /**
     * @param  Builder<ForumThread>  $query
     * @return Builder<ForumThread>
     */
    public static function sort(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            self::SORT_NEW => $query->orderByDesc('created_at')->orderByDesc('id'),
            self::SORT_HOT => $query->orderByDesc('reply_count')->orderByDesc('view_count')->orderByDesc('id'),
            self::SORT_DIGEST => $query->where('is_digest', true)->orderByDesc('last_posted_at')->orderByDesc('id'),
            default => $query->orderByDesc('last_posted_at')->orderByDesc('id'),
        };
    }

    public static function normalizeSort(mixed $sort): string
    {
        return is_string($sort) && in_array($sort, self::SORTS, true) ? $sort : self::SORT_LATEST;
    }

    /** @return Builder<ForumThread> */
    public static function search(?ForumProfile $profile, string $term): Builder
    {
        $like = '%'.str_replace(['%', '_', '\\'], ' ', $term).'%';

        return self::visible($profile)
            ->where(fn (Builder $query) => $query->where('title', 'like', $like)
                ->orWhere(fn (Builder $inner) => $inner->where('read_exp', 0)->where('excerpt', 'like', $like)))
            ->orderByDesc('last_posted_at');
    }

    /** @return Collection<int, ForumThread> */
    public static function forProduct(int $productId, int $limit = 5): Collection
    {
        if (! AppModules::hasForum()) {
            return new Collection;
        }

        return self::sort(self::visible(ForumProfiles::current())->where('product_id', $productId), self::SORT_LATEST)
            ->limit($limit)
            ->get();
    }

    /** 为版块挂上最后一条公开主题；无权访问的版块不展示标题。 */
    public static function attachLastThreads(?ForumProfile $profile): void
    {
        $visible = array_flip(ForumAccess::visibleBoardIds($profile));
        $ids = ForumBoards::all()
            ->filter(fn (ForumBoard $board): bool => isset($visible[$board->id]) && $board->last_thread_id)
            ->pluck('last_thread_id')
            ->all();
        $threads = $ids === []
            ? new Collection
            : ForumThread::query()->published()->whereKey($ids)->get(['id', 'title', 'last_posted_at'])->keyBy('id');

        foreach (ForumBoards::all() as $board) {
            $board->setRelation('lastThread', isset($visible[$board->id]) ? $threads->get($board->last_thread_id) : null);
        }
    }

    /** @return array{threads: int, posts: int, members: int} */
    public static function stats(): array
    {
        $boards = ForumBoards::all()->where('is_visible', true);

        return [
            'threads' => (int) $boards->sum('thread_count'),
            'posts' => (int) $boards->sum('post_count'),
            // 展示用统计，允许一分钟内的滞后。
            'members' => (int) Cache::remember('forum:stats:members', 60, fn (): int => ForumProfile::query()->count()),
        ];
    }
}
