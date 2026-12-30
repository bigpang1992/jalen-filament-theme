<?php

declare(strict_types=1);

namespace App\Contracts\Shop;

/**
 * 电商钱包与作者分成账本防腐端口：防止论坛域直接锁改 customers 表或直调 ShopWallet。
 */
interface WalletLedgerPort
{
    public function creditAuthorIncome(int $authorId, float $share, ?int $orderId = null): void;

    public function clawbackAuthorIncome(int $authorId, float $share, ?int $orderId = null): void;

    public function authorIncomeDebt(int $authorId): float;
}
