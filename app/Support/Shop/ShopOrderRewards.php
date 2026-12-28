<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Models\Forum\ForumCreditLog;
use App\Models\Forum\ForumExpLog;
use App\Models\Forum\ForumProfile;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\ShopPointLog;
use App\Support\AppModules;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumRewards;
use App\Support\Forum\ForumSettings;
use App\Support\ShopPoints;
use Illuminate\Database\Eloquent\Collection;

/** 按行退款时的积分退回与奖励回收。调用方须已锁定订单。 */
final class ShopOrderRewards
{
    private const ITEM_REFUND = 'item_refund';

    private const ITEM_CLAWBACK = 'item_clawback_';

    private const RATES = ['order' => 1.0, 'invite' => 0.05];

    public static function rewardBase(Order $order): float
    {
        $total = (float) $order->total_price;
        if (! AppModules::hasForum()) {
            return $total;
        }
        $order->loadMissing('orderItems');

        return max(0.0, round($total - ShopOrderAllocation::refundedTotal($order), 2));
    }

    public static function orderExp(Order $order): int
    {
        return (int) floor(self::rewardBase($order)) * ForumSettings::int('exp_order_per_yuan');
    }

    /** 订单行已标记退款后调用。 */
    public static function onItemRefunded(Order $order, OrderItem $item): void
    {
        $allocation = ShopOrderAllocation::for($order);
        $points = self::pendingUnits($order, $allocation, (int) $order->points_used, 'refund_points');
        $credits = self::hasRedeemedCredits($order)
            ? self::pendingUnits($order, $allocation, (int) $order->forum_credits_used, 'refund_credits')
            : 0;

        if ($order->customer && $points > 0) {
            ShopPoints::add($order->customer, $points, self::ITEM_REFUND, (int) $order->id);
        }
        if ($credits > 0) {
            ForumRewards::changeCredit((int) $order->customer_id, $credits, ForumRewards::REFUND, 'refund:'.$order->id.':'.$item->id, (int) $order->id);
        }
        $item->forceFill(['refund_points' => $points, 'refund_credits' => $credits])->save();

        self::clawbackPoints($order, self::rewardBase($order), self::ITEM_CLAWBACK);
        self::clawbackExp($order, self::orderExp($order), self::expKey($order).':'.$item->id);
    }

    public static function remainingPoints(Order $order): int
    {
        return max(0, (int) $order->points_used - (int) $order->orderItems->sum('refund_points'));
    }

    public static function remainingCredits(Order $order): int
    {
        if (! self::hasRedeemedCredits($order)) {
            return 0;
        }
        $order->loadMissing('orderItems');

        return max(0, (int) $order->forum_credits_used - (int) $order->orderItems->sum('refund_credits'));
    }

    public static function clawbackAllPoints(Order $order): void
    {
        self::clawbackPoints($order, 0.0, null);
    }

    public static function clawbackAllExp(Order $order): void
    {
        self::clawbackExp($order, 0, self::expKey($order));
    }

    private static function pendingUnits(Order $order, ShopOrderAllocation $allocation, int $pool, string $column): int
    {
        return max(0, $allocation->refundedUnits($order, $pool) - (int) $order->orderItems->sum($column));
    }

    private static function hasRedeemedCredits(Order $order): bool
    {
        return (int) $order->forum_credits_used > 0
            && $order->customer_id
            && ForumCreditLog::query()->where('source_key', 'redeem:'.$order->id)->exists();
    }

    private static function clawbackPoints(Order $order, float $base, ?string $prefix): void
    {
        /** @var Collection<int, ShopPointLog> $logs */
        $logs = ShopPointLog::query()
            ->where('order_id', $order->id)
            ->whereIn('reason', ['order', 'invite', self::ITEM_CLAWBACK.'order', self::ITEM_CLAWBACK.'invite'])
            ->get();
        $awards = $logs->whereIn('reason', array_keys(self::RATES));
        if ($awards->isEmpty()) {
            return;
        }
        $owners = Customer::query()->whereKey($awards->pluck('customer_id')->unique()->all())->get()->keyBy('id');

        foreach ($awards as $award) {
            $owner = $owners->get($award->customer_id);
            if (! $owner) {
                continue;
            }
            $taken = (int) $logs->where('customer_id', $award->customer_id)->where('reason', self::ITEM_CLAWBACK.$award->reason)->sum('delta');
            $desired = min((int) $award->delta, (int) floor($base * self::RATES[$award->reason]));
            $delta = (int) $award->delta + $taken - $desired;
            if ($delta > 0) {
                ShopPoints::add($owner, -$delta, $prefix === null ? 'clawback' : $prefix.$award->reason, (int) $order->id, false);
            }
        }
    }

    private static function clawbackExp(Order $order, int $desired, string $key): void
    {
        $award = ForumExpLog::query()->where('source_key', ForumRewards::ORDER.':'.$order->id)->first();
        if (! $award || $award->delta <= 0) {
            return;
        }
        $profile = ForumProfile::query()->where('customer_id', $award->customer_id)->lockForUpdate()->first();
        if (! $profile || ForumExpLog::query()->where('source_key', $key)->exists()) {
            return;
        }

        $taken = (int) ForumExpLog::query()
            ->where('customer_id', $award->customer_id)
            ->where(fn ($query) => $query->where('source_key', self::expKey($order))->orWhere('source_key', 'like', self::expKey($order).':%'))
            ->sum('delta');
        $delta = $award->delta + $taken - min($award->delta, max(0, $desired));
        if ($delta <= 0) {
            return;
        }

        $profile->forceFill(['exp' => max(0, (int) $profile->exp - $delta)])->save();
        ForumExpLog::query()->create([
            'customer_id' => $profile->customer_id,
            'delta' => -$delta,
            'reason' => ForumRewards::CLAWBACK,
            'source_key' => $key,
        ]);
        ForumProfiles::syncLevel($profile);
    }

    private static function expKey(Order $order): string
    {
        return ForumRewards::CLAWBACK.':'.ForumRewards::ORDER.':'.$order->id;
    }
}
