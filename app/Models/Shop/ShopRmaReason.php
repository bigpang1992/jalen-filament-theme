<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ShopRmaReason extends Model
{
    protected $table = 'shop_rma_reasons';

    protected $guarded = [];

    protected $casts = [
        'is_visible' => 'boolean',
        'sort' => 'integer',
    ];

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }
}
