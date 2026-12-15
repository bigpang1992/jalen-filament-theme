<?php

namespace Jalen\FilamentTheme\Foundation\Support;

use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;

final class AdminLocale
{
  public const DEFAULT = 'zh_CN';

  public const OPTIONS = [
    'zh_CN' => '简体中文',
    'en' => 'English',
    'zh_TW' => '繁體中文',
  ];

  /** @return list<string> */
  public static function codes(): array
  {
    return array_keys(self::OPTIONS);
  }

  public static function isSupported(?string $locale): bool
  {
    return is_string($locale) && array_key_exists($locale, self::OPTIONS);
  }

  public static function normalize(?string $locale): string
  {
    return self::isSupported($locale) ? (string) $locale : self::DEFAULT;
  }

  public static function resolve(?AdminUser $user = null): string
  {
    $user ??= FoundationConfig::authUser();

    if ($user instanceof AdminUser) {
      return self::normalize($user->locale);
    }

    return self::DEFAULT;
  }
}