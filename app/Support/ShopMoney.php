<?php

namespace App\Support;

use App\Enums\CurrencyCode;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;

final class ShopMoney
{
    public static function code(): string
    {
        if (! SiteKind::is(SiteKind::SHOP)) {
            return 'USD';
        }

        $code = strtoupper(trim((string) (SiteSetting::current()->currency_code ?? '')));

        return preg_match('/^[A-Z]{3}$/', $code) === 1 ? $code : 'CNY';
    }

    public static function symbol(): string
    {
        return match (self::code()) {
            'CNY', 'JPY' => '¥',
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            default => self::code().' ',
        };
    }

    public static function format(float|int|string|null $amount): string
    {
        return self::symbol().number_format((float) $amount, 2);
    }

    /** 0–100 的百分数，例如 6 表示 6%。 */
    public static function taxRate(): float
    {
        $rate = (float) (SiteSetting::current()->tax_rate ?? 0);

        return max(0, min(100, $rate));
    }

    public static function enum(): CurrencyCode
    {
        return CurrencyCode::tryFrom(strtolower(self::code())) ?? CurrencyCode::Cny;
    }
}
