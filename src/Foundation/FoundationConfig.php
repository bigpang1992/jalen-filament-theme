<?php

namespace Jalen\FilamentTheme\Foundation;

/**
 * 后台 Foundation 模块运行时配置（接入方在 Panel 注册前可改静态属性）。
 */
final class FoundationConfig
{
  public static string $guard = 'admin';

  /** config() 键：面板 URL 相对路径，默认 admin */
  public static string $panelPathConfigKey = 'jalen-foundation.admin_path';

  /** 站点设置单例表名 */
  public static string $siteSettingsTable = 'foundation_site_settings';

  public static function panelPath(): string
  {
    return trim((string) config(self::$panelPathConfigKey, 'admin'), '/');
  }

  public static function authUser(): mixed
  {
    return auth(static::$guard)->user();
  }
}