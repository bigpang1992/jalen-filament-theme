<?php

declare(strict_types=1);

namespace App\Support\Distribution;

use App\Enums\Distribution\CommissionSourceType;
use App\Models\Distribution\DistRegion;
use App\Models\Distribution\DistRegionAgent;
use App\Models\Distribution\DistSetting;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Support\TableExists;

/**
 * 美国区域代理（State / County / 5 位 ZIP）逐级归因与封顶计算。
 */
final class DistributionRegionCommission
{
    /**
     * @param  callable(Order, int, CommissionSourceType, int, ?int, float, float, float): void  $recorder
     */
    public static function distribute(Order $order, Customer $buyer, DistSetting $settings, float $baseAmount, callable $recorder): void
    {
        $maxCap = max(0.0, (float) $settings->region_max_rate);
        if ($maxCap <= 0 || ! TableExists::has('dist_regions') || ! TableExists::has('dist_region_agents')) {
            return;
        }

        $regionCodes = self::candidateRegionCodes($order, $buyer);
        if ($regionCodes === []) {
            return;
        }

        $regions = DistRegion::query()
            ->whereIn('code', $regionCodes)
            ->where('is_active', true)
            ->get();

        // 若匹配到 ZIP 节点且其父级是 County，自动把 County 一并纳入逐级归因
        $countyParentIds = $regions
            ->filter(static fn (DistRegion $r): bool => $r->level->value === 'zip' && $r->parent_id !== null)
            ->pluck('parent_id')
            ->unique()
            ->all();
        if ($countyParentIds !== []) {
            $counties = DistRegion::query()
                ->whereIn('id', $countyParentIds)
                ->where('level', 'county')
                ->where('is_active', true)
                ->get();
            $regions = $regions->merge($counties)->unique('id');
        }

        $regions = $regions->sortBy(static fn (DistRegion $r): int => match ($r->level->value) {
            'zip' => 1,
            'county' => 2,
            'state' => 3,
            default => 9,
        });

        $allocated = 0.0;
        $now = now();
        foreach ($regions as $region) {
            $agent = DistRegionAgent::query()
                ->where('region_id', $region->id)
                ->where('status', 'active')
                ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
                ->orderByDesc('rate')
                ->first();

            if (! $agent) {
                continue;
            }
            if ((int) $agent->customer_id === (int) $buyer->id && ! $settings->self_buy_enabled) {
                continue;
            }

            $effective = min((float) $agent->rate, $maxCap);
            if ($effective <= $allocated) {
                continue;
            }

            $diff = round($effective - $allocated, 2);
            $amount = round($baseAmount * $diff / 100, 2);
            $recorder($order, (int) $agent->customer_id, CommissionSourceType::Region, 0, (int) $region->id, $diff, $baseAmount, $amount);
            $allocated = $effective;

            if ($allocated >= $maxCap) {
                break;
            }
        }
    }

    /** @return list<string> */
    private static function candidateRegionCodes(Order $order, Customer $buyer): array
    {
        $state = null;
        $zip = null;
        $address = $order->address;

        if ($address) {
            $state = UsRegionNormalizer::normalizeState((string) ($address->state ?? ''));
            $zip = UsRegionNormalizer::normalizeZip((string) ($address->zip ?? ''));
        }

        if ($state === null && $zip === null) {
            $saved = $buyer->shopAddresses()->orderByDesc('is_default')->first();
            if ($saved) {
                $state = UsRegionNormalizer::normalizeState((string) ($saved->state ?? ''));
                $zip = UsRegionNormalizer::normalizeZip((string) ($saved->zip ?? ''));
            }
        }

        $codes = [];
        if ($state !== null && $zip !== null) {
            $codes[] = 'US-'.$state.'-'.$zip;
        }
        if ($state !== null) {
            $codes[] = 'US-'.$state;
        }

        return $codes;
    }
}
