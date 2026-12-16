<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('foundation_ai_settings')) {
            return;
        }

        Schema::create('foundation_ai_settings', function (Blueprint $table): void {
            $table->comment('Foundation AI 文案设置（BYOK 单例）');
            $table->id();
            $table->boolean('enabled')->default(false)->comment('是否启用');
            $table->string('provider', 40)->default('deepseek')->comment('厂商预设 key');
            $table->string('base_url')->nullable()->comment('API Base URL');
            $table->text('api_key')->nullable()->comment('加密后的 API Key');
            $table->string('model', 120)->nullable()->comment('模型名');
            $table->unsignedSmallInteger('timeout')->default(60)->comment('超时秒数');
            $table->string('tone', 32)->default('professional')->comment('文案语气');
            $table->string('default_locale', 16)->default('zh_CN')->comment('默认输出语言');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foundation_ai_settings');
    }
};
