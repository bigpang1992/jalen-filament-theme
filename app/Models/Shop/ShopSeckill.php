<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopSeckill extends Model
{
    protected $table = 'shop_seckills';

    protected $guarded = [];

    protected $casts = [
        'price' => 'float',
        'qty' => 'integer',
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<ProductSku, $this> */
    public function sku(): BelongsTo
    {
        return $this->belongsTo(ProductSku::class, 'sku_id');
    }

    public function isLive(): bool
    {
        return $this->is_active
            && $this->qty > 0
            && $this->starts_at?->lte(now())
            && $this->ends_at?->gte(now());
    }
}
