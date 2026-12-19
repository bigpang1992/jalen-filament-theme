<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopCouponUsage extends Model
{
    protected $table = 'shop_coupon_usages';

    protected $guarded = [];

    protected $casts = [
        'used_at' => 'datetime',
    ];

    /** @return BelongsTo<ShopCoupon, $this> */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(ShopCoupon::class, 'coupon_id');
    }
}
