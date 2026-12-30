<?php

declare(strict_types=1);

namespace App\Exceptions;

final class AiCsDocumentException extends DomainException
{
    public function __construct(string $errorCode, int $httpStatus = 422)
    {
        parent::__construct(
            errorCode: $errorCode,
            httpStatus: $httpStatus,
            message: $errorCode,
        );
    }
}
