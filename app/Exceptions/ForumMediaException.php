<?php

declare(strict_types=1);

namespace App\Exceptions;

final class ForumMediaException extends DomainException
{
    public function __construct(string $errorCode, int $httpStatus = 500, ?string $message = null)
    {
        parent::__construct(
            errorCode: $errorCode,
            httpStatus: $httpStatus,
            message: $message ?? $errorCode,
        );
    }
}
