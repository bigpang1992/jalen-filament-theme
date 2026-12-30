<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('customer_social_accounts')) {
            return;
        }

        Schema::create('customer_social_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('provider', 40);
            $table->string('provider_id', 191);
            $table->string('email', 191)->nullable();
            $table->string('name', 120)->nullable();
            $table->string('avatar', 500)->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('linked_at')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'provider_id'], 'customer_social_provider_uid_unique');
            $table->unique(['customer_id', 'provider'], 'customer_social_customer_provider_unique');
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_social_accounts');
    }
};
