<?php

namespace Jalen\FilamentTheme\Ai\Support;

use RuntimeException;

/**
 * Base URL 由后台管理员填写，服务端会带着 API Key 去请求：
 * 生产默认只允许 https 且解析结果不能落在内网 / 保留网段，防 SSRF 打内网与云元数据。
 * 本地联调 Ollama 等可用 jalen-ai.allow_private_hosts=true。
 */
final class AiEndpointGuard
{
  public static function violation(string $url): ?string
  {
    $parts = parse_url(trim($url));
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));

    if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
      return __('jalen-filament-theme::foundation.ai.errors.endpoint_invalid');
    }

    if ($scheme !== 'https' && self::flag('require_https')) {
      return __('jalen-filament-theme::foundation.ai.errors.endpoint_https');
    }

    if (self::flag('allow_private_hosts', invert: true)) {
      return null;
    }

    if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.internal')) {
      return __('jalen-filament-theme::foundation.ai.errors.endpoint_private');
    }

    foreach (self::resolve($host) as $ip) {
      if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        return __('jalen-filament-theme::foundation.ai.errors.endpoint_private');
      }
    }

    return null;
  }

  public static function assertAllowed(string $url): void
  {
    $violation = self::violation($url);

    if ($violation !== null) {
      throw new RuntimeException($violation);
    }
  }

  /** null = production 下取严格值 */
  private static function flag(string $key, bool $invert = false): bool
  {
    $configured = config('jalen-ai.'.$key);

    if ($configured === null || $configured === '') {
      $strict = app()->environment('production');

      return $invert ? ! $strict : $strict;
    }

    return filter_var($configured, FILTER_VALIDATE_BOOL);
  }

  /** @return list<string> */
  private static function resolve(string $host): array
  {
    if (filter_var($host, FILTER_VALIDATE_IP)) {
      return [$host];
    }

    $ips = gethostbynamel($host) ?: [];

    foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $record) {
      if (isset($record['ipv6'])) {
        $ips[] = (string) $record['ipv6'];
      }
    }

    return $ips;
  }
}
