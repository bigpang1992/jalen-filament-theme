<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            if (! Schema::hasColumn('customers', 'password')) {
                $table->string('password')->nullable()->after('email');
            }
            if (! Schema::hasColumn('customers', 'remember_token')) {
                $table->rememberToken();
            }
            if (! Schema::hasColumn('customers', 'points')) {
                $table->unsignedInteger('points')->default(0);
            }
            if (! Schema::hasColumn('customers', 'invite_code')) {
                $table->string('invite_code', 16)->nullable()->unique();
            }
            if (! Schema::hasColumn('customers', 'parent_id')) {
                $table->foreignId('parent_id')->nullable()->constrained('customers')->nullOnDelete();
            }
        });

        Schema::table('comments', function (Blueprint $table): void {
            if (! Schema::hasColumn('comments', 'rating')) {
                $table->unsignedTinyInteger('rating')->nullable();
            }
            if (! Schema::hasColumn('comments', 'order_id')) {
                $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            }
        });

        Schema::table('products', function (Blueprint $table): void {
            if (! Schema::hasColumn('products', 'group_enabled')) {
                $table->boolean('group_enabled')->default(false);
            }
            if (! Schema::hasColumn('products', 'group_size')) {
                $table->unsignedTinyInteger('group_size')->default(2);
            }
            if (! Schema::hasColumn('products', 'group_price')) {
                $table->decimal('group_price', 10, 2)->nullable();
            }
        });

        Schema::table('orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'discount_amount')) {
                $table->decimal('discount_amount', 10, 2)->default(0);
            }
            if (! Schema::hasColumn('orders', 'coupon_id')) {
                $table->unsignedBigInteger('coupon_id')->nullable();
            }
            if (! Schema::hasColumn('orders', 'coupon_code')) {
                $table->string('coupon_code', 40)->nullable();
            }
            if (! Schema::hasColumn('orders', 'points_used')) {
                $table->unsignedInteger('points_used')->default(0);
            }
            if (! Schema::hasColumn('orders', 'points_discount')) {
                $table->decimal('points_discount', 10, 2)->default(0);
            }
            if (! Schema::hasColumn('orders', 'payment_method')) {
                $table->string('payment_method', 40)->nullable();
            }
            if (! Schema::hasColumn('orders', 'paid_at')) {
                $table->timestamp('paid_at')->nullable();
            }
            if (! Schema::hasColumn('orders', 'express_company')) {
                $table->string('express_company', 80)->nullable();
            }
            if (! Schema::hasColumn('orders', 'express_no')) {
                $table->string('express_no', 80)->nullable();
            }
            if (! Schema::hasColumn('orders', 'invoice_type')) {
                $table->string('invoice_type', 20)->default('none');
            }
            if (! Schema::hasColumn('orders', 'invoice_title')) {
                $table->string('invoice_title', 120)->nullable();
            }
            if (! Schema::hasColumn('orders', 'invoice_tax_no')) {
                $table->string('invoice_tax_no', 40)->nullable();
            }
            if (! Schema::hasColumn('orders', 'receiver_name')) {
                $table->string('receiver_name', 80)->nullable();
            }
            if (! Schema::hasColumn('orders', 'receiver_phone')) {
                $table->string('receiver_phone', 40)->nullable();
            }
            if (! Schema::hasColumn('orders', 'group_id')) {
                $table->unsignedBigInteger('group_id')->nullable();
            }
            if (! Schema::hasColumn('orders', 'seckill_id')) {
                $table->unsignedBigInteger('seckill_id')->nullable();
            }
        });

        Schema::table('order_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('order_items', 'sku_id')) {
                $table->unsignedBigInteger('sku_id')->nullable();
            }
            if (! Schema::hasColumn('order_items', 'sku_code')) {
                $table->string('sku_code', 80)->nullable();
            }
            if (! Schema::hasColumn('order_items', 'specs_label')) {
                $table->string('specs_label', 160)->nullable();
            }
            if (! Schema::hasColumn('order_items', 'product_name')) {
                $table->string('product_name', 160)->nullable();
            }
        });

        Schema::create('product_skus', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('sku', 80);
            $table->string('specs_label', 160);
            $table->json('specs')->nullable();
            $table->decimal('price', 10, 2);
            $table->decimal('old_price', 10, 2)->nullable();
            $table->unsignedInteger('qty')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
            $table->unique(['product_id', 'sku']);
        });

        Schema::create('shop_addresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('phone', 40);
            $table->string('city', 80);
            $table->string('street', 160);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('shop_coupons', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 80);
            $table->string('type', 20)->default('fixed');
            $table->decimal('value', 10, 2);
            $table->decimal('min_amount', 10, 2)->default(0);
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('claimed')->default(0);
            $table->unsignedInteger('per_customer')->default(1);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shop_coupon_usages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('coupon_id')->constrained('shop_coupons')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('shop_freight_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->decimal('fee', 10, 2)->default(8);
            $table->decimal('free_over', 10, 2)->default(99);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shop_after_sales', function (Blueprint $table): void {
            $table->id();
            $table->string('number', 32)->unique();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('type', 20);
            $table->string('status', 20)->default('pending');
            $table->string('reason', 200);
            $table->text('detail')->nullable();
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('admin_note', 200)->nullable();
            $table->timestamps();
        });

        Schema::create('shop_favorites', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['customer_id', 'product_id']);
        });

        Schema::create('shop_point_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->integer('delta');
            $table->unsignedInteger('balance');
            $table->string('reason', 80);
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('shop_seckills', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('sku_id')->nullable()->constrained('product_skus')->nullOnDelete();
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('qty')->default(0);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shop_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('number', 32)->unique();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('sku_id')->nullable()->constrained('product_skus')->nullOnDelete();
            $table->foreignId('leader_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->unsignedTinyInteger('need_size')->default(2);
            $table->decimal('price', 10, 2);
            $table->string('status', 20)->default('open');
            $table->timestamp('expires_at');
            $table->timestamps();
        });

        Schema::create('shop_group_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('group_id')->constrained('shop_groups')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('shop_banners', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 80);
            $table->string('image', 255)->nullable();
            $table->string('url', 255)->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });

        Schema::create('shop_order_traces', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('status', 40);
            $table->string('content', 200);
            $table->timestamp('happened_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_order_traces');
        Schema::dropIfExists('shop_banners');
        Schema::dropIfExists('shop_group_members');
        Schema::dropIfExists('shop_groups');
        Schema::dropIfExists('shop_seckills');
        Schema::dropIfExists('shop_point_logs');
        Schema::dropIfExists('shop_favorites');
        Schema::dropIfExists('shop_after_sales');
        Schema::dropIfExists('shop_freight_templates');
        Schema::dropIfExists('shop_coupon_usages');
        Schema::dropIfExists('shop_coupons');
        Schema::dropIfExists('shop_addresses');
        Schema::dropIfExists('product_skus');
    }
};
