<?php

declare(strict_types=1);

namespace App\Support\Shop\Payment;

use App\Exceptions\DomainException;

final class PaymentException extends DomainException
{
    public function __construct(
        public readonly string $reason,
        public readonly int $status = 400,
        public readonly bool $ignored = false,
    ) {
        parent::__construct(
            errorCode: $reason,
            httpStatus: $status,
            message: $reason,
            context: ['ignored' => $ignored],
        );
    }

    public static function ignored(string $reason): self
    {
        return new self($reason, 200, true);
    }
}
