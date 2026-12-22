<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('shop_password_reset_tokens')) {
            Schema::create('shop_password_reset_tokens', function (Blueprint $table): void {
                $table->id();
                $table->string('email')->index();
                $table->string('token', 64);
                $table->timestamp('created_at')->nullable();
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table): void {
                if (! Schema::hasColumn('orders', 'tax_amount')) {
                    $table->decimal('tax_amount', 12, 2)->default(0);
                }
                if (! Schema::hasColumn('orders', 'currency')) {
                    $table->string('currency', 8)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_password_reset_tokens');

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table): void {
                if (Schema::hasColumn('orders', 'tax_amount')) {
                    $table->dropColumn('tax_amount');
                }
                if (Schema::hasColumn('orders', 'currency')) {
                    $table->dropColumn('currency');
                }
            });
        }
    }
};
