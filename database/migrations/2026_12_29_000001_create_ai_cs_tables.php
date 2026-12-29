<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_cs_settings')) {
            Schema::create('ai_cs_settings', function (Blueprint $table): void {
                $table->id();
                $table->boolean('enabled')->default(true);
                $table->boolean('allow_order_lookup')->default(true);
                $table->json('welcome')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ai_cs_faqs')) {
            Schema::create('ai_cs_faqs', function (Blueprint $table): void {
                $table->id();
                $table->string('question', 240);
                $table->text('answer');
                $table->json('i18n')->nullable();
                $table->boolean('is_enabled')->default(true);
                $table->unsignedInteger('sort')->default(0);
                $table->timestamps();
                $table->index(['is_enabled', 'sort']);
            });
        }

        if (! Schema::hasTable('ai_cs_documents')) {
            Schema::create('ai_cs_documents', function (Blueprint $table): void {
                $table->id();
                $table->string('title', 160);
                $table->string('original_name', 180);
                $table->string('stored_path', 240);
                $table->string('mime', 120)->nullable();
                $table->unsignedInteger('size')->default(0);
                $table->string('status', 20)->default('pending');
                $table->string('error_message', 240)->nullable();
                $table->boolean('is_enabled')->default(true);
                $table->string('content_hash', 64)->nullable();
                $table->timestamp('parsed_at')->nullable();
                $table->timestamps();
                $table->index(['is_enabled', 'status']);
            });
        }

        if (! Schema::hasTable('ai_cs_chunks')) {
            Schema::create('ai_cs_chunks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('document_id')->nullable()->constrained('ai_cs_documents')->cascadeOnDelete();
                $table->string('source_type', 32);
                $table->unsignedBigInteger('source_id')->default(0);
                $table->string('source_key', 80)->unique();
                $table->string('heading', 180)->nullable();
                $table->text('body');
                $table->string('locale', 12)->nullable();
                $table->boolean('is_searchable')->default(true);
                $table->json('embedding')->nullable();
                $table->string('embedding_model', 80)->nullable();
                $table->timestamps();
                $table->index(['is_searchable', 'source_type']);
                $table->index(['document_id', 'is_searchable']);
            });
        }

        if (! Schema::hasTable('ai_cs_sessions')) {
            Schema::create('ai_cs_sessions', function (Blueprint $table): void {
                $table->id();
                $table->uuid('public_id')->unique();
                $table->string('visitor_hash', 64)->index();
                $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
                $table->string('locale', 12)->default('zh_CN');
                $table->string('ip_hash', 64)->nullable();
                $table->boolean('needs_human')->default(false);
                $table->string('human_reason', 40)->nullable();
                $table->timestamp('last_message_at')->nullable();
                $table->timestamps();
                $table->index(['customer_id', 'last_message_at']);
            });
        }

        if (! Schema::hasTable('ai_cs_messages')) {
            Schema::create('ai_cs_messages', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('session_id')->constrained('ai_cs_sessions')->cascadeOnDelete();
                $table->string('role', 16);
                $table->text('body');
                $table->json('meta')->nullable();
                $table->unsignedBigInteger('admin_user_id')->nullable();
                $table->timestamps();
                $table->index(['session_id', 'id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_cs_messages');
        Schema::dropIfExists('ai_cs_sessions');
        Schema::dropIfExists('ai_cs_chunks');
        Schema::dropIfExists('ai_cs_documents');
        Schema::dropIfExists('ai_cs_faqs');
        Schema::dropIfExists('ai_cs_settings');
    }
};
