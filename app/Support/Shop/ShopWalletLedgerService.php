<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Contracts\Shop\WalletLedgerPort;
use App\Models\Shop\Customer;
use App\Support\ShopWallet;
use App\Support\TableExists;
use Illuminate\Support\Facades\DB;

final class ShopWalletLedgerService implements WalletLedgerPort
{
    public const INCOME = 'forum_income';

    public const CLAWBACK = 'forum_income_clawback';

    public function creditAuthorIncome(int $authorId, float $share, ?int $orderId = null): void
    {
        $share = round($share, 2);
        if ($share <= 0) {
            return;
        }
        $author = Customer::query()->whereKey($authorId)->lockForUpdate()->first();
        if (! $author) {
            return;
        }

        $debt = $this->lockedAuthorDebt($authorId);
        $offset = min($debt, $share);
        if ($offset > 0) {
            $this->writeAuthorDebt($authorId, round($debt - $offset, 2));
        }
        ShopWallet::add($author, round($share - $offset, 2), self::INCOME, $orderId);
    }

    public function clawbackAuthorIncome(int $authorId, float $share, ?int $orderId = null): void
    {
        $share = round($share, 2);
        if ($share <= 0) {
            return;
        }
        $author = Customer::query()->whereKey($authorId)->lockForUpdate()->first();
        if (! $author) {
            return;
        }

        $shortfall = round(max(0, $share - max(0, (float) $author->balance)), 2);
        if ($shortfall > 0) {
            $this->writeAuthorDebt($authorId, round($this->lockedAuthorDebt($authorId) + $shortfall, 2));
        }
        ShopWallet::add($author, -$share, self::CLAWBACK, $orderId, false);
    }

    public function authorIncomeDebt(int $authorId): float
    {
        if (! TableExists::has('forum_author_accounts')) {
            return 0.0;
        }

        return round((float) (DB::table('forum_author_accounts')->where('customer_id', $authorId)->value('income_debt') ?? 0), 2);
    }

    private function lockedAuthorDebt(int $authorId): float
    {
        if (! TableExists::has('forum_author_accounts')) {
            return 0.0;
        }

        return round((float) (DB::table('forum_author_accounts')->where('customer_id', $authorId)->lockForUpdate()->value('income_debt') ?? 0), 2);
    }

    private function writeAuthorDebt(int $authorId, float $debt): void
    {
        if (! TableExists::has('forum_author_accounts')) {
            return;
        }
        $now = now();
        DB::table('forum_author_accounts')->upsert(
            [[
                'customer_id' => $authorId,
                'income_debt' => $debt,
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['customer_id'],
            ['income_debt', 'updated_at'],
        );
    }
}
