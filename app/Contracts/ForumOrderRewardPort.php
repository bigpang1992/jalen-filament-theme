<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * 电商订单退款/取消/完成时驱动论坛积分与经验账本的防腐端口。
 * 调用方须处于已锁定订单的数据库事务内。
 */
interface ForumOrderRewardPort
{
    public function expPerYuan(): int;

    public function hasRedeemedCredits(int $orderId, int $customerId): bool;

    public function refundCredits(int $customerId, int $credits, int $orderId, ?int $itemId = null): void;

    public function clawbackOrderExp(int $orderId, int $desiredExp, string $sourceKey): void;
}
