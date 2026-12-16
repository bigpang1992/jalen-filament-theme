<?php

namespace Jalen\FilamentTheme\Foundation\Support;

use RuntimeException;

/**
 * 仓库刻意跟踪演示 .env：APP_ENV=production 时若仍是演示 APP_KEY，
 * 会话 / 加密字段可被任何拿到仓库的人伪造，直接拒绝 Web 请求。
 * Console 放行，方便执行 php artisan key:generate / jalen:doctor。
 */
final class ProductionGuard
{
  public static function usesDemoAppKey(): bool
  {
    $key = (string) config('app.key', '');
    $demoKeys = array_filter((array) config('jalen-foundation.demo_app_keys', []), 'is_string');

    return $key === '' || in_array($key, $demoKeys, true);
  }

  public static function enforce(): void
  {
    if (! app()->environment('production') || app()->runningInConsole()) {
      return;
    }

    if (self::usesDemoAppKey()) {
      throw new RuntimeException(
        'APP_ENV=production 但 APP_KEY 为空或仍是演示值：请执行 php artisan key:generate --force 后再启动（详见 php artisan jalen:doctor）。'
      );
    }
  }
}
