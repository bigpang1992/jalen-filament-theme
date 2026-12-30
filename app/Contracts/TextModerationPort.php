<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * 通用文本敏感词审查端口。
 */
interface TextModerationPort
{
    /** @return array{text: string, review: bool} */
    public function apply(string $text): array;
}
