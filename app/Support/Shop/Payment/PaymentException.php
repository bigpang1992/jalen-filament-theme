<?php

declare(strict_types=1);

namespace App\Support\Shop\Payment;

use RuntimeException;

final class PaymentException extends RuntimeException
{
    public function __construct(public readonly string $reason, public readonly int $status = 400)
    {
        parent::__construct($reason);
    }
}
