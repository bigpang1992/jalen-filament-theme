<?php

declare(strict_types=1);

namespace App\Support\Shop\Fulfillment;

use App\Enums\ProductKind;
use App\Models\Shop\Product;
use App\Models\Shop\ShopVirtualCode;
use App\Support\Shop\ShopDigital;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class VirtualCodeInventory
{
    public const MAX_LENGTH = 255;

    /** @param  list<int>  $productIds */
    public static function sync(array $productIds): void
    {
        if ($productIds === []) {
            return;
        }

        DB::transaction(function () use ($productIds): void {
            $ids = Product::query()
                ->whereKey($productIds)
                ->where('product_kind', ProductKind::Virtual->value)
                ->where('virtual_mode', ShopDigital::MODE_CODE)
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('id')
                ->all();
            if ($ids === []) {
                return;
            }

            // 共享锁读取最新已提交数据，避开可重复读快照。
            $counts = ShopVirtualCode::query()
                ->available()
                ->whereIn('product_id', $ids)
                ->groupBy('product_id')
                ->selectRaw('product_id, COUNT(*) AS total')
                ->sharedLock()
                ->pluck('total', 'product_id');

            $case = 'CASE id';
            foreach ($ids as $id) {
                $case .= ' WHEN '.(int) $id.' THEN '.(int) ($counts[$id] ?? 0);
            }
            Product::query()->whereKey($ids)->update(['qty' => DB::raw($case.' ELSE qty END'), 'backorder' => false]);
        });
    }

    /** @param  list<string>  $codes */
    public static function import(Product $product, array $codes): int
    {
        $unique = self::normalize($codes);
        if ($unique === []) {
            return 0;
        }

        return DB::transaction(function () use ($product, $unique): int {
            Product::query()->whereKey($product->id)->lockForUpdate()->value('id');
            $now = now();
            $inserted = 0;
            foreach (array_chunk($unique, 500, true) as $chunk) {
                $lookup = ShopVirtualCode::query()->where('product_id', $product->id);
                // MySQL 默认排序规则不区分大小写，可直接走唯一索引。
                in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)
                    ? $lookup->whereIn('code', array_values($chunk))
                    : $lookup->whereIn(DB::raw('LOWER(code)'), array_map('strval', array_keys($chunk)));
                $existing = $lookup
                    ->sharedLock()
                    ->pluck('code')
                    ->mapWithKeys(fn (string $code): array => [mb_strtolower($code) => true])
                    ->all();
                $fresh = array_diff_key($chunk, $existing);
                if ($fresh === []) {
                    continue;
                }
                $inserted += ShopVirtualCode::query()->insertOrIgnore(array_map(fn (string $code): array => [
                    'product_id' => $product->id,
                    'code' => $code,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], array_values($fresh)));
            }
            self::sync([(int) $product->id]);

            return $inserted;
        });
    }

    /**
     * @param  list<string>  $codes
     * @return array<array-key, string>
     */
    private static function normalize(array $codes): array
    {
        $unique = [];
        foreach ($codes as $code) {
            $code = trim($code);
            if ($code === '') {
                continue;
            }
            if (mb_strlen($code) > self::MAX_LENGTH) {
                throw ValidationException::withMessages(['codes' => __('forum_commerce.error_code_length', ['max' => self::MAX_LENGTH])]);
            }
            $unique[mb_strtolower($code)] ??= $code;
        }

        return $unique;
    }
}
