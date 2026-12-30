<?php

namespace Jalen\FilamentTheme\Foundation;

/**
 * 后台 Foundation 模块运行时配置（接入方在 Panel 注册前可改静态属性）。
 */
final class FoundationConfig
{
  public static string $guard = 'admin';

  /** config() 键：面板 URL 相对路径，默认 j7p3w8 */
  public static string $panelPathConfigKey = 'jalen-foundation.admin_path';

  /** 站点设置单例表名 */
  public static string $siteSettingsTable = 'foundation_site_settings';

  /** 前台会员模型兜底；为空时取 config('auth.providers.users.model') */
  public static string $frontUserModel = '';

  /** @var list<string> 自动发现导航项时允许的宿主命名空间前缀 */
  public static array $discoverNamespacePrefixes = ['App\\Filament\\'];

  /** @var list<string> 自动发现导航项时排除的页面命名空间前缀 */
  public static array $excludedPagePrefixes = ['App\\Filament\\Pages\\Auth\\'];

  public static function isDiscoverableClass(string $class): bool
  {
    foreach (static::$discoverNamespacePrefixes as $prefix) {
      if ($prefix !== '' && str_starts_with($class, $prefix)) {
        return true;
      }
    }

    return false;
  }

  public static function isExcludedPage(string $class): bool
  {
    foreach (static::$excludedPagePrefixes as $prefix) {
      if ($prefix !== '' && str_starts_with($class, $prefix)) {
        return true;
      }
    }

    return false;
  }

  public static function panelPath(): string
  {
    return trim((string) config(self::$panelPathConfigKey, 'admin'), '/');
  }

  /** @return class-string<\Illuminate\Database\Eloquent\Model>|'' 无可用模型时为空串 */
  public static function frontUserModel(): string
  {
    foreach ([
      config('jalen-foundation.front_user_model'),
      static::$frontUserModel,
      config('auth.providers.users.model'),
    ] as $candidate) {
      if (is_string($candidate) && $candidate !== '' && class_exists($candidate)) {
        return $candidate;
      }
    }

    return '';
  }

  public static function hasFrontUserModel(): bool
  {
    return static::frontUserModel() !== '';
  }

  public static function authUser(): mixed
  {
    return auth(static::$guard)->user();
  }
}
