<?php

declare(strict_types=1);

namespace Jalen\FilamentTheme\Ai\Exceptions;

use RuntimeException;
use Throwable;

/**
 * 通用包 AI 提供商异常：携带稳定错误码与 HTTP 状态，继承 RuntimeException 兼容既有捕获。
 */
final class AiProviderException extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $httpStatus = 502,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $httpStatus, $previous);
    }
}
