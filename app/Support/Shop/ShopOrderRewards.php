<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Contracts\ForumOrderRewardPort;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\ShopPointLog;
use App\Support\AppModules;
use App\Support\ShopPoints;
use App\Support\TableExists;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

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
        return (int) floor(self::rewardBase($order)) * self::forumRewards()->expPerYuan();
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
            self::forumRewards()->refundCredits((int) $order->customer_id, $credits, (int) $order->id, (int) $item->id);
        }
        $item->forceFill(['refund_points' => $points, 'refund_credits' => $credits])->save();
        if ($credits > 0 && TableExists::has('order_adjustments')) {
            $now = now();
            DB::table('order_adjustments')->upsert(
                [[
                    'order_id' => (int) $order->id,
                    'order_item_id' => (int) $item->id,
                    'provider' => 'forum_credits_refund',
                    'units' => $credits,
                    'amount' => 0.0,
                    'meta' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]],
                ['order_id', 'order_item_id', 'provider'],
                ['units', 'amount', 'meta', 'updated_at'],
            );
        }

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
        if (TableExists::has('order_adjustments')) {
            $used = DB::table('order_adjustments')
                ->where('order_id', (int) $order->id)
                ->where('order_item_id', 0)
                ->where('provider', 'forum_credits')
                ->value('units');
            if ($used !== null) {
                $refunded = (int) DB::table('order_adjustments')
                    ->where('order_id', (int) $order->id)
                    ->where('order_item_id', '>', 0)
                    ->where('provider', 'forum_credits_refund')
                    ->sum('units');

                return max(0, (int) $used - $refunded);
            }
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
            && self::forumRewards()->hasRedeemedCredits((int) $order->id, (int) $order->customer_id);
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
        self::forumRewards()->clawbackOrderExp((int) $order->id, $desired, $key);
    }

    private static function expKey(Order $order): string
    {
        return 'clawback:order:'.$order->id;
    }

    private static function forumRewards(): ForumOrderRewardPort
    {
        return app(ForumOrderRewardPort::class);
    }
}
