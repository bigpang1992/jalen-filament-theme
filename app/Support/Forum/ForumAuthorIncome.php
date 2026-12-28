<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Models\Forum\ForumThreadPurchase;
use App\Models\Shop\Customer;
use App\Support\ShopWallet;

/**
 * 作者分成。退款时余额不足的部分记为欠款，从后续分成中抵扣。
 */
final class ForumAuthorIncome
{
    public const INCOME = 'forum_income';

    public const CLAWBACK = 'forum_income_clawback';

    public static function pay(ForumThreadPurchase $purchase): void
    {
        $share = round((float) $purchase->author_share, 2);
        if ($share <= 0) {
            return;
        }
        $author = Customer::query()->whereKey($purchase->author_id)->lockForUpdate()->first();
        if (! $author) {
            return;
        }

        $debt = (float) $author->forum_income_debt;
        $offset = min($debt, $share);
        if ($offset > 0) {
            $author->forceFill(['forum_income_debt' => round($debt - $offset, 2)])->save();
        }
        ShopWallet::add($author, round($share - $offset, 2), self::INCOME, $purchase->order_id ? (int) $purchase->order_id : null);
    }

    public static function clawback(ForumThreadPurchase $purchase): void
    {
        $share = round((float) $purchase->author_share, 2);
        if ($share <= 0) {
            return;
        }
        $author = Customer::query()->whereKey($purchase->author_id)->lockForUpdate()->first();
        if (! $author) {
            return;
        }

        $shortfall = round(max(0, $share - max(0, (float) $author->balance)), 2);
        if ($shortfall > 0) {
            $author->forceFill(['forum_income_debt' => round((float) $author->forum_income_debt + $shortfall, 2)])->save();
        }
        ShopWallet::add($author, -$share, self::CLAWBACK, $purchase->order_id ? (int) $purchase->order_id : null, false);
    }

    public static function debt(int $authorId): float
    {
        return (float) Customer::query()->whereKey($authorId)->value('forum_income_debt');
    }
}
