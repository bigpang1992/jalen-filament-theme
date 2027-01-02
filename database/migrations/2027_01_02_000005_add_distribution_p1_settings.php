<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 分销 P1 扩展配置：活动订单参与开关（拼团/秒杀）与超阈值未验税提现拦截开关。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('dist_settings')) {
            return;
        }

        Schema::table('dist_settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('dist_settings', 'allow_group_buy')) {
                $table->boolean('allow_group_buy')->default(true)->after('allow_transfer_to_wallet');
            }
            if (! Schema::hasColumn('dist_settings', 'allow_seckill')) {
                $table->boolean('allow_seckill')->default(true)->after('allow_group_buy');
            }
            if (! Schema::hasColumn('dist_settings', 'require_tax_over_threshold')) {
                $table->boolean('require_tax_over_threshold')->default(false)->after('allow_seckill');
            }
        });
    }

    public function down(): void
    {
        // 向后兼容
    }
};
