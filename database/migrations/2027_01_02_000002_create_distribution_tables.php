<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 纯商城分销核心表结构（无限极闭合表、区域代理、代理等级、分红池、独立佣金账本、提现与美国税务）。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('dist_settings')) {
            Schema::create('dist_settings', function (Blueprint $table): void {
                $table->id();
                $table->boolean('enabled')->default(false);
                $table->string('base_mode', 20)->default('net'); // net | profit
                $table->decimal('max_payout_rate', 5, 2)->default(30.00);
                $table->decimal('peer_bonus_rate', 5, 2)->default(2.00);
                $table->unsignedTinyInteger('peer_bonus_depth')->default(2);
                $table->decimal('region_max_rate', 5, 2)->default(8.00);
                $table->unsignedSmallInteger('settle_days')->default(14);
                $table->unsignedSmallInteger('cookie_days')->default(30);
                $table->string('attribution_mode', 20)->default('last'); // last | first
                $table->string('bind_mode', 20)->default('register'); // register | first_order
                $table->boolean('self_buy_enabled')->default(false);
                $table->decimal('min_withdraw', 10, 2)->default(50.00);
                $table->decimal('withdraw_fee_rate', 5, 2)->default(0.00);
                $table->decimal('tax_threshold', 10, 2)->default(600.00);
                $table->boolean('auto_become_distributor')->default(true);
                $table->boolean('allow_transfer_to_wallet')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('dist_agent_levels')) {
            Schema::create('dist_agent_levels', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 80);
                $table->string('slug', 40)->unique();
                $table->unsignedSmallInteger('rank')->unique();
                $table->decimal('rate', 5, 2)->default(0.00);
                $table->decimal('peer_rate', 5, 2)->default(0.00);
                $table->decimal('dividend_weight', 8, 2)->default(0.00);
                $table->unsignedInteger('min_direct_count')->default(0);
                $table->unsignedInteger('min_team_count')->default(0);
                $table->decimal('min_personal_sales', 14, 2)->default(0.00);
                $table->decimal('min_team_sales', 14, 2)->default(0.00);
                $table->boolean('allow_region_agent')->default(false);
                $table->boolean('is_active')->default(true);
                $table->integer('sort')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('dist_tree_paths')) {
            Schema::create('dist_tree_paths', function (Blueprint $table): void {
                $table->unsignedBigInteger('ancestor_id');
                $table->unsignedBigInteger('descendant_id');
                $table->unsignedInteger('depth')->default(0);
                $table->primary(['ancestor_id', 'descendant_id']);
                $table->index(['descendant_id', 'depth']);
                $table->index(['ancestor_id', 'depth']);
            });
        }

        if (! Schema::hasTable('dist_member_stats')) {
            Schema::create('dist_member_stats', function (Blueprint $table): void {
                $table->unsignedBigInteger('customer_id')->primary();
                $table->unsignedInteger('direct_count')->default(0);
                $table->unsignedInteger('team_count')->default(0);
                $table->decimal('personal_sales', 14, 2)->default(0.00);
                $table->decimal('team_sales', 14, 2)->default(0.00);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('dist_relation_logs')) {
            Schema::create('dist_relation_logs', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('customer_id')->index();
                $table->unsignedBigInteger('from_parent_id')->nullable()->index();
                $table->unsignedBigInteger('to_parent_id')->nullable()->index();
                $table->string('action', 30); // bind | reassign | detach
                $table->unsignedInteger('affected_count')->default(1);
                $table->unsignedBigInteger('admin_user_id')->nullable()->index();
                $table->string('reason', 255)->nullable();
                $table->string('ip', 45)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('dist_regions')) {
            Schema::create('dist_regions', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 40)->unique();
                $table->unsignedBigInteger('parent_id')->nullable()->index();
                $table->string('level', 20)->index(); // country | state | county | zip
                $table->string('name', 120);
                $table->string('state_code', 8)->nullable()->index();
                $table->string('zip_code', 10)->nullable()->index();
                $table->string('fips_code', 10)->nullable()->index();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('dist_region_agents')) {
            Schema::create('dist_region_agents', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('region_id')->constrained('dist_regions')->cascadeOnDelete();
                $table->unsignedBigInteger('customer_id')->index();
                $table->decimal('rate', 5, 2)->default(0.00);
                $table->string('status', 20)->default('active')->index(); // active | paused | expired
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->string('notes', 255)->nullable();
                $table->timestamps();
                $table->index(['region_id', 'status']);
            });
        }

        if (! Schema::hasTable('dist_accounts')) {
            Schema::create('dist_accounts', function (Blueprint $table): void {
                $table->unsignedBigInteger('customer_id')->primary();
                $table->decimal('pending_amount', 14, 2)->default(0.00);
                $table->decimal('available_amount', 14, 2)->default(0.00);
                $table->decimal('frozen_amount', 14, 2)->default(0.00);
                $table->decimal('debt_amount', 14, 2)->default(0.00);
                $table->decimal('total_earned', 14, 2)->default(0.00);
                $table->decimal('total_withdrawn', 14, 2)->default(0.00);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('dist_ledger_logs')) {
            Schema::create('dist_ledger_logs', function (Blueprint $table): void {
                $table->id();
                $table->string('source_key', 120)->unique();
                $table->unsignedBigInteger('customer_id')->index();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->string('type', 40)->index();
                $table->string('bucket', 20); // pending | available | frozen | debt
                $table->decimal('delta', 14, 2);
                $table->decimal('balance_after', 14, 2);
                $table->string('memo', 255)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('dist_order_commissions')) {
            Schema::create('dist_order_commissions', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('order_id')->index();
                $table->unsignedBigInteger('beneficiary_id')->index();
                $table->string('source_type', 20)->index(); // differential | peer | region
                $table->unsignedSmallInteger('level_depth')->default(0);
                $table->unsignedBigInteger('region_id')->nullable()->index();
                $table->decimal('rate', 5, 2)->default(0.00);
                $table->decimal('base_amount', 14, 2)->default(0.00);
                $table->decimal('amount', 14, 2)->default(0.00);
                $table->decimal('clawed_amount', 14, 2)->default(0.00);
                $table->string('status', 20)->default('pending')->index(); // pending | settled | cancelled | clawed_back
                $table->string('source_key', 120)->unique();
                $table->timestamp('settle_after_at')->nullable()->index();
                $table->timestamp('settled_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('dist_dividend_pools')) {
            Schema::create('dist_dividend_pools', function (Blueprint $table): void {
                $table->id();
                $table->string('period_key', 32)->unique();
                $table->string('period_type', 20)->default('monthly'); // monthly | quarterly
                $table->decimal('base_amount', 14, 2)->default(0.00);
                $table->decimal('pool_rate', 5, 2)->default(0.00);
                $table->decimal('pool_amount', 14, 2)->default(0.00);
                $table->decimal('adjustment_amount', 14, 2)->default(0.00);
                $table->decimal('total_weight', 12, 2)->default(0.00);
                $table->decimal('distributed_amount', 14, 2)->default(0.00);
                $table->string('status', 24)->default('draft')->index(); // draft | pending_review | distributed | reversed
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamp('distributed_at')->nullable();
                $table->string('notes', 255)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('dist_dividend_allocations')) {
            Schema::create('dist_dividend_allocations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('pool_id')->constrained('dist_dividend_pools')->cascadeOnDelete();
                $table->unsignedBigInteger('customer_id')->index();
                $table->unsignedBigInteger('agent_level_id')->nullable();
                $table->decimal('weight', 10, 2)->default(0.00);
                $table->decimal('amount', 14, 2)->default(0.00);
                $table->string('status', 20)->default('pending'); // pending | distributed | skipped
                $table->timestamps();
                $table->unique(['pool_id', 'customer_id']);
            });
        }

        if (! Schema::hasTable('dist_withdrawals')) {
            Schema::create('dist_withdrawals', function (Blueprint $table): void {
                $table->id();
                $table->string('number', 40)->unique();
                $table->unsignedBigInteger('customer_id')->index();
                $table->decimal('amount', 14, 2);
                $table->decimal('fee', 14, 2)->default(0.00);
                $table->decimal('net_amount', 14, 2);
                $table->string('method', 30); // bank | paypal | stripe_connect | wallet
                $table->text('payout_account')->nullable();
                $table->string('status', 20)->default('pending')->index(); // pending | approved | paid | rejected | cancelled
                $table->string('voucher_note', 255)->nullable();
                $table->unsignedBigInteger('admin_user_id')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->string('reject_reason', 255)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('dist_tax_profiles')) {
            Schema::create('dist_tax_profiles', function (Blueprint $table): void {
                $table->unsignedBigInteger('customer_id')->primary();
                $table->string('tax_form_type', 16); // w9 | w8ben
                $table->string('legal_name', 120);
                $table->text('tax_id_encrypted')->nullable();
                $table->string('tax_id_last4', 8)->nullable();
                $table->string('country', 8)->default('us');
                $table->string('address', 255)->nullable();
                $table->string('status', 20)->default('pending')->index(); // pending | verified | rejected
                $table->timestamp('verified_at')->nullable();
                $table->unsignedBigInteger('verified_by')->nullable();
                $table->string('notes', 255)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // 分销账本与审计数据默认不做破坏性回滚
    }
};
