<?php

declare(strict_types=1);

namespace App\Support\Distribution;

use App\Enums\Distribution\DividendPoolStatus;
use App\Enums\OrderStatus;
use App\Models\Distribution\DistAgentLevel;
use App\Models\Distribution\DistDividendAllocation;
use App\Models\Distribution\DistDividendPool;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * 代理等级分红池（两段式：试算预览 -> 审核确认发放，杜绝无审核自动超发）。
 */
final class DistributionDividendService
{
    /** 按周期标识（如 2027-01 / 2027-Q1）汇总已签收未取消订单的分红基数。 */
    public static function periodOrderBase(string $periodKey, string $periodType): float
    {
        $range = self::resolvePeriodRange($periodKey, $periodType);
        if ($range === null) {
            throw ValidationException::withMessages(['period_key' => '周期标识格式无效，月度请用 YYYY-MM，季度请用 YYYY-Q1~Q4']);
        }

        $settings = DistributionSettings::current();
        $total = 0.0;

        Order::query()
            ->with('orderItems.product')
            ->where('status', OrderStatus::Delivered->value)
            ->whereBetween('delivered_at', [$range[0], $range[1]])
            ->chunkById(100, static function ($orders) use ($settings, &$total): void {
                foreach ($orders as $order) {
                    $total += DistributionCommissionService::calculateBase($order, $settings);
                }
            });

        return round($total, 2);
    }

    /** @return array{0: Carbon, 1: Carbon}|null */
    private static function resolvePeriodRange(string $periodKey, string $periodType): ?array
    {
        $key = strtoupper(trim($periodKey));
        if ($periodType === 'quarterly' && preg_match('/^(\d{4})-Q([1-4])$/', $key, $m)) {
            $startMonth = ((int) $m[2] - 1) * 3 + 1;
            $start = Carbon::create((int) $m[1], $startMonth, 1)->startOfDay();

            return [$start, $start->copy()->addMonths(3)->subSecond()];
        }
        if ($periodType === 'monthly' && preg_match('/^(\d{4})-(\d{2})$/', $key, $m)) {
            $month = (int) $m[2];
            if ($month < 1 || $month > 12) {
                return null;
            }
            $start = Carbon::create((int) $m[1], $month, 1)->startOfDay();

            return [$start, $start->copy()->endOfMonth()];
        }

        return null;
    }

    public static function calculatePool(DistDividendPool $pool): DistDividendPool
    {
        return DB::transaction(function () use ($pool): DistDividendPool {
            $locked = DistDividendPool::query()->lockForUpdate()->findOrFail($pool->id);
            if (! in_array($locked->status, [DividendPoolStatus::Draft, DividendPoolStatus::PendingReview], true)) {
                throw ValidationException::withMessages(['status' => '当前分红池状态不可重新试算']);
            }

            $poolAmount = round(max(0.0, (float) $locked->base_amount * (float) $locked->pool_rate / 100 + (float) $locked->adjustment_amount), 2);
            $levels = DistAgentLevel::query()
                ->where('is_active', true)
                ->where('dividend_weight', '>', 0)
                ->get()
                ->keyBy('id');

            $locked->allocations()->delete();

            if ($levels->isEmpty() || $poolAmount <= 0) {
                $locked->forceFill([
                    'pool_amount' => $poolAmount,
                    'total_weight' => 0.00,
                    'status' => DividendPoolStatus::PendingReview,
                ])->save();

                return $locked;
            }

            $agents = Customer::query()
                ->where('is_distributor', true)
                ->whereIn('dist_agent_level_id', $levels->keys()->all())
                ->orderBy('id')
                ->get(['id', 'dist_agent_level_id']);

            $totalWeight = 0.0;
            foreach ($agents as $agent) {
                $level = $levels->get($agent->dist_agent_level_id);
                $totalWeight += (float) ($level->dividend_weight ?? 0.0);
            }
            $totalWeight = round($totalWeight, 2);

            if ($totalWeight > 0) {
                $created = [];
                $sum = 0.0;
                $topIdx = 0;
                $topWeight = -1.0;

                foreach ($agents as $agent) {
                    $level = $levels->get($agent->dist_agent_level_id);
                    $weight = round((float) ($level->dividend_weight ?? 0.0), 2);
                    if ($weight <= 0) {
                        continue;
                    }
                    $amount = round($poolAmount * ($weight / $totalWeight), 2);
                    $sum = round($sum + $amount, 2);
                    $idx = count($created);
                    if ($weight > $topWeight) {
                        $topWeight = $weight;
                        $topIdx = $idx;
                    }
                    $created[] = [
                        'pool_id' => $locked->id,
                        'customer_id' => $agent->id,
                        'agent_level_id' => $agent->dist_agent_level_id,
                        'weight' => $weight,
                        'amount' => $amount,
                        'status' => 'pending',
                    ];
                }

                // 四舍五入尾差补给权重最高受益人，确保明细合计严格等于池金额
                $diff = round($poolAmount - $sum, 2);
                if ($created !== [] && $diff !== 0.0) {
                    $created[$topIdx]['amount'] = round(max(0.0, $created[$topIdx]['amount'] + $diff), 2);
                }

                foreach ($created as $row) {
                    DistDividendAllocation::query()->create($row);
                }
            }

            $locked->forceFill([
                'pool_amount' => $poolAmount,
                'total_weight' => $totalWeight,
                'status' => DividendPoolStatus::PendingReview,
            ])->save();

            return $locked->fresh('allocations') ?? $locked;
        });
    }

    public static function distributePool(DistDividendPool $pool, ?int $adminUserId = null): DistDividendPool
    {
        return DB::transaction(function () use ($pool, $adminUserId): DistDividendPool {
            $locked = DistDividendPool::query()->lockForUpdate()->findOrFail($pool->id);
            if ($locked->status === DividendPoolStatus::Distributed) {
                return $locked;
            }
            if ($locked->status !== DividendPoolStatus::PendingReview) {
                throw ValidationException::withMessages(['status' => '请先完成试算预览并进入待审核状态后再发放']);
            }

            $distributed = 0.0;
            $allocations = $locked->allocations()->where('status', 'pending')->lockForUpdate()->get();
            foreach ($allocations as $allocation) {
                $amount = round((float) $allocation->amount, 2);
                if ($amount <= 0) {
                    $allocation->forceFill(['status' => 'skipped'])->save();
                    continue;
                }

                $sourceKey = sprintf('dividend:%d:%d', $locked->id, $allocation->customer_id);
                DistributionLedgerService::creditAvailable(
                    (int) $allocation->customer_id,
                    $amount,
                    $sourceKey,
                    'dividend',
                    '分红池发放 ('.$locked->period_key.')',
                );
                $allocation->forceFill(['status' => 'distributed'])->save();
                $distributed = round($distributed + $amount, 2);
            }

            $locked->forceFill([
                'distributed_amount' => $distributed,
                'status' => DividendPoolStatus::Distributed,
                'reviewed_by' => $adminUserId,
                'reviewed_at' => now(),
                'distributed_at' => now(),
            ])->save();

            return $locked;
        });
    }
}
