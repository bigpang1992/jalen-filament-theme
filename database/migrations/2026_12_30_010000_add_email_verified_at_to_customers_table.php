<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customers') || Schema::hasColumn('customers', 'email_verified_at')) {
            return;
        }

        Schema::table('customers', function (Blueprint $table): void {
            $table->timestamp('email_verified_at')->nullable()->after('email');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('customers') || ! Schema::hasColumn('customers', 'email_verified_at')) {
            return;
        }

        Schema::table('customers', function (Blueprint $table): void {
            $table->dropColumn('email_verified_at');
        });
    }
};
