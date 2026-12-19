<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSku extends Model
{
    protected $table = 'product_skus';

    protected $guarded = [];

    protected $casts = [
        'specs' => 'array',
        'is_visible' => 'boolean',
        'price' => 'float',
        'old_price' => 'float',
        'qty' => 'integer',
    ];

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
