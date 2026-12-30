<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * 领域层向后台 UI 申请跳转地址的防腐端口，禁止领域服务直接依赖 Filament Resource。
 */
interface AdminUrlResolver
{
    public function indexUrl(string $key): ?string;

    public function viewUrl(string $key, mixed $record): ?string;
}
