<?php

declare(strict_types=1);

namespace App\Support\Mobile;

use Illuminate\Http\Request;

/** 只决定前台用哪套模板，不参与鉴权或业务判断。 */
final class FrontDevice
{
    public const MOBILE = 'mobile';

    public const DESKTOP = 'desktop';

    public const AUTO = 'auto';

    public const MODES = [self::MOBILE, self::DESKTOP, self::AUTO];

    private const ATTRIBUTE = 'front.device';

    public static function enabled(): bool
    {
        return (bool) config('front-mobile.enabled', true);
    }

    public static function detect(Request $request): string
    {
        $mode = self::resolve($request);
        $request->attributes->set(self::ATTRIBUTE, $mode);

        return $mode;
    }

    public static function isMobile(?Request $request = null): bool
    {
        $request ??= request();

        return $request->attributes->get(self::ATTRIBUTE) === self::MOBILE;
    }

    public static function isActive(?Request $request = null): bool
    {
        $request ??= request();

        return self::enabled() && $request->attributes->has(self::ATTRIBUTE);
    }

    public static function preference(Request $request): ?string
    {
        $value = $request->cookie(self::cookieName());

        return in_array($value, [self::MOBILE, self::DESKTOP], true) ? $value : null;
    }

    public static function cookieName(): string
    {
        return (string) config('front-mobile.cookie', 'jalen_front_view');
    }

    public static function isPhone(Request $request): bool
    {
        $hint = trim((string) $request->headers->get('Sec-CH-UA-Mobile', ''));
        if ($hint === '?1') {
            return true;
        }
        if ($hint === '?0') {
            return false;
        }

        $agent = substr((string) $request->userAgent(), 0, 512);

        return $agent !== '' && preg_match((string) config('front-mobile.user_agent'), $agent) === 1;
    }

    /** 只接受站内相对路径，其余一律回到首页。 */
    public static function safeReturn(mixed $target, string $fallback = '/'): string
    {
        if (! is_string($target) || $target === '' || strlen($target) > 2048) {
            return $fallback;
        }

        $decoded = rawurldecode($target);
        foreach ([$target, $decoded] as $candidate) {
            if (! str_starts_with($candidate, '/') || str_starts_with($candidate, '//')) {
                return $fallback;
            }
            if (str_contains($candidate, '\\') || preg_match('/[\x00-\x1F\x7F]/', $candidate) === 1) {
                return $fallback;
            }
        }

        $parts = parse_url($target);
        if (! is_array($parts) || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user'])) {
            return $fallback;
        }

        return $target;
    }

    public static function currentPath(Request $request): string
    {
        $query = $request->getQueryString();

        return '/'.ltrim($request->getPathInfo(), '/').($query !== null && $query !== '' ? '?'.$query : '');
    }

    private static function resolve(Request $request): string
    {
        if (! self::enabled()) {
            return self::DESKTOP;
        }

        return self::preference($request) ?? (self::isPhone($request) ? self::MOBILE : self::DESKTOP);
    }
}
