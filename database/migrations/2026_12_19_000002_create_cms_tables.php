<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_profiles', function (Blueprint $table): void {
            $table->id();
            $table->string('address')->nullable();
            $table->string('hours')->nullable();
            $table->string('wechat')->nullable();
            $table->text('about_lead')->nullable();
            $table->timestamps();
        });

        Schema::create('cms_channels', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('type', 32)->default('page');
            $table->string('target')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });

        Schema::create('cms_pages', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('kind', 32)->default('custom');
            $table->string('excerpt', 500)->nullable();
            $table->longText('body')->nullable();
            $table->string('cover')->nullable();
            $table->string('seo_title', 80)->nullable();
            $table->string('seo_description', 180)->nullable();
            $table->string('status', 16)->default('draft');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('cms_articles', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category', 80)->nullable();
            $table->string('excerpt', 500)->nullable();
            $table->longText('body')->nullable();
            $table->string('cover')->nullable();
            $table->string('seo_title', 80)->nullable();
            $table->string('seo_description', 180)->nullable();
            $table->string('status', 16)->default('draft');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('cms_cases', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('client', 120)->nullable();
            $table->string('excerpt', 500)->nullable();
            $table->longText('body')->nullable();
            $table->string('cover')->nullable();
            $table->string('seo_title', 80)->nullable();
            $table->string('seo_description', 180)->nullable();
            $table->string('status', 16)->default('draft');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('cms_inquiries', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->string('phone', 40)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('subject', 160)->nullable();
            $table->text('message');
            $table->string('status', 16)->default('new');
            $table->string('source', 40)->default('contact');
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('cms_links', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('url');
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_links');
        Schema::dropIfExists('cms_inquiries');
        Schema::dropIfExists('cms_cases');
        Schema::dropIfExists('cms_articles');
        Schema::dropIfExists('cms_pages');
        Schema::dropIfExists('cms_channels');
        Schema::dropIfExists('cms_profiles');
    }
};
