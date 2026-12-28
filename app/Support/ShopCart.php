<?php

namespace App\Support;

use App\Enums\ProductKind;
use App\Models\Shop\Product;
use App\Models\Shop\ProductSku;
use App\Models\Shop\ShopSeckill;
use App\Support\Shop\ShopDigital;
use App\Support\Shop\ShopForumCheckout;
use Illuminate\Support\Collection;

final class ShopCart
{
    private const KEY = 'shop_cart';

    /**
     * @return array<string, array{product_id: int, sku_id: int|null, qty: int, seckill_id: int|null, group_id: int|null, selected: bool}>
     */
    public static function raw(): array
    {
        $cart = session(self::KEY, []);
        if (! is_array($cart)) {
            return [];
        }

        $out = [];
        foreach ($cart as $key => $row) {
            if (is_int($row) || is_numeric($row)) {
                $id = (int) $key;
                $qty = (int) $row;
                if ($id > 0 && $qty > 0) {
                    $out['p'.$id] = [
                        'product_id' => $id,
                        'sku_id' => null,
                        'qty' => $qty,
                        'seckill_id' => null,
                        'group_id' => null,
                        'selected' => true,
                    ];
                }
                continue;
            }
            if (! is_array($row)) {
                continue;
            }
            $productId = (int) ($row['product_id'] ?? 0);
            $qty = (int) ($row['qty'] ?? 0);
            if ($productId < 1 || $qty < 1) {
                continue;
            }
            $out[(string) $key] = [
                'product_id' => $productId,
                'sku_id' => isset($row['sku_id']) ? (int) $row['sku_id'] : null,
                'qty' => $qty,
                'seckill_id' => isset($row['seckill_id']) ? (int) $row['seckill_id'] : null,
                'group_id' => isset($row['group_id']) ? (int) $row['group_id'] : null,
                'selected' => array_key_exists('selected', $row) ? (bool) $row['selected'] : true,
            ];
        }

        return $out;
    }

    public static function count(): int
    {
        return array_sum(array_column(self::raw(), 'qty'));
    }

    public static function add(Product $product, int $qty = 1, ?ProductSku $sku = null, ?ShopSeckill $seckill = null, ?int $groupId = null): void
    {
        $qty = max(1, $qty);
        $key = self::lineKey($product->id, $sku?->id, $seckill?->id, $groupId);
        $cart = self::raw();
        $next = ($cart[$key]['qty'] ?? 0) + $qty;
        $stock = self::stockOf($product, $sku, $seckill);
        $backorder = ShopDigital::allowsBackorder($product);
        if ($stock < 1 && ! $backorder) {
            return;
        }
        $limit = $backorder ? 99 : max(0, $stock);
        $cart[$key] = [
            'product_id' => $product->id,
            'sku_id' => $sku?->id,
            'qty' => min($next, $limit),
            'seckill_id' => $seckill?->id,
            'group_id' => $groupId,
            'selected' => true,
        ];
        session([self::KEY => $cart]);
    }

    /**
     * @param  list<string>  $keys
     */
    public static function select(array $keys): void
    {
        $wanted = array_fill_keys($keys, true);
        $cart = self::raw();
        foreach ($cart as $key => $row) {
            $cart[$key]['selected'] = isset($wanted[$key]);
        }
        session([self::KEY => $cart]);
    }

    public static function selectOnly(string $key): void
    {
        self::select([$key]);
    }

    public static function update(string $key, int $qty): void
    {
        $cart = self::raw();
        if ($qty <= 0) {
            unset($cart[$key]);
        } elseif (isset($cart[$key])) {
            $cart[$key]['qty'] = $qty;
        }
        session([self::KEY => $cart]);
    }

    public static function updateByProduct(int $productId, int $qty): void
    {
        foreach (self::raw() as $key => $row) {
            if ((int) $row['product_id'] === $productId) {
                self::update($key, $qty);

                return;
            }
        }
    }

    public static function clear(): void
    {
        session()->forget(self::KEY);
        session()->forget('shop_coupon');
        session()->forget('shop_points');
        session()->forget(ShopForumCheckout::SESSION_KEY);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public static function lines(bool $selectedOnly = false): Collection
    {
        $cart = self::raw();
        if ($cart === []) {
            return collect();
        }

        $query = Product::query()
            ->with(['skus', 'productCategories'])
            ->whereIn('id', array_column($cart, 'product_id'));
        if (AppModules::hasForum()) {
            $query->with('membershipPlan')->where(fn ($inner) => $inner
                ->where('is_visible', true)
                ->orWhere('product_kind', ProductKind::PaidThread->value));
        } else {
            ShopDigital::scopeCatalog($query->where('is_visible', true));
        }
        $products = $query->get()->keyBy('id');

        $lines = collect();
        foreach ($cart as $key => $row) {
            if ($selectedOnly && empty($row['selected'])) {
                continue;
            }
            $product = $products->get($row['product_id']);
            if (! $product) {
                continue;
            }
            $sku = $row['sku_id'] ? $product->skus->firstWhere('id', $row['sku_id']) : null;
            if ($row['sku_id'] && (! $sku || ! $sku->is_visible)) {
                continue;
            }
            $seckill = null;
            if ($row['seckill_id']) {
                $seckill = ShopSeckill::query()->find($row['seckill_id']);
                if (! $seckill || ! $seckill->isLive()) {
                    $seckill = null;
                }
            }
            $stock = self::stockOf($product, $sku, $seckill);
            $qty = ShopDigital::allowsBackorder($product) ? $row['qty'] : min($row['qty'], $stock);
            if (ShopDigital::kindOf($product) === ProductKind::PaidThread) {
                $qty = min($qty, 1);
            }
            if ($qty < 1) {
                continue;
            }
            $price = self::priceOf($product, $sku, $seckill, $row['group_id'] ? true : false);
            $lines->push([
                'key' => $key,
                'product' => $product,
                'sku' => $sku,
                'seckill' => $seckill,
                'group_id' => $row['group_id'],
                'qty' => $qty,
                'price' => $price,
                'line' => round($price * $qty, 2),
                'specs_label' => $sku?->specs_label,
                'selected' => (bool) $row['selected'],
            ]);
        }

        return $lines;
    }

    public static function subtotal(bool $selectedOnly = false): float
    {
        return round((float) self::lines($selectedOnly)->sum('line'), 2);
    }

    public static function shipping(?float $subtotal = null, bool $selectedOnly = false): float
    {
        return ShopFreight::fee($subtotal ?? self::subtotal($selectedOnly));
    }

    /** @param  Collection<int, array<string, mixed>>  $lines */
    public static function shippingFor(Collection $lines, float $subtotal): float
    {
        return ShopFreight::fee(AppModules::hasForum() ? ShopDigital::physicalSubtotal($lines) : $subtotal);
    }

    public static function removeSelected(): void
    {
        $cart = self::raw();
        foreach ($cart as $key => $row) {
            if (! empty($row['selected'])) {
                unset($cart[$key]);
            }
        }
        session([self::KEY => $cart]);
        session()->forget('shop_coupon');
        session()->forget('shop_points');
        session()->forget(ShopForumCheckout::SESSION_KEY);
    }

    public static function lineKey(int $productId, ?int $skuId, ?int $seckillId, ?int $groupId): string
    {
        return 'p'.$productId.':s'.((int) $skuId).':k'.((int) $seckillId).':g'.((int) $groupId);
    }

    public static function stockOf(Product $product, ?ProductSku $sku, ?ShopSeckill $seckill): int
    {
        if ($seckill) {
            return (int) $seckill->qty;
        }
        if ($sku) {
            return (int) $sku->qty;
        }

        return (int) $product->qty;
    }

    public static function priceOf(Product $product, ?ProductSku $sku, ?ShopSeckill $seckill, bool $group): float
    {
        if ($seckill) {
            return (float) $seckill->price;
        }
        if ($group && $product->group_enabled && $product->group_price) {
            return (float) $product->group_price;
        }
        $base = $sku ? (float) $sku->price : (float) $product->price;
        $kind = ShopDigital::kindOf($product);
        if ($kind === ProductKind::PaidThread || $kind === ProductKind::Membership) {
            return $base;
        }
        if (ShopMember::check() && $product->member_price !== null && (float) $product->member_price > 0) {
            $base = min($base, (float) $product->member_price);
        }
        $rate = ShopMember::groupPayRate();
        if ($rate < 1) {
            $base = round($base * $rate, 2);
        }

        return $base;
    }
}
