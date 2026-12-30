<?php

declare(strict_types=1);

namespace Jalen\FilamentTheme\Ai\Support;

use Jalen\FilamentTheme\Ai\Exceptions\AiProviderException;
use Jalen\FilamentTheme\Support\Security;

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

        // 拦截十进制/十六进制/八进制整数 IP 写法（如 2130706433 / 0x7f000001）。
        if (preg_match('/^(?:0x[0-9a-f]+|\d+)$/i', $host) === 1 || preg_match('/^0\d+\./', $host) === 1) {
            return __('jalen-filament-theme::foundation.ai.errors.endpoint_private');
        }

        $ips = self::resolve($host);
        if ($ips === []) {
            return __('jalen-filament-theme::foundation.ai.errors.endpoint_private');
        }

        foreach ($ips as $ip) {
            if (Security::isPrivateIp($ip)) {
                return __('jalen-filament-theme::foundation.ai.errors.endpoint_private');
            }
        }

        return null;
    }

    public static function assertAllowed(string $url): void
    {
        $violation = self::violation($url);

        if ($violation !== null) {
            throw new AiProviderException('ai_endpoint_blocked', $violation, 400);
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

        $ips = @gethostbynamel($host) ?: [];

        foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $record) {
            if (isset($record['ipv6'])) {
                $ips[] = (string) $record['ipv6'];
            }
        }

        return $ips;
    }
}
