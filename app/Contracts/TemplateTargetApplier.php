<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * 行业模板落地端口：各业务域自行实现写入逻辑，避免 TemplateApplier 变成跨多域神级类。
 */
interface TemplateTargetApplier
{
    public function supports(string $siteKind): bool;

    public function apply(string $slug): void;
}
