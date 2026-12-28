<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\Product;
use App\Models\Shop\ProductSku;
use App\Models\Shop\ShopSeckill;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class ShopOrderStock
{
    /** @param  iterable<OrderItem>  $items */
    public static function restore(Order $order, iterable $items): void
    {
        $seckill = 0;
        $skus = [];
        $products = [];
        $sales = [];

        foreach ($items as $item) {
            $qty = (int) $item->qty;
            if ($order->seckill_id) {
                $seckill += $qty;
            } elseif ($item->sku_id) {
                $skus[(int) $item->sku_id] = ($skus[(int) $item->sku_id] ?? 0) + $qty;
            } elseif ($item->product_id) {
                $products[(int) $item->product_id] = ($products[(int) $item->product_id] ?? 0) + $qty;
            }
            if ($item->product_id) {
                $sales[(int) $item->product_id] = ($sales[(int) $item->product_id] ?? 0) + $qty;
            }
        }

        if ($seckill > 0) {
            ShopSeckill::query()->whereKey($order->seckill_id)->increment('qty', $seckill);
        }
        self::increment(ProductSku::class, $skus);
        self::increment(Product::class, $products);
        self::reduceSales($sales);
    }

    /**
     * @param  class-string<Model>  $model
     * @param  array<int, int>  $quantities
     */
    private static function increment(string $model, array $quantities): void
    {
        if ($quantities === []) {
            return;
        }
        $model::query()->whereKey(array_keys($quantities))->update(['qty' => DB::raw('qty + '.self::caseOf($quantities))]);
    }

    /** @param  array<int, int>  $quantities */
    private static function reduceSales(array $quantities): void
    {
        if ($quantities === []) {
            return;
        }
        $case = self::caseOf($quantities);
        Product::query()->whereKey(array_keys($quantities))->update([
            'sales_count' => DB::raw("CASE WHEN sales_count >= {$case} THEN sales_count - {$case} ELSE sales_count END"),
        ]);
    }

    /**
     * 仅拼接已强转的整数。
     *
     * @param  array<int, int>  $quantities
     */
    private static function caseOf(array $quantities): string
    {
        $sql = '(CASE id';
        foreach ($quantities as $id => $qty) {
            $sql .= ' WHEN '.(int) $id.' THEN '.(int) $qty;
        }

        return $sql.' ELSE 0 END)';
    }
}
