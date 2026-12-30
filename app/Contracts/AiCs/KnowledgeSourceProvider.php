<?php

declare(strict_types=1);

namespace App\Contracts\AiCs;

/**
 * AI 客服知识库来源适配器契约：各业务域自行产出可检索文档块，禁止 AiCs 直扫其他域表。
 */
interface KnowledgeSourceProvider
{
    /**
     * @return list<array{type: string, id: int, heading: string, body: string}>
     */
    public function collect(string $locale): array;
}
