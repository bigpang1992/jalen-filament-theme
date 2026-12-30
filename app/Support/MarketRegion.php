<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

/**
 * 市场区域与海外合规辅助（默认值读 config/market.php，可通过 Pennant 灰度覆盖）。
 */
final class MarketRegion
{
    public const OVERSEAS = 'overseas';

    public const GLOBAL = 'global';

    public const CN = 'cn';

    public static function current(): string
    {
        $region = strtolower(trim((string) config('market.region', self::OVERSEAS)));

        return in_array($region, [self::OVERSEAS, self::GLOBAL, self::CN], true)
            ? $region
            : self::OVERSEAS;
    }

    public static function isOverseas(): bool
    {
        return in_array(self::current(), [self::OVERSEAS, self::GLOBAL], true);
    }

    public static function isRealtimeEnabled(): bool
    {
        $driver = strtolower(trim((string) config('broadcasting.default', 'log')));

        return in_array($driver, ['reverb', 'pusher', 'ably'], true);
    }

    public static function cookieConsentEnabled(): bool
    {
        $configured = config('market.cookie_consent.enabled');
        if (is_bool($configured)) {
            return $configured;
        }

        return self::isOverseas();
    }

    public static function cookieName(): string
    {
        return (string) config('market.cookie_consent.cookie_name', 'jalen_cookie_consent');
    }

    public static function cookieMinutes(): int
    {
        return max(1, (int) config('market.cookie_consent.cookie_minutes', 60 * 24 * 180));
    }

    public static function consentChoice(Request $request): ?string
    {
        $value = $request->cookie(self::cookieName());

        return in_array($value, ['accepted', 'essential'], true) ? $value : null;
    }

    public static function shouldShowConsentBanner(Request $request): bool
    {
        return self::cookieConsentEnabled() && self::consentChoice($request) === null;
    }
}
