<?php

namespace Jalen\FilamentTheme\Security;

use Illuminate\Support\Facades\Cache;

/**
 * 后台登录「失败后出验证码」的服务端标记：按 IP 与用户名分别记在缓存里。
 * 只放 session 的话，脚本丢掉 Cookie 就能一直不出验证码。
 */
final class LoginCaptchaGate
{
  public static function enabled(): bool
  {
    return ! (bool) config('captcha.disable', false);
  }

  public static function required(string $ip, string $username = ''): bool
  {
    if (! self::enabled()) {
      return false;
    }

    return Cache::has(self::ipKey($ip))
      || (self::normalize($username) !== '' && Cache::has(self::userKey($username)));
  }

  public static function flag(string $ip, string $username): void
  {
    if (! self::enabled()) {
      return;
    }

    $ttl = now()->addSeconds(self::ttl());

    Cache::put(self::ipKey($ip), true, $ttl);

    if (self::normalize($username) !== '') {
      Cache::put(self::userKey($username), true, $ttl);
    }
  }

  public static function clear(string $ip, string $username): void
  {
    Cache::forget(self::ipKey($ip));
    Cache::forget(self::userKey($username));
  }

  private static function ttl(): int
  {
    return max(60, (int) config('security.limits.login_captcha_ttl', 1800));
  }

  private static function ipKey(string $ip): string
  {
    return 'admin-login-captcha:ip:'.$ip;
  }

  private static function userKey(string $username): string
  {
    return 'admin-login-captcha:user:'.sha1(self::normalize($username));
  }

  private static function normalize(string $username): string
  {
    return strtolower(trim($username));
  }
}
