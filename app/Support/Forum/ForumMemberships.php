<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Models\Forum\ForumMembership;
use App\Models\Forum\ForumMembershipPlan;
use App\Models\Shop\Customer;
use App\Models\Shop\OrderItem;
use ArrayObject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class ForumMemberships
{
    public static function activePlan(int $customerId): ?ForumMembershipPlan
    {
        $memo = self::memo();
        if ($memo->offsetExists($customerId)) {
            return $memo[$customerId];
        }

        $membership = self::orderByPrecedence(ForumMembership::query()
            ->active()
            ->where('customer_id', $customerId)
            ->with('plan.forumGroup'))
            ->first();

        return $memo[$customerId] = $membership?->plan;
    }

    /**
     * 生效会员的选取顺序：套餐优先级高者优先，其次到期更晚者。
     *
     * @param  Builder<ForumMembership>  $query
     * @return Builder<ForumMembership>
     */
    public static function orderByPrecedence(Builder $query): Builder
    {
        return $query
            ->orderByDesc(ForumMembershipPlan::query()->select('priority')->whereColumn('forum_membership_plans.id', 'forum_memberships.plan_id'))
            ->orderByDesc('forum_memberships.ends_at')
            ->orderByDesc('forum_memberships.id');
    }

    public static function expiresAt(int $customerId): ?Carbon
    {
        $ends = ForumMembership::query()
            ->where('customer_id', $customerId)
            ->whereNull('revoked_at')
            ->where('ends_at', '>', now())
            ->max('ends_at');

        return $ends ? Carbon::parse($ends) : null;
    }

    public static function grant(Customer $customer, ForumMembershipPlan $plan, OrderItem $item): ForumMembership
    {
        $existing = ForumMembership::query()->where('order_item_id', $item->id)->first();
        if ($existing) {
            return $existing;
        }

        Customer::query()->whereKey($customer->id)->lockForUpdate()->value('id');
        $latest = ForumMembership::query()
            ->where('customer_id', $customer->id)
            ->where('plan_id', $plan->id)
            ->whereNull('revoked_at')
            ->where('ends_at', '>', now())
            ->orderByDesc('ends_at')
            ->lockForUpdate()
            ->first();

        $start = $latest ? $latest->ends_at->copy() : now();
        $days = max(1, (int) $plan->duration_days) * max(1, (int) $item->qty);

        $membership = ForumMembership::query()->create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'order_id' => $item->order_id,
            'order_item_id' => $item->id,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addDays($days),
        ]);
        self::forget((int) $customer->id);

        return $membership;
    }

    public static function revokeForOrder(int $orderId): void
    {
        self::revoke(ForumMembership::query()->where('order_id', $orderId));
    }

    /** @param  list<int>  $itemIds */
    public static function revokeForItems(array $itemIds): void
    {
        if ($itemIds !== []) {
            self::revoke(ForumMembership::query()->whereIn('order_item_id', $itemIds));
        }
    }

    public static function isExpiringSoon(?Carbon $expiresAt): bool
    {
        $days = ForumSettings::int('membership_remind_days');

        return $days > 0 && $expiresAt !== null && $expiresAt->isFuture() && $expiresAt->lte(now()->addDays($days));
    }

    public static function remindExpiring(): int
    {
        $days = ForumSettings::int('membership_remind_days');
        if ($days <= 0) {
            return 0;
        }

        $sent = 0;
        self::expiringQuery($days)->select(['id', 'customer_id'])->chunkById(200, function (Collection $rows) use (&$sent, $days): void {
            $sent += DB::transaction(function () use ($rows, $days): int {
                $claimed = self::expiringQuery($days)->whereKey($rows->modelKeys())->lockForUpdate()->get(['id', 'customer_id']);
                if ($claimed->isEmpty()) {
                    return 0;
                }
                ForumMembership::query()->whereKey($claimed->modelKeys())->update(['reminded_at' => now()]);
                $customers = $claimed->pluck('customer_id')->map(fn ($id): int => (int) $id)->unique()->values()->all();
                ForumNotifier::sendMany($customers, ForumNotifier::MEMBERSHIP_EXPIRING, null, null);

                return count($customers);
            });
        });

        return $sent;
    }

    /** @return Builder<ForumMembership> */
    private static function expiringQuery(int $days): Builder
    {
        $now = now();

        return ForumMembership::query()
            ->whereNull('reminded_at')
            ->whereNull('revoked_at')
            ->where('ends_at', '>', $now)
            ->where('ends_at', '<=', $now->copy()->addDays($days))
            ->whereNotExists(fn (QueryBuilder $later) => $later
                ->selectRaw('1')
                ->from('forum_memberships as later')
                ->whereColumn('later.customer_id', 'forum_memberships.customer_id')
                ->whereNull('later.revoked_at')
                ->where(fn (QueryBuilder $after) => $after
                    ->whereColumn('later.ends_at', '>', 'forum_memberships.ends_at')
                    ->orWhere(fn (QueryBuilder $tie) => $tie
                        ->whereColumn('later.ends_at', 'forum_memberships.ends_at')
                        ->whereColumn('later.id', '>', 'forum_memberships.id'))));
    }

    /** @param  Builder<ForumMembership>  $query */
    private static function revoke(Builder $query): void
    {
        $rows = $query->whereNull('revoked_at')->orderByDesc('ends_at')->lockForUpdate()->get();
        if ($rows->isEmpty()) {
            return;
        }

        ForumMembership::query()->whereKey($rows->modelKeys())->update(['revoked_at' => now()]);

        foreach ($rows as $row) {
            self::closeGap($row);
            self::forget((int) $row->customer_id);
        }
    }

    /** 撤销一段会员后，把排在其后的续期整体前移，避免出现空档。 */
    private static function closeGap(ForumMembership $revoked): void
    {
        $from = $revoked->starts_at->isFuture() ? $revoked->starts_at : now();
        $seconds = (int) $from->diffInSeconds($revoked->ends_at, false);
        if ($seconds <= 0) {
            return;
        }

        $later = ForumMembership::query()
            ->where('customer_id', $revoked->customer_id)
            ->where('plan_id', $revoked->plan_id)
            ->whereNull('revoked_at')
            ->where('starts_at', '>=', $revoked->ends_at)
            ->get();

        foreach ($later as $row) {
            $row->forceFill([
                'starts_at' => $row->starts_at->copy()->subSeconds($seconds),
                'ends_at' => $row->ends_at->copy()->subSeconds($seconds),
            ])->save();
        }
    }

    public static function forget(int $customerId): void
    {
        self::memo()->offsetUnset($customerId);
    }

    private static function memo(): ArrayObject
    {
        return once(fn (): ArrayObject => new ArrayObject);
    }
}
