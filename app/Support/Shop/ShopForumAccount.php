<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Models\Shop\Customer;
use App\Support\ShopCart;
use Illuminate\Support\Facades\DB;

final class ShopForumAccount
{
    public const MAX_ADDRESSES = 20;

    public static function forgetSession(): void
    {
        ShopCart::clear();
        session()->forget(['shop_last_order', 'shop_delivery']);
    }

    /** @param  array<string, mixed>  $data */
    public static function addAddress(Customer $member, array $data): bool
    {
        return DB::transaction(function () use ($member, $data): bool {
            Customer::query()->whereKey($member->id)->lockForUpdate()->value('id');
            if ($member->shopAddresses()->lockForUpdate()->count() >= self::MAX_ADDRESSES) {
                return false;
            }
            $default = (bool) ($data['is_default'] ?? false);
            if ($default) {
                $member->shopAddresses()->update(['is_default' => false]);
            }
            $member->shopAddresses()->create([...$data, 'is_default' => $default]);

            return true;
        });
    }
}
