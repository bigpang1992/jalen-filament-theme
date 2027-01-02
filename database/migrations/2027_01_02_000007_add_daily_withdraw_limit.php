<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 为分销设置补齐单日提现限额字段（0 表示不限制）。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('dist_settings')) {
            return;
        }

        Schema::table('dist_settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('dist_settings', 'daily_withdraw_limit')) {
                $table->decimal('daily_withdraw_limit', 12, 2)->default(0.00)->after('min_withdraw');
            }
        });
    }

    public function down(): void
    {
        // 保持向前兼容
    }
};
