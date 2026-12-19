<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_pages', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('skin', 64)->nullable();
            $table->json('blocks')->nullable();
            $table->string('seo_title', 80)->nullable();
            $table->string('seo_description', 180)->nullable();
            $table->string('status', 16)->default('draft');
            $table->boolean('is_home')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('landing_leads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('landing_page_id')->nullable()->nullOnDelete();
            $table->string('name', 80);
            $table->string('phone', 40)->nullable();
            $table->string('email', 120)->nullable();
            $table->text('message')->nullable();
            $table->string('status', 16)->default('new');
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_leads');
        Schema::dropIfExists('landing_pages');
    }
};
