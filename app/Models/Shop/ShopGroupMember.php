<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopGroupMember extends Model
{
    protected $table = 'shop_group_members';

    protected $guarded = [];

    /** @return BelongsTo<ShopGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(ShopGroup::class, 'group_id');
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
