<?php

namespace Jalen\FilamentTheme\Foundation\Support;

use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;

final class AdminLocale
{
  public const DEFAULT = 'zh_CN';

  public const SESSION_KEY = 'jalen_admin_locale';

  /** 全量语言（菜单 i18n 字段等）；切换器仅用 SWITCHABLE。 */
  public const OPTIONS = [
    'zh_CN' => '简体中文',
    'en' => 'English',
    'zh_TW' => '繁體中文',
  ];

  /** @var array<string, string> 后台 UI 可切换语言 */
  public const SWITCHABLE = [
    'zh_CN' => '中文',
    'en' => 'EN',
  ];

  /** @return list<string> */
  public static function codes(): array
  {
    return array_keys(self::OPTIONS);
  }

  /** @return list<string> */
  public static function switchableCodes(): array
  {
    return array_keys(self::SWITCHABLE);
  }

  public static function isSupported(?string $locale): bool
  {
    return is_string($locale) && array_key_exists($locale, self::OPTIONS);
  }

  public static function isSwitchable(?string $locale): bool
  {
    return is_string($locale) && array_key_exists($locale, self::SWITCHABLE);
  }

  public static function normalize(?string $locale): string
  {
    return self::isSupported($locale) ? (string) $locale : self::DEFAULT;
  }

  public static function normalizeSwitchable(?string $locale): string
  {
    return self::isSwitchable($locale) ? (string) $locale : self::DEFAULT;
  }

  public static function resolve(?AdminUser $user = null): string
  {
    if (session()->isStarted()) {
      $sessionLocale = session()->get(self::SESSION_KEY);

      if (self::isSwitchable($sessionLocale)) {
        return (string) $sessionLocale;
      }
    }

    $user ??= FoundationConfig::authUser();

    if ($user instanceof AdminUser && self::isSwitchable($user->locale)) {
      return (string) $user->locale;
    }

    $appLocale = (string) config('app.locale', self::DEFAULT);

    return self::normalizeSwitchable($appLocale);
  }

  public static function apply(?AdminUser $user = null): string
  {
    $locale = self::resolve($user);
    app()->setLocale($locale);

    return $locale;
  }

  public static function persist(string $locale, ?AdminUser $user = null): string
  {
    $locale = self::normalizeSwitchable($locale);

    if (session()->isStarted()) {
      session()->put(self::SESSION_KEY, $locale);
    }

    $user ??= FoundationConfig::authUser();

    if ($user instanceof AdminUser && $user->locale !== $locale) {
      $user->forceFill(['locale' => $locale])->save();
    }

    app()->setLocale($locale);

    return $locale;
  }

  public static function label(string $locale): string
  {
    return self::SWITCHABLE[$locale]
      ?? self::OPTIONS[$locale]
      ?? $locale;
  }

  public static function nativeName(string $locale): string
  {
    return self::OPTIONS[$locale] ?? $locale;
  }

  public static function switchUrl(string $locale): string
  {
    $locale = self::normalizeSwitchable($locale);
    $panel = filament()->getCurrentOrDefaultPanel();

    if ($panel === null) {
      return url('/'.FoundationConfig::panelPath().'/locale/'.$locale);
    }

    return $panel->route('jalen.locale.switch', ['locale' => $locale]);
  }
}
