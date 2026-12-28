<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forum_threads', function (Blueprint $table): void {
            $table->boolean('paid_admin_unlisted')->default(false);
        });

        Schema::table('customers', function (Blueprint $table): void {
            $table->decimal('forum_income_debt', 12, 2)->default(0);
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->unsignedInteger('refund_points')->default(0);
            $table->unsignedInteger('refund_credits')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn(['refund_points', 'refund_credits']));
        Schema::table('customers', fn (Blueprint $table) => $table->dropColumn('forum_income_debt'));
        Schema::table('forum_threads', fn (Blueprint $table) => $table->dropColumn('paid_admin_unlisted'));
    }
};
