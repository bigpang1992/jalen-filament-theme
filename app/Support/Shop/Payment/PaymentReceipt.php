<?php

declare(strict_types=1);

namespace App\Support\Shop\Payment;

use App\Models\Shop\ShopPaymentIntent;

final readonly class PaymentReceipt
{
    /** @var list<string> ISO-4217 zero-decimal currencies (Stripe expects whole units, not ×100). */
    private const ZERO_DECIMAL_CURRENCIES = [
        'BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA',
        'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF',
    ];

    public function __construct(
        public string $reference,
        public string $transactionId,
        public int $amountCents,
        public string $currency,
    ) {}

    public static function forIntent(ShopPaymentIntent $intent, string $transactionId): self
    {
        $currency = strtoupper((string) $intent->currency);

        return new self(
            (string) $intent->reference,
            $transactionId,
            self::minorUnits($intent->amount, $currency),
            $currency,
        );
    }

    public static function minorUnits(float|int|string|null $amount, string $currency): int
    {
        if (self::isZeroDecimal($currency)) {
            return (int) round((float) $amount);
        }

        return (int) round((float) $amount * 100);
    }

    public static function isZeroDecimal(string $currency): bool
    {
        return in_array(strtoupper(trim($currency)), self::ZERO_DECIMAL_CURRENCIES, true);
    }

    public static function cents(float|int|string|null $amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
