<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3b Contract（仅向前迁移，自包含 DB::table 回填后再删列）：
 * 将 customers 上的领域专属债务列迁移至 shop_wallet_accounts 与 forum_author_accounts。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customers')) {
            return;
        }

        $now = now();

        if (Schema::hasTable('shop_wallet_accounts') && Schema::hasColumn('customers', 'wallet_debt')) {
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

        if (Schema::hasTable('forum_author_accounts') && Schema::hasColumn('customers', 'forum_income_debt')) {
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

        $drop = array_values(array_filter(
            ['wallet_debt', 'forum_income_debt'],
            static fn (string $col): bool => Schema::hasColumn('customers', $col),
        ));
        if ($drop !== []) {
            Schema::table('customers', function (Blueprint $table) use ($drop): void {
                $table->dropColumn($drop);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('customers')) {
            return;
        }

        Schema::table('customers', function (Blueprint $table): void {
            if (! Schema::hasColumn('customers', 'forum_income_debt')) {
                $table->decimal('forum_income_debt', 12, 2)->default(0);
            }
            if (! Schema::hasColumn('customers', 'wallet_debt')) {
                $table->decimal('wallet_debt', 12, 2)->default(0);
            }
        });

        if (Schema::hasTable('shop_wallet_accounts')) {
            DB::table('shop_wallet_accounts')->orderBy('customer_id')->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('customers')->where('id', (int) $row->customer_id)->update([
                        'wallet_debt' => round((float) $row->wallet_debt, 2),
                    ]);
                }
            }, 'customer_id');
        }

        if (Schema::hasTable('forum_author_accounts')) {
            DB::table('forum_author_accounts')->orderBy('customer_id')->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('customers')->where('id', (int) $row->customer_id)->update([
                        'forum_income_debt' => round((float) $row->income_debt, 2),
                    ]);
                }
            }, 'customer_id');
        }
    }
};
