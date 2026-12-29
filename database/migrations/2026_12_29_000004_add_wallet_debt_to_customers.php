<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customers') || Schema::hasColumn('customers', 'wallet_debt')) {
            return;
        }

        Schema::table('customers', function (Blueprint $table): void {
            $table->decimal('wallet_debt', 12, 2)->default(0);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('customers') || ! Schema::hasColumn('customers', 'wallet_debt')) {
            return;
        }

        Schema::table('customers', function (Blueprint $table): void {
            $table->dropColumn('wallet_debt');
        });
    }
};
