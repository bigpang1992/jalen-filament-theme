<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            if (! Schema::hasColumn('products', 'member_price')) {
                $table->decimal('member_price', 10, 2)->nullable();
            }
        });

        Schema::table('shop_coupons', function (Blueprint $table): void {
            if (! Schema::hasColumn('shop_coupons', 'is_register_gift')) {
                $table->boolean('is_register_gift')->default(false);
            }
        });

        if (! Schema::hasTable('shop_pickup_stores')) {
            Schema::create('shop_pickup_stores', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 80);
                $table->string('city', 80);
                $table->string('address', 160);
                $table->string('phone', 40);
                $table->string('hours', 80)->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort')->default(0);
                $table->timestamps();
            });
        }

        Schema::table('orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'delivery_type')) {
                $table->string('delivery_type', 20)->default('express');
            }
            if (! Schema::hasColumn('orders', 'pickup_store_id')) {
                $table->foreignId('pickup_store_id')->nullable()->constrained('shop_pickup_stores')->nullOnDelete();
            }
            if (! Schema::hasColumn('orders', 'pickup_code')) {
                $table->string('pickup_code', 12)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            if (Schema::hasColumn('orders', 'pickup_store_id')) {
                $table->dropConstrainedForeignId('pickup_store_id');
            }
            if (Schema::hasColumn('orders', 'pickup_code')) {
                $table->dropColumn('pickup_code');
            }
            if (Schema::hasColumn('orders', 'delivery_type')) {
                $table->dropColumn('delivery_type');
            }
        });
        Schema::dropIfExists('shop_pickup_stores');
        Schema::table('shop_coupons', function (Blueprint $table): void {
            if (Schema::hasColumn('shop_coupons', 'is_register_gift')) {
                $table->dropColumn('is_register_gift');
            }
        });
        Schema::table('products', function (Blueprint $table): void {
            if (Schema::hasColumn('products', 'member_price')) {
                $table->dropColumn('member_price');
            }
        });
    }
};
