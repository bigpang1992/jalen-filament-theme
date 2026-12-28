<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forum_threads', function (Blueprint $table): void {
            $table->unsignedInteger('read_exp')->default(0);
            $table->boolean('has_attachment')->default(false);
            $table->boolean('paid_unlisted')->default(false);
        });

        Schema::table('forum_image_usages', function (Blueprint $table): void {
            $table->boolean('is_hidden')->default(false);
        });

        Schema::table('forum_images', function (Blueprint $table): void {
            // 由公开图片复制而来时记录内容摘要，同一作者重复引用只保留一份。
            $table->char('source_hash', 64)->nullable();
            $table->unique(['customer_id', 'source_hash']);
        });

        Schema::create('forum_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('thread_id')->constrained('forum_threads')->cascadeOnDelete();
            $table->foreignId('post_id')->constrained('forum_posts')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('path');
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->unsignedInteger('min_exp')->default(0);
            $table->unsignedInteger('credit_cost')->default(0);
            $table->unsignedInteger('downloads')->default(0);
            $table->timestamps();
            $table->index(['thread_id', 'post_id']);
        });

        Schema::create('forum_attachment_downloads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('attachment_id')->constrained('forum_attachments')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->unsignedInteger('credits')->default(0);
            $table->timestamps();
            $table->unique(['attachment_id', 'customer_id']);
        });

        Schema::create('forum_drafts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('board_id')->nullable()->constrained('forum_boards')->nullOnDelete();
            $table->string('title', 120)->nullable();
            $table->mediumText('body')->nullable();
            $table->json('data')->nullable();
            $table->timestamps();
            $table->index(['customer_id', 'updated_at']);
        });

        Schema::create('forum_tags', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 30)->unique();
            $table->unsignedInteger('thread_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['is_active', 'thread_count']);
        });

        Schema::create('forum_thread_tag', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('thread_id')->constrained('forum_threads')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('forum_tags')->cascadeOnDelete();
            $table->unique(['thread_id', 'tag_id']);
            $table->index(['tag_id', 'thread_id']);
        });

        Schema::create('forum_post_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained('forum_posts')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->string('title', 120)->nullable();
            $table->mediumText('body');
            $table->timestamps();
            $table->index(['post_id', 'id']);
        });
    }

    public function down(): void
    {
        foreach (['forum_post_revisions', 'forum_thread_tag', 'forum_tags', 'forum_drafts', 'forum_attachment_downloads', 'forum_attachments'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('forum_images', function (Blueprint $table): void {
            $table->index('customer_id', 'forum_images_customer_id_index');
            $table->dropUnique(['customer_id', 'source_hash']);
            $table->dropColumn('source_hash');
        });
        Schema::table('forum_image_usages', fn (Blueprint $table) => $table->dropColumn('is_hidden'));
        Schema::table('forum_threads', fn (Blueprint $table) => $table->dropColumn(['read_exp', 'has_attachment', 'paid_unlisted']));
    }
};
