<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->string('product_kind', 16)->default('physical');
            $table->timestamp('refunded_at')->nullable();
            $table->decimal('refund_amount', 10, 2)->default(0);
        });

        Schema::table('shop_after_sales', function (Blueprint $table): void {
            $table->unsignedBigInteger('order_item_id')->nullable()->index();
        });

        Schema::table('shop_digital_deliveries', function (Blueprint $table): void {
            $table->string('status', 16)->default('delivered');
            $table->string('error', 255)->nullable();
            $table->unsignedSmallInteger('attempts')->default(1);
            $table->timestamp('viewed_at')->nullable();
            $table->boolean('is_code')->default(false);
            $table->index(['status', 'attempts']);
        });

        Schema::table('shop_virtual_codes', function (Blueprint $table): void {
            $table->timestamp('viewed_at')->nullable();
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->string('code_refund_policy', 16)->nullable();
        });

        Schema::table('forum_memberships', function (Blueprint $table): void {
            $table->timestamp('reminded_at')->nullable();
            $table->index(['reminded_at', 'ends_at']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->index(['status', 'paid_at', 'created_at'], 'orders_unpaid_timeout_index');
        });

        Schema::table('forum_thread_purchases', function (Blueprint $table): void {
            $table->index(['author_id', 'created_at']);
        });

        Schema::create('shop_payment_intents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('channel', 32);
            $table->string('reference', 64)->unique();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 8);
            $table->string('status', 16)->default('pending');
            $table->string('transaction_id', 120)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->unique(['channel', 'transaction_id']);
            $table->index(['order_id', 'status']);
        });

        // 已有交付记录此前直接展示过内容，视为已查看。
        DB::table('shop_digital_deliveries')->update(['viewed_at' => now()]);
        DB::table('shop_virtual_codes')->whereNotNull('issued_at')->update(['viewed_at' => now()]);
        DB::table('shop_digital_deliveries')
            ->whereIn('order_item_id', DB::table('shop_virtual_codes')->whereNotNull('order_item_id')->select('order_item_id'))
            ->update(['is_code' => true]);

        DB::table('products')->where('product_kind', '!=', 'physical')->orderBy('id')->chunkById(500, function ($rows): void {
            foreach ($rows->groupBy('product_kind') as $kind => $group) {
                DB::table('order_items')
                    ->whereIn('product_id', $group->pluck('id'))
                    ->whereIn('order_id', DB::table('orders')->where('delivery_type', 'digital')->select('id'))
                    ->update(['product_kind' => $kind]);
            }
        });
        DB::table('shop_digital_deliveries')->orderBy('id')->chunkById(500, function ($rows): void {
            foreach ($rows->groupBy('kind') as $kind => $group) {
                DB::table('order_items')->whereIn('id', $group->pluck('order_item_id'))->update(['product_kind' => $kind]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_payment_intents');
        Schema::table('orders', fn (Blueprint $table) => $table->dropIndex('orders_unpaid_timeout_index'));
        Schema::table('forum_thread_purchases', fn (Blueprint $table) => $table->dropIndex(['author_id', 'created_at']));
        Schema::table('forum_memberships', function (Blueprint $table): void {
            $table->dropIndex(['reminded_at', 'ends_at']);
            $table->dropColumn('reminded_at');
        });
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('code_refund_policy'));
        Schema::table('shop_virtual_codes', fn (Blueprint $table) => $table->dropColumn('viewed_at'));
        Schema::table('shop_digital_deliveries', function (Blueprint $table): void {
            $table->dropIndex(['status', 'attempts']);
            $table->dropColumn(['status', 'error', 'attempts', 'viewed_at', 'is_code']);
        });
        Schema::table('shop_after_sales', function (Blueprint $table): void {
            $table->dropIndex(['order_item_id']);
            $table->dropColumn('order_item_id');
        });
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn(['product_kind', 'refunded_at', 'refund_amount']));
    }
};
