<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShopCoupon extends Model
{
    protected $table = 'shop_coupons';

    protected $guarded = [];

    protected $casts = [
        'value' => 'float',
        'min_amount' => 'float',
        'is_active' => 'boolean',
        'is_register_gift' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    /** @return HasMany<ShopCouponUsage, $this> */
    public function usages(): HasMany
    {
        return $this->hasMany(ShopCouponUsage::class, 'coupon_id');
    }

    public function isOpen(): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return false;
        }
        if ($this->ends_at && $this->ends_at->isPast()) {
            return false;
        }
        if ($this->total > 0 && $this->claimed >= $this->total) {
            return false;
        }

        return true;
    }
}
