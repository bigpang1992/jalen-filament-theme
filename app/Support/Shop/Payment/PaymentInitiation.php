<?php

declare(strict_types=1);

namespace App\Support\Shop\Payment;

final readonly class PaymentInitiation
{
    public function __construct(
        public ?PaymentReceipt $receipt = null,
        public ?string $redirectUrl = null,
    ) {}
}
