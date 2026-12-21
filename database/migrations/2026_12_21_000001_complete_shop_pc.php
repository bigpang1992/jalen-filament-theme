<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            if (! Schema::hasColumn('customers', 'balance')) {
                $table->decimal('balance', 10, 2)->default(0);
            }
        });

        Schema::table('products', function (Blueprint $table): void {
            if (! Schema::hasColumn('products', 'sales_count')) {
                $table->unsignedInteger('sales_count')->default(0);
            }
        });

        Schema::table('shop_after_sales', function (Blueprint $table): void {
            if (! Schema::hasColumn('shop_after_sales', 'return_express_company')) {
                $table->string('return_express_company', 80)->nullable();
            }
            if (! Schema::hasColumn('shop_after_sales', 'return_express_no')) {
                $table->string('return_express_no', 80)->nullable();
            }
            if (! Schema::hasColumn('shop_after_sales', 'returned_at')) {
                $table->timestamp('returned_at')->nullable();
            }
        });

        if (! Schema::hasTable('shop_articles')) {
            Schema::create('shop_articles', function (Blueprint $table): void {
                $table->id();
                $table->string('kind', 20);
                $table->string('slug', 80)->unique();
                $table->string('title', 120);
                $table->string('excerpt', 200)->nullable();
                $table->text('body');
                $table->unsignedInteger('sort')->default(0);
                $table->boolean('is_visible')->default(true);
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('shop_wallet_logs')) {
            Schema::create('shop_wallet_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->decimal('delta', 10, 2);
                $table->decimal('balance', 10, 2);
                $table->string('reason', 80);
                $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_wallet_logs');
        Schema::dropIfExists('shop_articles');
    }
};
