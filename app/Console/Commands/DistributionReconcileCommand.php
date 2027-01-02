<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Distribution\DistAccount;
use App\Models\Distribution\DistLedgerLog;
use App\Models\Shop\Customer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * 分销数据一致性对账命令：核验闭合表路径与 parent_id、以及账本流水与账户余额汇总。
 */
final class DistributionReconcileCommand extends Command
{
    protected $signature = 'distribution:reconcile';

    protected $description = '对账纯商城分销闭合表关系与独立佣金账本余额一致性';

    public function handle(): int
    {
        $issues = 0;

        // 1. 核对 customers.parent_id 与 dist_tree_paths(depth=1)
        $customers = Customer::query()->whereNotNull('parent_id')->get(['id', 'parent_id']);
        foreach ($customers as $customer) {
            $exists = DB::table('dist_tree_paths')
                ->where('ancestor_id', (int) $customer->parent_id)
                ->where('descendant_id', (int) $customer->id)
                ->where('depth', 1)
                ->exists();
            if (! $exists) {
                $this->warn("Tree mismatch: customer #{$customer->id} parent #{$customer->parent_id} missing depth=1 path.");
                $issues++;
            }
        }

        // 2. 核对 dist_accounts 各桶余额与 dist_ledger_logs 累计 delta
        DistAccount::query()->orderBy('customer_id')->chunkById(100, function ($accounts) use (&$issues): void {
            foreach ($accounts as $account) {
                $sums = DistLedgerLog::query()
                    ->selectRaw('bucket, SUM(delta) as total')
                    ->where('customer_id', $account->customer_id)
                    ->whereIn('bucket', ['pending', 'available', 'frozen'])
                    ->groupBy('bucket')
                    ->pluck('total', 'bucket');

                $pendingDiff = abs((float) $account->pending_amount - round((float) ($sums['pending'] ?? 0), 2));
                $availableDiff = abs((float) $account->available_amount - round((float) ($sums['available'] ?? 0), 2));
                $frozenDiff = abs((float) $account->frozen_amount - round((float) ($sums['frozen'] ?? 0), 2));
                if ($pendingDiff > 0.01 || $availableDiff > 0.01 || $frozenDiff > 0.01) {
                    $this->warn("Account mismatch: customer #{$account->customer_id} pending_diff={$pendingDiff} available_diff={$availableDiff} frozen_diff={$frozenDiff}");
                    $issues++;
                }
            }
        }, 'customer_id');

        if ($issues === 0) {
            $this->info('Distribution reconcile OK: 0 issues found.');

            return self::SUCCESS;
        }

        $this->error("Distribution reconcile found {$issues} issue(s).");

        return self::FAILURE;
    }
}
