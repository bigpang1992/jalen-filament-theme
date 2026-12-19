<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShopGroup extends Model
{
    protected $table = 'shop_groups';

    protected $guarded = [];

    protected $casts = [
        'price' => 'float',
        'expires_at' => 'datetime',
    ];

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return HasMany<ShopGroupMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(ShopGroupMember::class, 'group_id');
    }

    public function isOpen(): bool
    {
        return $this->status === 'open' && $this->expires_at?->isFuture();
    }
}
