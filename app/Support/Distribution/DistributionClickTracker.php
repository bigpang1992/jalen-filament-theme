<?php

declare(strict_types=1);

namespace App\Support\Distribution;

use App\Models\Shop\Customer;
use App\Support\TableExists;
use Illuminate\Support\Facades\DB;

/**
 * 推广链接日维度点击与转化统计服务。
 */
final class DistributionClickTracker
{
    public static function record(int $referrerId): void
    {
        if ($referrerId <= 0 || ! TableExists::has('dist_link_clicks')) {
            return;
        }

        $today = now()->toDateString();
        $now = now();

        DB::table('dist_link_clicks')->insertOrIgnore([
            'customer_id' => $referrerId,
            'click_date' => $today,
            'clicks' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('dist_link_clicks')
            ->where('customer_id', $referrerId)
            ->where('click_date', $today)
            ->increment('clicks', 1, ['updated_at' => $now]);
    }

    /** @return array{clicks: int, direct_signups: int, conversion_rate: float} */
    public static function summaryFor(int $customerId): array
    {
        $clicks = TableExists::has('dist_link_clicks')
            ? (int) DB::table('dist_link_clicks')->where('customer_id', $customerId)->sum('clicks')
            : 0;
        $signups = Customer::query()->where('parent_id', $customerId)->count();
        $rate = $clicks > 0 ? round(min(100.0, ($signups / $clicks) * 100), 1) : 0.0;

        return [
            'clicks' => $clicks,
            'direct_signups' => $signups,
            'conversion_rate' => $rate,
        ];
    }
}
