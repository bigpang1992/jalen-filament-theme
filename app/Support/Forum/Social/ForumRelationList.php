<?php

declare(strict_types=1);

namespace App\Support\Forum\Social;

use App\Enums\Forum\ForumRelationTab;
use App\Models\Forum\ForumBlock;
use App\Models\Forum\ForumFollow;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumFeed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

final class ForumRelationList
{
    private const PER_PAGE = 20;

    /** @return LengthAwarePaginator<int, ForumThread> */
    public static function feed(ForumProfile $profile): LengthAwarePaginator
    {
        $followees = ForumFollow::query()->where('follower_id', $profile->customer_id)->select('followee_id');

        return ForumFeed::sort(ForumFeed::visible($profile)->whereIn('customer_id', $followees), ForumFeed::SORT_NEW)
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /**
     * 每行挂上 peer 关系，统一指向对方会员资料。
     *
     * @return LengthAwarePaginator<int, ForumBlock>|LengthAwarePaginator<int, ForumFollow>
     */
    public static function members(ForumProfile $profile, ForumRelationTab $tab): LengthAwarePaginator
    {
        $me = (int) $profile->customer_id;
        [$query, $relation] = match ($tab) {
            ForumRelationTab::Followers => [ForumFollow::query()->where('followee_id', $me), 'follower'],
            ForumRelationTab::Friends => [
                ForumFollow::query()->where('follower_id', $me)
                    ->whereIn('followee_id', ForumFollow::query()->where('followee_id', $me)->select('follower_id')),
                'followee',
            ],
            ForumRelationTab::Blocked => [ForumBlock::query()->where('customer_id', $me), 'blocked'],
            default => [ForumFollow::query()->where('follower_id', $me), 'followee'],
        };

        $page = $query
            ->with([$relation => fn ($q) => $q->select(ForumSocialMembers::PUBLIC_COLUMNS)->with('group')])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        foreach ($page as $row) {
            $row->setRelation('peer', $row->getRelation($relation));
        }

        return $page;
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    public static function followedAmong(int $customerId, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return ForumFollow::query()
            ->where('follower_id', $customerId)
            ->whereIn('followee_id', $ids)
            ->pluck('followee_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /** @return array{is_self: bool, following: bool, followed_by: bool, blocked: bool, blocked_by: bool} */
    public static function state(ForumProfile $user, ?ForumProfile $viewer): array
    {
        $userId = (int) $user->customer_id;
        $viewerId = (int) ($viewer->customer_id ?? 0);
        $state = ['is_self' => $viewerId === $userId, 'following' => false, 'followed_by' => false, 'blocked' => false, 'blocked_by' => false];
        if ($viewerId === 0 || $state['is_self']) {
            return $state;
        }

        $follows = self::pair(ForumFollow::query(), 'follower_id', 'followee_id', $viewerId, $userId);
        $blocks = self::pair(ForumBlock::query(), 'customer_id', 'blocked_id', $viewerId, $userId);

        return [
            'is_self' => false,
            'following' => in_array($viewerId, $follows, true),
            'followed_by' => in_array($userId, $follows, true),
            'blocked' => in_array($viewerId, $blocks, true),
            'blocked_by' => in_array($userId, $blocks, true),
        ];
    }

    /**
     * @param  Builder<covariant Model>  $query
     * @return list<int>
     */
    private static function pair(Builder $query, string $from, string $to, int $a, int $b): array
    {
        return $query
            ->where(fn (Builder $q) => $q->where($from, $a)->where($to, $b))
            ->orWhere(fn (Builder $q) => $q->where($from, $b)->where($to, $a))
            ->pluck($from)
            ->map(fn ($id): int => (int) $id)
            ->all();
    }
}
