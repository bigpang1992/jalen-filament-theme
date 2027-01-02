<?php

declare(strict_types=1);

namespace App\Support\Distribution;

use App\Models\Shop\Customer;
use App\Models\Shop\ShopCustomerGroup;
use App\Support\TableExists;
use Illuminate\Support\Facades\Schema;

/**
 * 普通会员等级服务：基于 shop_customer_groups 扩展实现消费额/成长值自动升级与保级检查。
 */
final class MemberLevelService
{
    public static function recordOrderSpend(Customer $customer, float $netAmount): void
    {
        $netAmount = round($netAmount, 2);
        if ($netAmount === 0.0 || ! TableExists::has('shop_customer_groups')) {
            return;
        }

        if (! Schema::hasColumn('customers', 'total_spent')) {
            return;
        }

        $nextSpent = max(0.0, round((float) $customer->total_spent + $netAmount, 2));
        $nextGrowth = max(0, (int) $customer->growth_points + (int) floor($netAmount));

        $customer->forceFill([
            'total_spent' => $nextSpent,
            'growth_points' => $nextGrowth,
        ])->save();

        if ($netAmount > 0) {
            self::evaluateUpgrade($customer);
        }
    }

    /** 退单/售后取消时回滚累计消费额与成长值，防止刷单冲级。 */
    public static function reverseOrderSpend(Customer $customer, float $netAmount): void
    {
        $netAmount = round(max(0.0, $netAmount), 2);
        if ($netAmount <= 0 || ! TableExists::has('shop_customer_groups') || ! Schema::hasColumn('customers', 'total_spent')) {
            return;
        }

        $nextSpent = max(0.0, round((float) $customer->total_spent - $netAmount, 2));
        $nextGrowth = max(0, (int) $customer->growth_points - (int) floor($netAmount));

        $customer->forceFill([
            'total_spent' => $nextSpent,
            'growth_points' => $nextGrowth,
        ])->save();
    }

    public static function evaluateUpgrade(Customer $customer): ?ShopCustomerGroup
    {
        if (! TableExists::has('shop_customer_groups') || ! Schema::hasColumn('shop_customer_groups', 'level_rank')) {
            return null;
        }

        $current = $customer->customer_group_id
            ? ShopCustomerGroup::query()->find($customer->customer_group_id)
            : null;
        $currentRank = (int) ($current->level_rank ?? 0);

        $candidates = ShopCustomerGroup::query()
            ->where('is_active', true)
            ->where('upgrade_mode', '!=', 'manual')
            ->where('level_rank', '>', $currentRank)
            ->orderByDesc('level_rank')
            ->get();

        foreach ($candidates as $group) {
            $qualified = match ((string) $group->upgrade_mode) {
                'spend' => (float) $customer->total_spent >= (float) $group->min_spend,
                'growth' => (int) $customer->growth_points >= (int) $group->min_growth,
                default => false,
            };

            if ($qualified) {
                $validity = (int) $group->validity_days;
                $customer->forceFill([
                    'customer_group_id' => $group->id,
                    'level_expires_at' => $validity > 0 ? now()->addDays($validity) : null,
                ])->save();

                return $group;
            }
        }

        return null;
    }

    /** 每日保级与过期核对（仅处理设置了 validity_days 且已到期的会员）。 */
    public static function reconcileExpiredLevels(): int
    {
        if (! TableExists::has('shop_customer_groups') || ! Schema::hasColumn('customers', 'level_expires_at')) {
            return 0;
        }

        $defaultGroup = ShopCustomerGroup::query()->where('is_default', true)->where('is_active', true)->first();
        $downgraded = 0;

        Customer::query()
            ->whereNotNull('level_expires_at')
            ->where('level_expires_at', '<=', now())
            ->with('customerGroup')
            ->chunkById(100, function ($customers) use ($defaultGroup, &$downgraded): void {
                foreach ($customers as $customer) {
                    $group = $customer->customerGroup;
                    if (! $group) {
                        continue;
                    }

                    $maintain = (float) $group->maintain_spend;
                    if ($maintain > 0 && (float) $customer->total_spent >= $maintain) {
                        $days = (int) $group->validity_days;
                        $customer->forceFill([
                            'level_expires_at' => $days > 0 ? now()->addDays($days) : null,
                        ])->save();
                        continue;
                    }

                    $fallback = ShopCustomerGroup::query()
                        ->where('is_active', true)
                        ->where('level_rank', '<', (int) $group->level_rank)
                        ->orderByDesc('level_rank')
                        ->first() ?? $defaultGroup;

                    $customer->forceFill([
                        'customer_group_id' => $fallback?->id,
                        'level_expires_at' => ($fallback && (int) $fallback->validity_days > 0)
                            ? now()->addDays((int) $fallback->validity_days)
                            : null,
                    ])->save();
                    $downgraded++;
                }
            });

        return $downgraded;
    }
}
