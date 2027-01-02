<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Support\Distribution\DistributionCommissionService;
use App\Support\Distribution\DistributionSettings;
use App\Support\Distribution\DistributionTreeService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * 全量重建分销闭合表统计（直推数、团队数、个人与团队有效业绩），
 * 用于历史数据导入或批量换线后的业绩口径纠偏。
 */
final class DistributionRebuildStatsCommand extends Command
{
    protected $signature = 'distribution:rebuild-stats';

    protected $description = '全量重建纯商城分销团队人数与业绩汇总表 dist_member_stats';

    public function handle(): int
    {
        $ids = Customer::query()->orderBy('id')->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        if ($ids === []) {
            $this->info('No customers found.');

            return self::SUCCESS;
        }

        // 先清零个人/团队业绩并确保所有会员节点存在闭合表自环
        $now = now();
        $rows = array_map(static fn (int $id): array => [
            'customer_id' => $id,
            'direct_count' => 0,
            'team_count' => 0,
            'personal_sales' => 0.00,
            'team_sales' => 0.00,
            'created_at' => $now,
            'updated_at' => $now,
        ], $ids);
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('dist_member_stats')->insertOrIgnore($chunk);
            DB::table('dist_tree_paths')->insertOrIgnore(array_map(static fn (array $r): array => [
                'ancestor_id' => $r['customer_id'],
                'descendant_id' => $r['customer_id'],
                'depth' => 0,
            ], $chunk));
        }

        DB::table('dist_member_stats')->update(['personal_sales' => 0.00, 'team_sales' => 0.00, 'updated_at' => $now]);
        DistributionTreeService::recomputeCountsMany($ids);

        $settings = DistributionSettings::current();
        $orderCount = 0;
        Order::query()
            ->with('orderItems.product')
            ->where('status', OrderStatus::Delivered->value)
            ->whereNotNull('customer_id')
            ->chunkById(100, static function ($orders) use ($settings, &$orderCount): void {
                foreach ($orders as $order) {
                    $base = DistributionCommissionService::calculateBase($order, $settings);
                    if ($base > 0) {
                        DistributionTreeService::addSales((int) $order->customer_id, $base);
                        $orderCount++;
                    }
                }
            });

        $this->info('Rebuilt dist_member_stats for '.count($ids)." customer(s) from {$orderCount} delivered order(s).");

        return self::SUCCESS;
    }
}
