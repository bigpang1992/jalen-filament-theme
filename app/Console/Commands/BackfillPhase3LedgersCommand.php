<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3 幂等回填与对账命令（chunkById 分批，支持 --verify-only 只读核对）。
 */
final class BackfillPhase3LedgersCommand extends Command
{
    protected $signature = 'arch:backfill-phase3 {--verify-only : 仅做数据一致性对账，不写入任何数据}';

    protected $description = '将存量债务、订单外部抵扣与论坛数字商品绑定幂等回填至 Phase 3 独立账本表并对账';

    public function handle(): int
    {
        $verifyOnly = (bool) $this->option('verify-only');

        if (! $this->requiredTablesExist()) {
            $this->error('Phase 3 增量表尚未迁移，请先执行 php artisan migrate。');

            return self::FAILURE;
        }

        if (! $verifyOnly) {
            $this->backfillWalletAccounts();
            $this->backfillAuthorAccounts();
            $this->backfillOrderAdjustments();
            $this->backfillCommerceBindings();
        }

        $diffs = $this->reconcile();
        if ($diffs > 0) {
            $this->error("对账发现 {$diffs} 处差异。");

            return self::FAILURE;
        }

        $this->info('Phase 3 账本回填与对账通过（0 差异）。');

        return self::SUCCESS;
    }

    private function requiredTablesExist(): bool
    {
        foreach (['shop_wallet_accounts', 'forum_author_accounts', 'order_adjustments', 'forum_commerce_bindings'] as $table) {
            if (! Schema::hasTable($table)) {
                return false;
            }
        }

        return true;
    }

    private function backfillWalletAccounts(): void
    {
        if (! Schema::hasTable('customers') || ! Schema::hasColumn('customers', 'wallet_debt')) {
            return;
        }
        $now = now();
        DB::table('customers')
            ->where('wallet_debt', '>', 0)
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($now): void {
                $payload = [];
                foreach ($rows as $row) {
                    $payload[] = [
                        'customer_id' => (int) $row->id,
                        'wallet_debt' => round((float) $row->wallet_debt, 2),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                DB::table('shop_wallet_accounts')->upsert($payload, ['customer_id'], ['wallet_debt', 'updated_at']);
            });
    }

    private function backfillAuthorAccounts(): void
    {
        if (! Schema::hasTable('customers') || ! Schema::hasColumn('customers', 'forum_income_debt')) {
            return;
        }
        $now = now();
        DB::table('customers')
            ->where('forum_income_debt', '>', 0)
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($now): void {
                $payload = [];
                foreach ($rows as $row) {
                    $payload[] = [
                        'customer_id' => (int) $row->id,
                        'income_debt' => round((float) $row->forum_income_debt, 2),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                DB::table('forum_author_accounts')->upsert($payload, ['customer_id'], ['income_debt', 'updated_at']);
            });
    }

    private function backfillOrderAdjustments(): void
    {
        $now = now();
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'forum_credits_used')) {
            DB::table('orders')
                ->where('forum_credits_used', '>', 0)
                ->orderBy('id')
                ->chunkById(500, function ($rows) use ($now): void {
                    $payload = [];
                    foreach ($rows as $row) {
                        $payload[] = [
                            'order_id' => (int) $row->id,
                            'order_item_id' => 0,
                            'provider' => 'forum_credits',
                            'units' => (int) $row->forum_credits_used,
                            'amount' => round((float) ($row->forum_credit_discount ?? 0), 2),
                            'meta' => null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                    DB::table('order_adjustments')->upsert(
                        $payload,
                        ['order_id', 'order_item_id', 'provider'],
                        ['units', 'amount', 'updated_at'],
                    );
                });
        }

        if (Schema::hasTable('order_items') && Schema::hasColumn('order_items', 'refund_credits')) {
            DB::table('order_items')
                ->where('refund_credits', '>', 0)
                ->orderBy('id')
                ->chunkById(500, function ($rows) use ($now): void {
                    $payload = [];
                    foreach ($rows as $row) {
                        $payload[] = [
                            'order_id' => (int) $row->order_id,
                            'order_item_id' => (int) $row->id,
                            'provider' => 'forum_credits_refund',
                            'units' => (int) $row->refund_credits,
                            'amount' => 0.0,
                            'meta' => null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                    DB::table('order_adjustments')->upsert(
                        $payload,
                        ['order_id', 'order_item_id', 'provider'],
                        ['units', 'updated_at'],
                    );
                });
        }
    }

    private function backfillCommerceBindings(): void
    {
        $now = now();
        if (Schema::hasTable('forum_threads') && Schema::hasColumn('forum_threads', 'paid_product_id')) {
            DB::table('forum_threads')
                ->whereNotNull('paid_product_id')
                ->orderBy('id')
                ->chunkById(500, function ($rows) use ($now): void {
                    $payload = [];
                    foreach ($rows as $row) {
                        $payload[] = [
                            'bindable_type' => 'paid_thread',
                            'bindable_id' => (int) $row->id,
                            'external_product_id' => (int) $row->paid_product_id,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                    DB::table('forum_commerce_bindings')->upsert(
                        $payload,
                        ['bindable_type', 'bindable_id'],
                        ['external_product_id', 'updated_at'],
                    );
                });
        }

        if (Schema::hasTable('products') && Schema::hasColumn('products', 'membership_plan_id')) {
            DB::table('products')
                ->whereNotNull('membership_plan_id')
                ->orderBy('id')
                ->chunkById(500, function ($rows) use ($now): void {
                    $payload = [];
                    foreach ($rows as $row) {
                        $payload[] = [
                            'bindable_type' => 'membership_plan',
                            'bindable_id' => (int) $row->membership_plan_id,
                            'external_product_id' => (int) $row->id,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                    DB::table('forum_commerce_bindings')->upsert(
                        $payload,
                        ['bindable_type', 'bindable_id'],
                        ['external_product_id', 'updated_at'],
                    );
                });
        }
    }

    private function reconcile(): int
    {
        $diffs = 0;

        if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'wallet_debt')) {
            $oldSum = round((float) DB::table('customers')->sum('wallet_debt'), 2);
            $newSum = round((float) DB::table('shop_wallet_accounts')->sum('wallet_debt'), 2);
            $this->line("shop_wallet_accounts.wallet_debt: old={$oldSum}, new={$newSum}");
            if ($oldSum !== $newSum) {
                $diffs++;
            }
        }

        if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'forum_income_debt')) {
            $oldSum = round((float) DB::table('customers')->sum('forum_income_debt'), 2);
            $newSum = round((float) DB::table('forum_author_accounts')->sum('income_debt'), 2);
            $this->line("forum_author_accounts.income_debt: old={$oldSum}, new={$newSum}");
            if ($oldSum !== $newSum) {
                $diffs++;
            }
        }

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'forum_credits_used')) {
            $oldUnits = (int) DB::table('orders')->sum('forum_credits_used');
            $newUnits = (int) DB::table('order_adjustments')
                ->where('order_item_id', 0)
                ->where('provider', 'forum_credits')
                ->sum('units');
            $this->line("order_adjustments(forum_credits).units: old={$oldUnits}, new={$newUnits}");
            if ($oldUnits !== $newUnits) {
                $diffs++;
            }
        }

        if (Schema::hasTable('order_items') && Schema::hasColumn('order_items', 'refund_credits')) {
            $oldUnits = (int) DB::table('order_items')->sum('refund_credits');
            $newUnits = (int) DB::table('order_adjustments')
                ->where('order_item_id', '>', 0)
                ->where('provider', 'forum_credits_refund')
                ->sum('units');
            $this->line("order_adjustments(forum_credits_refund).units: old={$oldUnits}, new={$newUnits}");
            if ($oldUnits !== $newUnits) {
                $diffs++;
            }
        }

        if (Schema::hasTable('forum_threads') && Schema::hasColumn('forum_threads', 'paid_product_id')) {
            $oldCount = (int) DB::table('forum_threads')->whereNotNull('paid_product_id')->count();
            $newCount = (int) DB::table('forum_commerce_bindings')->where('bindable_type', 'paid_thread')->whereNotNull('external_product_id')->count();
            $this->line("forum_commerce_bindings(paid_thread): old={$oldCount}, new={$newCount}");
            if ($oldCount !== $newCount) {
                $diffs++;
            }
        }

        if (Schema::hasTable('products') && Schema::hasColumn('products', 'membership_plan_id')) {
            $oldCount = (int) DB::table('products')->whereNotNull('membership_plan_id')->count();
            $newCount = (int) DB::table('forum_commerce_bindings')->where('bindable_type', 'membership_plan')->whereNotNull('external_product_id')->count();
            $this->line("forum_commerce_bindings(membership_plan): old={$oldCount}, new={$newCount}");
            if ($oldCount !== $newCount) {
                $diffs++;
            }
        }

        return $diffs;
    }
}
