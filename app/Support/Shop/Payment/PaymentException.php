<?php

declare(strict_types=1);

namespace App\Support\Shop\Payment;

use RuntimeException;

final class PaymentException extends RuntimeException
{
    public function __construct(
        public readonly string $reason,
        public readonly int $status = 400,
        public readonly bool $ignored = false,
    ) {
        parent::__construct($reason);
    }

    public static function ignored(string $reason): self
    {
        return new self($reason, 200, true);
    }
}
