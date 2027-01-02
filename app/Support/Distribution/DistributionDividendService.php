<?php

declare(strict_types=1);

namespace App\Support\Distribution;

use App\Enums\Distribution\DividendPoolStatus;
use App\Models\Distribution\DistAgentLevel;
use App\Models\Distribution\DistDividendAllocation;
use App\Models\Distribution\DistDividendPool;
use App\Models\Shop\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * 代理等级分红池（两段式：试算预览 -> 审核确认发放，杜绝无审核自动超发）。
 */
final class DistributionDividendService
{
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
                foreach ($agents as $agent) {
                    $level = $levels->get($agent->dist_agent_level_id);
                    $weight = round((float) ($level->dividend_weight ?? 0.0), 2);
                    if ($weight <= 0) {
                        continue;
                    }
                    $amount = round($poolAmount * ($weight / $totalWeight), 2);
                    DistDividendAllocation::query()->create([
                        'pool_id' => $locked->id,
                        'customer_id' => $agent->id,
                        'agent_level_id' => $agent->dist_agent_level_id,
                        'weight' => $weight,
                        'amount' => $amount,
                        'status' => 'pending',
                    ]);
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
