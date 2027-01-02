<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Models\Shop\Customer;
use App\Models\Shop\ShopCustomerGroup;
use App\Support\Distribution\DistributionHooks;
use App\Support\ShopCouponBook;
use App\Support\ShopPasswordReset;
use App\Support\TableExists;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\RateLimiter;

/** 商城与论坛商城共用的会员注册和游客认领。 */
final class ShopRegistration
{
    private const CLAIM_COOLDOWN = 60;

    public static function find(string $email): ?Customer
    {
        return Customer::query()->where('email', $email)->first();
    }

    /** 游客记录只能由邮箱持有人通过邮件链接设置密码后认领。 */
    public static function requestGuestClaim(Customer $guest): void
    {
        $key = 'shop-guest-claim:'.$guest->id;
        if (RateLimiter::tooManyAttempts($key, 1)) {
            return;
        }
        RateLimiter::hit($key, self::CLAIM_COOLDOWN);
        ShopPasswordReset::sendLink((string) $guest->email);
    }

    /** @param  array<string, mixed>  $data */
    public static function create(array $data): Customer
    {
        $parentId = filled($data['invite_code'] ?? null)
            ? Customer::query()->where('invite_code', strtoupper((string) $data['invite_code']))->value('id')
            : null;

        $customer = Customer::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
        ]);
        self::assignDefaultGroup($customer);
        DistributionHooks::afterCustomerRegistered($customer, $parentId ? (int) $parentId : null);

        return $customer->fresh() ?? $customer;
    }

    /** @param  array<string, mixed>  $data */
    public static function tryCreate(array $data): ?Customer
    {
        try {
            return self::create($data);
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }

    public static function completeGuestClaim(Customer $customer): void
    {
        self::assignDefaultGroup($customer);
        ShopCouponBook::giftOnRegister($customer);
    }

    private static function assignDefaultGroup(Customer $customer): void
    {
        if (filled($customer->customer_group_id) || ! TableExists::has('shop_customer_groups')) {
            return;
        }
        $groupId = ShopCustomerGroup::query()->where('is_default', true)->where('is_active', true)->value('id');
        if ($groupId) {
            $customer->forceFill(['customer_group_id' => $groupId])->save();
        }
    }
}
