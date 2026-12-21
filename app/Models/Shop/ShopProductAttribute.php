<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopProductAttribute extends Model
{
    protected $table = 'shop_product_attributes';

    protected $guarded = [];

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /** @return BelongsTo<ShopAttribute, $this> */
    public function attribute(): BelongsTo
    {
        return $this->belongsTo(ShopAttribute::class, 'shop_attribute_id');
    }
}
