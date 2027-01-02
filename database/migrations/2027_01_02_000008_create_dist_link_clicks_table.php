<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 推广链接日维度点击聚合表（仅按推广员 + 日期计数，不存访客 IP/隐私数据）。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dist_link_clicks')) {
            return;
        }

        Schema::create('dist_link_clicks', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('customer_id')->index();
            $table->date('click_date')->index();
            $table->unsignedInteger('clicks')->default(0);
            $table->timestamps();
            $table->unique(['customer_id', 'click_date']);
        });
    }

    public function down(): void
    {
        // 统计表保持向前兼容
    }
};
