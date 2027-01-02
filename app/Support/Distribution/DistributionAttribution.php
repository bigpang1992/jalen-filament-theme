<?php

declare(strict_types=1);

namespace App\Support\Distribution;

use App\Models\Shop\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * 推广链接归因（?ref=CODE）：支持首推/末推策略与 Cookie 归因窗口。
 */
final class DistributionAttribution
{
    public const COOKIE_NAME = 'dist_ref';

    public const SESSION_KEY = 'dist_ref_code';

    public static function capture(Request $request): void
    {
        if (! DistributionSettings::isEnabled()) {
            return;
        }

        $raw = strtoupper(trim((string) $request->query('ref', '')));
        if ($raw === '' || ! preg_match('/^[A-Z0-9]{4,16}$/', $raw)) {
            return;
        }

        $settings = DistributionSettings::current();
        $existing = self::currentCode($request);
        if ($settings->attribution_mode === 'first' && $existing !== null) {
            return;
        }

        $referrerId = Customer::query()->where('invite_code', $raw)->value('id');
        if ($referrerId === null) {
            return;
        }

        if ($request->hasSession()) {
            $request->session()->put(self::SESSION_KEY, $raw);
        }
        DistributionClickTracker::record((int) $referrerId);
        Cookie::queue(
            self::COOKIE_NAME,
            $raw,
            max(1, (int) $settings->cookie_days) * 24 * 60,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax',
        );
    }

    public static function currentCode(?Request $request = null): ?string
    {
        $request ??= request();
        $fromSession = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;
        $code = strtoupper(trim((string) ($fromSession ?? $request->cookie(self::COOKIE_NAME, ''))));

        return $code !== '' ? $code : null;
    }

    public static function resolveReferrerId(?string $explicitCode = null): ?int
    {
        $code = strtoupper(trim((string) ($explicitCode ?: self::currentCode())));
        if ($code === '') {
            return null;
        }

        $id = Customer::query()->where('invite_code', $code)->value('id');

        return $id !== null ? (int) $id : null;
    }
}
