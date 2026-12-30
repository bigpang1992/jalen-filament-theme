<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Contracts\Shop\WalletLedgerPort;
use App\Models\Forum\ForumThreadPurchase;

/**
 * 作者分成：通过 WalletLedgerPort 与电商钱包及欠款账本交互，禁止直接锁改 customers 表。
 */
final class ForumAuthorIncome
{
    public const INCOME = 'forum_income';

    public const CLAWBACK = 'forum_income_clawback';

    public static function pay(ForumThreadPurchase $purchase): void
    {
        app(WalletLedgerPort::class)->creditAuthorIncome(
            (int) $purchase->author_id,
            (float) $purchase->author_share,
            $purchase->order_id ? (int) $purchase->order_id : null,
        );
    }

    public static function clawback(ForumThreadPurchase $purchase): void
    {
        app(WalletLedgerPort::class)->clawbackAuthorIncome(
            (int) $purchase->author_id,
            (float) $purchase->author_share,
            $purchase->order_id ? (int) $purchase->order_id : null,
        );
    }

    public static function debt(int $authorId): float
    {
        return app(WalletLedgerPort::class)->authorIncomeDebt($authorId);
    }
}
