<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3 Expand（纯增量，零破坏性 DDL）：
 * - shop_wallet_accounts：承接 customers.wallet_debt
 * - forum_author_accounts：承接 customers.forum_income_debt
 * - order_adjustments：承接 orders.forum_credits_* 与 order_items.refund_credits
 * - forum_commerce_bindings：承接 forum_threads.paid_product_id 与 products.membership_plan_id 跨界映射
 *
 * 注意：旧列保持不动，配合双写与 arch:backfill-phase3 对账完成后再另发 Contract 迁移清理。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('shop_wallet_accounts')) {
            Schema::create('shop_wallet_accounts', function (Blueprint $table): void {
                $table->unsignedBigInteger('customer_id')->primary();
                $table->decimal('wallet_debt', 12, 2)->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('forum_author_accounts')) {
            Schema::create('forum_author_accounts', function (Blueprint $table): void {
                $table->unsignedBigInteger('customer_id')->primary();
                $table->decimal('income_debt', 12, 2)->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('order_adjustments')) {
            Schema::create('order_adjustments', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('order_id');
                // 0 表示订单级抵扣，>0 表示订单行级退回（避免 MySQL/SQLite 对 NULL 唯一索引语义差异）
                $table->unsignedBigInteger('order_item_id')->default(0);
                $table->string('provider', 32);
                $table->integer('units')->default(0);
                $table->decimal('amount', 12, 2)->default(0);
                $table->json('meta')->nullable();
                $table->timestamps();

                $table->unique(['order_id', 'order_item_id', 'provider'], 'order_adjustments_order_item_provider_uq');
                $table->index(['provider', 'order_id'], 'order_adjustments_provider_order_idx');
            });
        }

        if (! Schema::hasTable('forum_commerce_bindings')) {
            Schema::create('forum_commerce_bindings', function (Blueprint $table): void {
                $table->id();
                $table->string('bindable_type', 40);
                $table->unsignedBigInteger('bindable_id');
                $table->unsignedBigInteger('external_product_id')->nullable();
                $table->timestamps();

                $table->unique(['bindable_type', 'bindable_id'], 'forum_commerce_bindings_target_uq');
                $table->index('external_product_id', 'forum_commerce_bindings_product_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('forum_commerce_bindings');
        Schema::dropIfExists('order_adjustments');
        Schema::dropIfExists('forum_author_accounts');
        Schema::dropIfExists('shop_wallet_accounts');
    }
};
