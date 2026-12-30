<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * 跨模块后台站内信告警端口。
 */
interface AdminAlertPort
{
    public function notifyAdmins(string $permission, string $title, string $body, ?string $url = null): void;
}
