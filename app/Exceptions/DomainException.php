<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * 全仓统一领域异常基类：携带稳定错误码、HTTP 状态码与脱敏上下文。
 * 继承 RuntimeException 以保证存量 catch (RuntimeException) 向后兼容。
 */
class DomainException extends RuntimeException
{
    /** @param  array<string, mixed>  $context */
    public function __construct(
        public readonly string $errorCode,
        public readonly int $httpStatus = 400,
        ?string $message = null,
        public readonly ?string $langKey = null,
        public readonly array $context = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message ?? $errorCode, $httpStatus, $previous);
    }

    public function userMessage(): string
    {
        if ($this->langKey !== null && $this->langKey !== '') {
            $translated = __($this->langKey);
            if (is_string($translated) && $translated !== $this->langKey) {
                return $translated;
            }
        }

        return $this->getMessage() !== '' ? $this->getMessage() : $this->errorCode;
    }

    public function shouldReport(): bool
    {
        return $this->httpStatus >= 500;
    }
}
