<?php

declare(strict_types=1);

namespace App\Support\Forum\Social;

use App\Models\Forum\ForumBoard;
use App\Models\Forum\ForumGroup;
use App\Models\Forum\ForumMembership;
use App\Models\Forum\ForumMembershipPlan;
use App\Models\Forum\ForumModerator;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Models\Forum\ForumThreadPurchase;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumMemberships;
use Illuminate\Database\Eloquent\Collection;

/** 批量判断哪些会员能阅读主题正文，规则与 ForumAccess::canOpenThread + canReadBody 保持一致。 */
final class ForumReaderBatch
{
    /**
     * @param  Collection<int, ForumProfile>  $profiles
     * @param  list<int>  $needHidden  还需要能查看回复可见内容的会员
     * @return list<int>
     */
    public static function readers(ForumThread $thread, Collection $profiles, array $needHidden = []): array
    {
        $board = ForumBoards::find((int) $thread->board_id);
        if (! $board || $profiles->isEmpty() || ! $thread->isPublished()) {
            return [];
        }

        $ids = $profiles->map(fn (ForumProfile $p): int => (int) $p->customer_id)->all();
        $chain = ForumBoards::chain($board);
        $moderators = ForumModerator::query()
            ->whereIn('customer_id', $ids)
            ->whereIn('board_id', array_map(fn (ForumBoard $node): int => (int) $node->id, $chain))
            ->pluck('customer_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
        $plans = self::plans($ids);
        $buyers = $thread->isPaid() ? ForumThreadPurchase::query()
            ->where('thread_id', $thread->id)
            ->whereIn('customer_id', $ids)
            ->whereNull('revoked_at')
            ->pluck('customer_id')
            ->map(fn ($id): int => (int) $id)
            ->all() : [];

        $repliers = $needHidden === [] ? [] : ForumPost::query()
            ->published()
            ->where('thread_id', $thread->id)
            ->where('is_first', false)
            ->whereIn('customer_id', $needHidden)
            ->distinct()
            ->pluck('customer_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $readers = [];
        foreach ($profiles as $profile) {
            $id = (int) $profile->customer_id;
            if ($profile->isBanned()) {
                continue;
            }
            if (in_array($id, $moderators, true)) {
                $readers[] = $id;

                continue;
            }
            if (in_array($id, $needHidden, true) && ! $thread->isOwnedBy($id) && ! in_array($id, $repliers, true)) {
                continue;
            }
            $plan = $plans[$id] ?? null;
            if (! self::canViewBoard($profile, $plan->forumGroup ?? $profile->group, $chain)) {
                continue;
            }
            if (self::canReadBody($profile, $thread, $plan, in_array($id, $buyers, true))) {
                $readers[] = $id;
            }
        }

        return $readers;
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, ForumMembershipPlan>
     */
    private static function plans(array $ids): array
    {
        $plans = [];
        $rows = ForumMemberships::orderByPrecedence(ForumMembership::query()
            ->active()
            ->whereIn('customer_id', $ids)
            ->with('plan.forumGroup'))
            ->get();
        foreach ($rows as $row) {
            $id = (int) $row->customer_id;
            if (! isset($plans[$id]) && $row->plan) {
                $plans[$id] = $row->plan;
            }
        }

        return $plans;
    }

    /** @param  list<ForumBoard>  $chain */
    private static function canViewBoard(ForumProfile $profile, ?ForumGroup $group, array $chain): bool
    {
        if ($group && $group->getAttribute('can_view') !== null && ! $group->can_view) {
            return false;
        }
        foreach ($chain as $node) {
            if (! $node->is_visible) {
                return false;
            }
            $required = (int) $node->required_group_id;
            $passes = match ($node->access_mode ?: ForumBoard::ACCESS_PUBLIC) {
                ForumBoard::ACCESS_PUBLIC, ForumBoard::ACCESS_MEMBER => true,
                ForumBoard::ACCESS_LEVEL => (int) $profile->exp >= (int) $node->min_exp,
                ForumBoard::ACCESS_GROUP => $required !== 0 && ((int) $profile->group_id === $required || (int) $group?->id === $required),
                default => false,
            };
            if (! $passes) {
                return false;
            }
        }

        return true;
    }

    private static function canReadBody(ForumProfile $profile, ForumThread $thread, ?ForumMembershipPlan $plan, bool $bought): bool
    {
        if ($thread->isOwnedBy((int) $profile->customer_id)) {
            return true;
        }
        if (! $bought && (int) $thread->read_exp > 0 && (int) $profile->exp < (int) $thread->read_exp) {
            return false;
        }

        return ! $thread->isPaid() || $bought || (bool) $plan?->free_paid_threads;
    }
}
