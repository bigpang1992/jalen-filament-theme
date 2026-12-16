<?php

namespace Jalen\FilamentTheme\Foundation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * 后台 AI 调用元数据（不含提示词 / 正文）。
 */
class AiUsageLog extends Model
{
  public const UPDATED_AT = null;

  protected $table = 'foundation_ai_usage_logs';

  protected $fillable = [
    'admin_user_id',
    'provider',
    'model',
    'operation',
    'success',
    'input_chars',
    'output_chars',
    'duration_ms',
    'error',
  ];

  protected $casts = [
    'success' => 'boolean',
  ];

  /** @param  array<string, mixed>  $attributes */
  public static function record(array $attributes): void
  {
    try {
      if (Schema::hasTable('foundation_ai_usage_logs')) {
        static::query()->create($attributes);
      }
    } catch (Throwable $e) {
      report($e);
    }
  }
}
