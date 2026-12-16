<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    if (Schema::hasTable('foundation_ai_usage_logs')) {
      return;
    }

    Schema::create('foundation_ai_usage_logs', function (Blueprint $table): void {
      $table->comment('后台 AI 文案调用记录（只存元数据，不存提示词与正文）');
      $table->id();
      $table->unsignedBigInteger('admin_user_id')->nullable()->index();
      $table->string('provider', 40)->nullable();
      $table->string('model', 120)->nullable();
      $table->string('operation', 40)->comment('generate / polish / translate …');
      $table->boolean('success')->default(true);
      $table->unsignedInteger('input_chars')->default(0);
      $table->unsignedInteger('output_chars')->default(0);
      $table->unsignedInteger('duration_ms')->default(0);
      $table->string('error', 255)->nullable();
      $table->timestamp('created_at')->nullable()->index();
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('foundation_ai_usage_logs');
  }
};
