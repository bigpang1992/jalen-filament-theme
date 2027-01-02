<?php

declare(strict_types=1);

namespace App\Support\Distribution;

use App\Enums\Distribution\CommissionSourceType;
use App\Enums\Distribution\CommissionStatus;
use App\Enums\OrderStatus;
use App\Models\Distribution\DistAgentLevel;
use App\Models\Distribution\DistOrderCommission;
use App\Models\Distribution\DistSetting;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Support\Shop\ShopOrderAllocation;
use App\Support\TableExists;
use Illuminate\Support\Facades\DB;

/**
 * 纯商城分销佣金核心引擎：
 * - 极差制（Differential）无限极封顶分佣，避免多层级拨出超发；
 * - 有限代平级奖（Peer Bonus）；
 * - 美国区域代理（State / ZIP）逐级归因与封顶；
 * - 支付生成快照入 pending，签收启动结算倒计时，到期自动转为可提现，退款全额/按比例冲正。
 */
final class DistributionCommissionService
{
    public static function onOrderPaid(Order $order): void
    {
        if (! DistributionSettings::isEnabled() || ! TableExists::has('dist_order_commissions')) {
            return;
        }

        $settings = DistributionSettings::current();
        $order->loadMissing(['orderItems.product', 'customer', 'address', 'pickupStore']);
        $buyer = $order->customer;
        if (! $buyer || ! $buyer->isMember()) {
            return;
        }

        $baseAmount = self::calculateBase($order, $settings);
        if ($baseAmount <= 0) {
            return;
        }

        DB::transaction(function () use ($order, $buyer, $settings, $baseAmount): void {
            self::distributeTeamCommissions($order, $buyer, $settings, $baseAmount);
            DistributionRegionCommission::distribute(
                $order,
                $buyer,
                $settings,
                $baseAmount,
                static fn (Order $o, int $b, CommissionSourceType $t, int $d, ?int $r, float $rate, float $base, float $amt) => self::recordCommission($o, $b, $t, $d, $r, $rate, $base, $amt),
            );
        });
    }

    /** 签收后启动冻结期倒计时，并更新会员等级/代理等级/团队业绩。 */
    public static function onOrderDelivered(Order $order): void
    {
        if (! TableExists::has('dist_order_commissions')) {
            return;
        }

        $order->loadMissing(['orderItems.product', 'customer']);
        $deliveredAt = $order->delivered_at ?? now();
        if ($order->delivered_at === null) {
            $order->forceFill(['delivered_at' => $deliveredAt])->save();
        }

        $settings = DistributionSettings::current();
        $netBase = self::calculateBase($order, $settings);
        $buyer = $order->customer;

        if ($buyer && $buyer->isMember() && $netBase > 0) {
            MemberLevelService::recordOrderSpend($buyer, $netBase);
            if ($settings->enabled) {
                DistributionTreeService::addSales((int) $buyer->id, $netBase);
                AgentLevelService::promoteIfAuto($buyer);
                foreach (DistributionTreeService::ancestorIds((int) $buyer->id, false) as $ancestorId) {
                    $ancestor = Customer::query()->find($ancestorId);
                    if ($ancestor) {
                        AgentLevelService::evaluate($ancestor);
                    }
                }
            }
        }

        if (! $settings->enabled) {
            return;
        }

        $settleAfter = now()->parse($deliveredAt)->addDays(max(0, (int) $settings->settle_days));
        DistOrderCommission::query()
            ->where('order_id', $order->id)
            ->where('status', CommissionStatus::Pending->value)
            ->whereNull('settle_after_at')
            ->update(['settle_after_at' => $settleAfter]);
    }

    /** 定时任务：结算所有已过冻结期且订单仍处于签收状态、无进行中售后的佣金。 */
    public static function settleDue(): int
    {
        if (! TableExists::has('dist_order_commissions')) {
            return 0;
        }

        $settled = 0;
        DistOrderCommission::query()
            ->where('status', CommissionStatus::Pending->value)
            ->whereNotNull('settle_after_at')
            ->where('settle_after_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($rows) use (&$settled): void {
                foreach ($rows as $row) {
                    if (self::settleSingle((int) $row->id)) {
                        $settled++;
                    }
                }
            });

        return $settled;
    }

    /** 整单取消或整单售后完成时全额作废/冲正该订单佣金。 */
    public static function reverseOrder(Order $order, string $reason = '订单取消/售后退款'): void
    {
        if (! TableExists::has('dist_order_commissions')) {
            return;
        }

        DB::transaction(function () use ($order, $reason): void {
            $commissions = DistOrderCommission::query()
                ->where('order_id', $order->id)
                ->whereIn('status', [CommissionStatus::Pending->value, CommissionStatus::Settled->value])
                ->lockForUpdate()
                ->get();

            foreach ($commissions as $commission) {
                $remaining = round((float) $commission->amount - (float) $commission->clawed_amount, 2);
                if ($remaining <= 0) {
                    continue;
                }

                $key = 'rev:order:'.$commission->id.':full';
                if ($commission->status === CommissionStatus::Pending) {
                    DistributionLedgerService::cancelPending((int) $commission->beneficiary_id, $remaining, $key, (int) $order->id, $reason);
                    $commission->forceFill([
                        'clawed_amount' => (float) $commission->amount,
                        'status' => CommissionStatus::Cancelled,
                    ])->save();
                } else {
                    DistributionLedgerService::clawback((int) $commission->beneficiary_id, $remaining, $key, (int) $order->id, $reason);
                    $commission->forceFill([
                        'clawed_amount' => (float) $commission->amount,
                        'status' => CommissionStatus::ClawedBack,
                    ])->save();
                }
            }
        });
    }

    /** 按行退款时按该行退款占比冲正佣金（兼容纯商城后续启用部分退款）。 */
    public static function reverseForItemRefund(Order $order, OrderItem $item): void
    {
        if (! TableExists::has('dist_order_commissions')) {
            return;
        }

        $total = max(0.0, (float) $order->total_price);
        if ($total <= 0) {
            return;
        }
        $ratio = min(1.0, max(0.0, (float) $item->refund_amount / $total));
        if ($ratio <= 0) {
            return;
        }

        DB::transaction(function () use ($order, $item, $ratio): void {
            $commissions = DistOrderCommission::query()
                ->where('order_id', $order->id)
                ->whereIn('status', [CommissionStatus::Pending->value, CommissionStatus::Settled->value])
                ->lockForUpdate()
                ->get();

            foreach ($commissions as $commission) {
                $remaining = round((float) $commission->amount - (float) $commission->clawed_amount, 2);
                $claw = min($remaining, round((float) $commission->amount * $ratio, 2));
                if ($claw <= 0) {
                    continue;
                }

                $key = 'rev:item:'.$commission->id.':'.$item->id;
                $done = ($claw >= $remaining - 0.009);
                if ($commission->status === CommissionStatus::Pending) {
                    DistributionLedgerService::cancelPending((int) $commission->beneficiary_id, $claw, $key, (int) $order->id, '部分退款扣减');
                    $commission->forceFill([
                        'clawed_amount' => round((float) $commission->clawed_amount + $claw, 2),
                        'status' => $done ? CommissionStatus::Cancelled : CommissionStatus::Pending,
                    ])->save();
                } else {
                    DistributionLedgerService::clawback((int) $commission->beneficiary_id, $claw, $key, (int) $order->id, '部分退款追回');
                    $commission->forceFill([
                        'clawed_amount' => round((float) $commission->clawed_amount + $claw, 2),
                        'status' => $done ? CommissionStatus::ClawedBack : CommissionStatus::Settled,
                    ])->save();
                }
            }
        });
    }

    public static function calculateBase(Order $order, DistSetting $settings): float
    {
        $order->loadMissing('orderItems.product');
        $allocation = ShopOrderAllocation::for($order);
        $base = 0.0;

        foreach ($order->orderItems as $item) {
            $product = $item->product;
            if ($product && array_key_exists('dist_enabled', $product->getAttributes()) && ! $product->dist_enabled) {
                continue;
            }
            $lineNet = $allocation->netOf($item);
            if ($settings->base_mode === 'profit' && $product && $product->cost_price !== null) {
                $cost = (float) $product->cost_price * (int) $item->qty;
                $base += max(0.0, $lineNet - $cost);
            } else {
                $base += $lineNet;
            }
        }

        return round(max(0.0, $base), 2);
    }

    private static function distributeTeamCommissions(Order $order, Customer $buyer, DistSetting $settings, float $baseAmount): void
    {
        DistributionTreeService::ensureNode((int) $buyer->id);
        $ancestors = DistributionTreeService::ancestorIds((int) $buyer->id, (bool) $settings->self_buy_enabled);
        if ($ancestors === []) {
            return;
        }

        $levels = DistAgentLevel::query()->where('is_active', true)->get()->keyBy('id');
        $customers = Customer::query()->whereIn('id', $ancestors)->get()->keyBy('id');

        $maxCap = max(0.0, (float) $settings->max_payout_rate);
        $allocatedRate = 0.0;
        $highestRank = 0;
        $peerCount = 0;
        $depth = 0;

        foreach ($ancestors as $ancestorId) {
            $depth++;
            $agent = $customers->get($ancestorId);
            if (! $agent || ! $agent->is_distributor || ! $agent->dist_agent_level_id) {
                continue;
            }
            $level = $levels->get($agent->dist_agent_level_id);
            if (! $level) {
                continue;
            }

            $agentRate = min((float) $level->rate, $maxCap);
            $rank = (int) $level->rank;

            if ($agentRate > $allocatedRate) {
                $diffRate = round($agentRate - $allocatedRate, 2);
                $amount = round($baseAmount * $diffRate / 100, 2);
                self::recordCommission($order, $ancestorId, CommissionSourceType::Differential, $depth, null, $diffRate, $baseAmount, $amount);
                $allocatedRate = $agentRate;
                $highestRank = $rank;
                $peerCount = 0;
                if ($allocatedRate >= $maxCap) {
                    continue;
                }
            } elseif (
                $rank === $highestRank
                && $highestRank > 0
                && $peerCount < (int) $settings->peer_bonus_depth
            ) {
                $peerRate = min((float) $level->peer_rate, (float) $settings->peer_bonus_rate);
                if ($peerRate > 0) {
                    $peerCount++;
                    $amount = round($baseAmount * $peerRate / 100, 2);
                    self::recordCommission($order, $ancestorId, CommissionSourceType::Peer, $depth, null, $peerRate, $baseAmount, $amount);
                }
            }
        }
    }

    private static function recordCommission(
        Order $order,
        int $beneficiaryId,
        CommissionSourceType $type,
        int $depth,
        ?int $regionId,
        float $rate,
        float $baseAmount,
        float $amount,
    ): void {
        if ($amount <= 0) {
            return;
        }

        $sourceKey = sprintf('comm:%d:%s:%d:%d', $order->id, $type->value, $beneficiaryId, $regionId ?? 0);
        if (DistOrderCommission::query()->where('source_key', $sourceKey)->exists()) {
            return;
        }

        DistOrderCommission::query()->create([
            'order_id' => $order->id,
            'beneficiary_id' => $beneficiaryId,
            'source_type' => $type,
            'level_depth' => $depth,
            'region_id' => $regionId,
            'rate' => $rate,
            'base_amount' => $baseAmount,
            'amount' => $amount,
            'clawed_amount' => 0.00,
            'status' => CommissionStatus::Pending,
            'source_key' => $sourceKey,
        ]);

        DistributionLedgerService::addPending(
            $beneficiaryId,
            $amount,
            'ledger:'.$sourceKey,
            (int) $order->id,
            $type->value.' 佣金 (订单 '.$order->number.')',
        );
    }

    private static function settleSingle(int $commissionId): bool
    {
        return DB::transaction(function () use ($commissionId): bool {
            $commission = DistOrderCommission::query()->lockForUpdate()->find($commissionId);
            if (! $commission || $commission->status !== CommissionStatus::Pending) {
                return false;
            }

            $order = Order::query()->find($commission->order_id);
            if (! $order || $order->status !== OrderStatus::Delivered) {
                return false;
            }

            $hasOpenAfterSale = $order->afterSales()->whereIn('status', ['pending', 'approved', 'returning'])->exists();
            if ($hasOpenAfterSale) {
                return false;
            }

            $payable = round((float) $commission->amount - (float) $commission->clawed_amount, 2);
            if ($payable > 0) {
                DistributionLedgerService::settleToAvailable(
                    (int) $commission->beneficiary_id,
                    $payable,
                    'settle:'.$commission->id,
                    (int) $order->id,
                    '订单签收过冻结期结算 ('.$order->number.')',
                );
            }

            $commission->forceFill([
                'status' => CommissionStatus::Settled,
                'settled_at' => now(),
            ])->save();

            return true;
        });
    }
}
