<?php

declare(strict_types=1);

namespace App\Support\Shop\Payment;

use App\Models\Shop\ShopPaymentIntent;

final readonly class PaymentReceipt
{
    public function __construct(
        public string $reference,
        public string $transactionId,
        public int $amountCents,
        public string $currency,
    ) {}

    public static function forIntent(ShopPaymentIntent $intent, string $transactionId): self
    {
        return new self((string) $intent->reference, $transactionId, self::cents($intent->amount), (string) $intent->currency);
    }

    public static function cents(float|int|string|null $amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
