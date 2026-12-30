<?php

declare(strict_types=1);

namespace App\Exceptions;

final class SocialAuthException extends DomainException
{
    public function __construct(string $errorCode, int $httpStatus = 422, ?string $langKey = null)
    {
        parent::__construct(
            errorCode: $errorCode,
            httpStatus: $httpStatus,
            message: $errorCode,
            langKey: $langKey,
        );
    }
}
