<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forum_membership_plans', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->string('description', 255)->nullable();
            $table->json('i18n')->nullable();
            $table->unsignedInteger('duration_days')->default(30);
            $table->foreignId('forum_group_id')->nullable()->constrained('forum_groups')->nullOnDelete();
            $table->unsignedTinyInteger('shop_pay_percent')->default(100);
            $table->boolean('free_paid_threads')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->string('product_kind', 16)->default('physical');
            $table->string('virtual_mode', 16)->default('content');
            $table->text('virtual_content')->nullable();
            $table->foreignId('membership_plan_id')->nullable()->constrained('forum_membership_plans')->nullOnDelete();
            $table->index('product_kind');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->unsignedInteger('forum_credits_used')->default(0);
            $table->decimal('forum_credit_discount', 10, 2)->default(0);
            $table->timestamp('fulfilled_at')->nullable();
        });

        Schema::create('forum_memberships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('forum_membership_plans')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->unsignedBigInteger('order_item_id')->nullable()->unique();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['customer_id', 'revoked_at', 'ends_at']);
        });

        Schema::create('forum_thread_purchases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('thread_id')->constrained('forum_threads')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->unsignedBigInteger('order_item_id')->nullable()->unique();
            $table->decimal('amount', 10, 2)->default(0);
            $table->decimal('author_share', 10, 2)->default(0);
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['customer_id', 'thread_id', 'revoked_at']);
        });

        Schema::create('shop_virtual_codes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('code', 255);
            $table->unsignedBigInteger('order_item_id')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->unique(['product_id', 'code']);
            $table->index(['product_id', 'issued_at']);
            $table->index('order_item_id');
        });

        Schema::create('shop_digital_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->unsignedBigInteger('order_item_id')->unique();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('kind', 16);
            $table->string('title', 255);
            $table->text('content')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['customer_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_digital_deliveries');
        Schema::dropIfExists('shop_virtual_codes');
        Schema::dropIfExists('forum_thread_purchases');
        Schema::dropIfExists('forum_memberships');

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['forum_credits_used', 'forum_credit_discount', 'fulfilled_at']);
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('membership_plan_id');
            $table->dropIndex(['product_kind']);
            $table->dropColumn(['product_kind', 'virtual_mode', 'virtual_content']);
        });

        Schema::dropIfExists('forum_membership_plans');
    }
};
