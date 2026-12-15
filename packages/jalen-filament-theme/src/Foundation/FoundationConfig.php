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

  /** @var class-string<\Illuminate\Database\Eloquent\Model> 前台会员模型（users 表） */
  public static string $frontUserModel = \App\Models\User::class;

  public static function panelPath(): string
  {
    return trim((string) config(self::$panelPathConfigKey, 'admin'), '/');
  }

  /** @return class-string<\Illuminate\Database\Eloquent\Model> */
  public static function frontUserModel(): string
  {
    $configured = config('jalen-foundation.front_user_model');

    if (is_string($configured) && $configured !== '' && class_exists($configured)) {
      return $configured;
    }

    return static::$frontUserModel;
  }

  public static function authUser(): mixed
  {
    return auth(static::$guard)->user();
  }
}