<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Shop\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** 结算幂等：会话内复用已签发键，缓存原子占位，订单表唯一哈希兜底。 */
final class ShopCheckoutIdempotency
{
    public const SESSION_KEY = 'shop_checkout_idem';

    private const CACHE_TTL_MINUTES = 10;

    private const LOCK_TTL_SECONDS = 30;

    private const WAIT_TRIES = 8;

    private const WAIT_MICROS = 40000;

    public static function issueForCheckout(): string
    {
        $snapshot = self::snapshot();
        $stored = session(self::SESSION_KEY);
        if (is_array($stored)
            && ($stored['snapshot'] ?? '') === $snapshot
            && is_string($stored['key'] ?? null)
            && $stored['key'] !== ''
        ) {
            return $stored['key'];
        }

        $key = Str::random(40);
        session([self::SESSION_KEY => ['snapshot' => $snapshot, 'key' => $key]]);

        return $key;
    }

    /** 请求未带键时，用当前购物车快照派生稳定键，避免空键绕过占位。 */
    public static function fallbackKey(): string
    {
        return 'c'.self::snapshot();
    }

    public static function hash(string $key): string
    {
        return hash('sha256', trim($key));
    }

    public static function findPlaced(string $key): ?Order
    {
        $key = trim($key);
        if ($key === '') {
            return null;
        }

        $hash = self::hash($key);
        $cached = Cache::get(self::cacheKey($hash));
        if (is_string($cached) && $cached !== '' && $cached !== 'pending') {
            $byNumber = Order::query()
                ->with(['orderItems.product', 'customer', 'address', 'traces'])
                ->where('number', $cached)
                ->first();
            if ($byNumber) {
                return $byNumber;
            }
        }

        return Order::query()
            ->with(['orderItems.product', 'customer', 'address', 'traces'])
            ->where('idempotency_key', $hash)
            ->first();
    }

    public static function claim(string $hash): bool
    {
        return Cache::add(self::lockKey($hash), 1, self::LOCK_TTL_SECONDS);
    }

    public static function waitForPlaced(string $key): ?Order
    {
        for ($i = 0; $i < self::WAIT_TRIES; $i++) {
            $found = self::findPlaced($key);
            if ($found) {
                return $found;
            }
            usleep(self::WAIT_MICROS);
        }

        return self::findPlaced($key);
    }

    public static function remember(string $hash, string $orderNumber): void
    {
        Cache::put(self::cacheKey($hash), $orderNumber, now()->addMinutes(self::CACHE_TTL_MINUTES));
        Cache::forget(self::lockKey($hash));
        session()->forget(self::SESSION_KEY);
    }

    public static function release(string $hash): void
    {
        Cache::forget(self::lockKey($hash));
    }

    public static function busy(): never
    {
        throw ValidationException::withMessages([
            'cart' => __('front.shop.order_busy'),
        ]);
    }

    private static function snapshot(): string
    {
        $memberId = ShopMember::id();
        if ($memberId) {
            $who = (string) $memberId;
        } else {
            $token = session('shop_guest_token');
            if (! is_string($token) || $token === '') {
                $token = Str::random(40);
                session(['shop_guest_token' => $token]);
            }
            $who = 'guest:'.$token;
        }
        $cart = ShopCart::raw();
        ksort($cart);

        return hash('sha256', $who.'|'.json_encode($cart, JSON_UNESCAPED_UNICODE));
    }

    private static function cacheKey(string $hash): string
    {
        return 'shop:checkout:idem:'.$hash;
    }

    private static function lockKey(string $hash): string
    {
        return 'shop:checkout:lock:'.$hash;
    }
}
