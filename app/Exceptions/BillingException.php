<?php

declare(strict_types=1);

namespace App\Exceptions;

final class BillingException extends DomainException
{
    public function __construct(string $errorCode, int $httpStatus = 503, ?string $message = null)
    {
        parent::__construct(
            errorCode: $errorCode,
            httpStatus: $httpStatus,
            message: $message ?? $errorCode,
        );
    }
}
