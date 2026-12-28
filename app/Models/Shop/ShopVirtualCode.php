<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopVirtualCode extends Model
{
    protected $table = 'shop_virtual_codes';

    protected $guarded = [];

    protected $casts = [
        'issued_at' => 'datetime',
        'revoked_at' => 'datetime',
        'viewed_at' => 'datetime',
    ];

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->whereNull('issued_at')->whereNull('revoked_at')->whereNull('order_item_id');
    }

    /** 下单预占：已绑定订单行但尚未发放。 */
    public function scopeReserved(Builder $query): Builder
    {
        return $query->whereNull('issued_at')->whereNull('revoked_at')->whereNotNull('order_item_id');
    }

    public function isAvailable(): bool
    {
        return $this->issued_at === null && $this->revoked_at === null && $this->order_item_id === null;
    }
}
