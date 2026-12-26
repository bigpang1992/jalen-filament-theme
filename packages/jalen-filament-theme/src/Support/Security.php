<?php

namespace Jalen\FilamentTheme\Support;

use Illuminate\Http\Request;

/**
 * 安全相关工具：客户端 IP 解析、标识脱敏、日志上下文组装。
 */
class Security
{
    public static function clientIp(Request $request): string
    {
        $peer = (string) $request->server('REMOTE_ADDR', '');

        if ($peer === '') {
            return '0.0.0.0';
        }

        if (! self::isPrivateIp($peer)) {
            return $peer;
        }

        $forwarded = (string) $request->headers->get('X-Forwarded-For', '');

        if ($forwarded === '') {
            return $peer;
        }

        $candidates = array_map('trim', explode(',', $forwarded));
        $client = $candidates[0] ?? '';

        return filter_var($client, FILTER_VALIDATE_IP) !== false ? $client : $peer;
    }

    public static function isPrivateIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return true;
        }

        return str_starts_with($ip, '127.');
    }

    /**
     * @param  array<int, string>  $allowed
     */
    public static function ipAllowed(string $ip, array $allowed): bool
    {
        if ($allowed === []) {
            return true;
        }

        foreach ($allowed as $rule) {
            if ($rule === $ip) {
                return true;
            }

            if (str_contains($rule, '/') && self::ipInCidr($ip, $rule)) {
                return true;
            }
        }

        return false;
    }

    public static function ipInCidr(string $ip, string $cidr): bool
    {
        [$subnet, $bits] = array_pad(explode('/', $cidr, 2), 2, null);

        if ($bits === null || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false
            || filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            return false;
        }

        $bits = (int) $bits;

        if ($bits < 0 || $bits > 32) {
            return false;
        }

        $mask = $bits === 0 ? 0 : (-1 << (32 - $bits));

        return (ip2long($ip) & $mask) === (ip2long($subnet) & $mask);
    }

    public static function maskEmail(string $email): string
    {
        $at = strpos($email, '@');

        if ($at === false) {
            if (mb_strlen($email) <= 2) {
                return str_repeat('*', max(2, mb_strlen($email)));
            }

            return mb_substr($email, 0, 2).str_repeat('*', max(2, mb_strlen($email) - 2));
        }

        if ($at === 0) {
            return '***';
        }

        $name = substr($email, 0, $at);
        $domain = substr($email, $at + 1);
        $visible = mb_substr($name, 0, 2);

        return $visible.str_repeat('*', max(2, mb_strlen($name) - 2)).'@'.$domain;
    }

    public static function uaFamily(Request $request): string
    {
        $ua = strtolower((string) $request->userAgent());

        return match (true) {
            $ua === '' => 'none',
            str_contains($ua, 'curl') || str_contains($ua, 'wget') => 'cli',
            str_contains($ua, 'bot') || str_contains($ua, 'spider') || str_contains($ua, 'crawl') => 'bot',
            str_contains($ua, 'edg') => 'edge',
            str_contains($ua, 'chrome') => 'chrome',
            str_contains($ua, 'safari') => 'safari',
            str_contains($ua, 'firefox') => 'firefox',
            default => 'other',
        };
    }

    public static function adminPathPrefix(): string
    {
        return trim((string) config('jalen-foundation.admin_path', 'j7p3w8'), '/');
    }
}
