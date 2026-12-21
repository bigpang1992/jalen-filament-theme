<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('shop_customer_groups')) {
            Schema::create('shop_customer_groups', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 80);
                $table->unsignedTinyInteger('discount_percent')->default(100);
                $table->boolean('is_default')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort')->default(0);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('customers') && ! Schema::hasColumn('customers', 'customer_group_id')) {
            Schema::table('customers', function (Blueprint $table): void {
                $table->foreignId('customer_group_id')->nullable()->constrained('shop_customer_groups')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('shop_attributes')) {
            Schema::create('shop_attributes', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 80);
                $table->unsignedInteger('sort')->default(0);
                $table->boolean('is_visible')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('shop_product_attributes')) {
            Schema::create('shop_product_attributes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('shop_attribute_id')->constrained('shop_attributes')->cascadeOnDelete();
                $table->string('value', 160);
                $table->timestamps();
                $table->unique(['product_id', 'shop_attribute_id']);
            });
        }

        if (! Schema::hasTable('shop_rma_reasons')) {
            Schema::create('shop_rma_reasons', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 80);
                $table->unsignedInteger('sort')->default(0);
                $table->boolean('is_visible')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'view_count')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->unsignedInteger('view_count')->default(0);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'customer_group_id')) {
            Schema::table('customers', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('customer_group_id');
            });
        }
        Schema::dropIfExists('shop_product_attributes');
        Schema::dropIfExists('shop_attributes');
        Schema::dropIfExists('shop_rma_reasons');
        Schema::dropIfExists('shop_customer_groups');
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'view_count')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->dropColumn('view_count');
            });
        }
    }
};
