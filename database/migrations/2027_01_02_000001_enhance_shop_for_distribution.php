<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 为纯商城分销系统平滑补齐既有表扩展字段（均带默认值或可空，兼容存量数据与测试）。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('shop_addresses')) {
            Schema::table('shop_addresses', function (Blueprint $table): void {
                if (! Schema::hasColumn('shop_addresses', 'country')) {
                    $table->string('country', 8)->default('us')->after('phone');
                }
                if (! Schema::hasColumn('shop_addresses', 'state')) {
                    $table->string('state', 32)->nullable()->after('country');
                }
                if (! Schema::hasColumn('shop_addresses', 'county')) {
                    $table->string('county', 80)->nullable()->after('state');
                }
                if (! Schema::hasColumn('shop_addresses', 'zip')) {
                    $table->string('zip', 20)->nullable()->after('city');
                }
            });
        }

        if (Schema::hasTable('shop_customer_groups')) {
            Schema::table('shop_customer_groups', function (Blueprint $table): void {
                if (! Schema::hasColumn('shop_customer_groups', 'level_rank')) {
                    $table->unsignedTinyInteger('level_rank')->default(0)->after('discount_percent');
                }
                if (! Schema::hasColumn('shop_customer_groups', 'upgrade_mode')) {
                    $table->string('upgrade_mode', 20)->default('manual')->after('level_rank');
                }
                if (! Schema::hasColumn('shop_customer_groups', 'min_spend')) {
                    $table->decimal('min_spend', 12, 2)->default(0)->after('upgrade_mode');
                }
                if (! Schema::hasColumn('shop_customer_groups', 'min_growth')) {
                    $table->unsignedInteger('min_growth')->default(0)->after('min_spend');
                }
                if (! Schema::hasColumn('shop_customer_groups', 'maintain_spend')) {
                    $table->decimal('maintain_spend', 12, 2)->default(0)->after('min_growth');
                }
                if (! Schema::hasColumn('shop_customer_groups', 'validity_days')) {
                    $table->unsignedInteger('validity_days')->default(0)->after('maintain_spend');
                }
                if (! Schema::hasColumn('shop_customer_groups', 'points_rate')) {
                    $table->decimal('points_rate', 6, 2)->default(1.00)->after('validity_days');
                }
            });
        }

        if (Schema::hasTable('customers')) {
            Schema::table('customers', function (Blueprint $table): void {
                if (! Schema::hasColumn('customers', 'growth_points')) {
                    $table->unsignedInteger('growth_points')->default(0)->after('points');
                }
                if (! Schema::hasColumn('customers', 'total_spent')) {
                    $table->decimal('total_spent', 14, 2)->default(0)->after('growth_points');
                }
                if (! Schema::hasColumn('customers', 'level_expires_at')) {
                    $table->timestamp('level_expires_at')->nullable()->after('customer_group_id');
                }
                if (! Schema::hasColumn('customers', 'is_distributor')) {
                    $table->boolean('is_distributor')->default(false)->after('parent_id');
                }
                if (! Schema::hasColumn('customers', 'dist_agent_level_id')) {
                    $table->unsignedBigInteger('dist_agent_level_id')->nullable()->after('is_distributor')->index();
                }
            });
        }

        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table): void {
                if (! Schema::hasColumn('products', 'cost_price')) {
                    $table->decimal('cost_price', 10, 2)->nullable()->after('price');
                }
                if (! Schema::hasColumn('products', 'dist_enabled')) {
                    $table->boolean('dist_enabled')->default(true)->after('cost_price');
                }
                if (! Schema::hasColumn('products', 'dist_rate_override')) {
                    $table->decimal('dist_rate_override', 5, 2)->nullable()->after('dist_enabled');
                }
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table): void {
                if (! Schema::hasColumn('orders', 'delivered_at')) {
                    $table->timestamp('delivered_at')->nullable()->after('paid_at');
                }
                if (! Schema::hasColumn('orders', 'dist_referrer_id')) {
                    $table->unsignedBigInteger('dist_referrer_id')->nullable()->after('customer_id')->index();
                }
            });
        }
    }

    public function down(): void
    {
        // 向后兼容，不做破坏性回滚
    }
};
