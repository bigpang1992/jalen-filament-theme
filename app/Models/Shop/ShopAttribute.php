<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShopAttribute extends Model
{
    protected $table = 'shop_attributes';

    protected $guarded = [];

    protected $casts = [
        'is_visible' => 'boolean',
        'is_filterable' => 'boolean',
        'sort' => 'integer',
    ];

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    public function scopeFilterable(Builder $query): Builder
    {
        return $query->where('is_visible', true)->where('is_filterable', true);
    }

    /** @return HasMany<ShopProductAttribute, $this> */
    public function productAttributes(): HasMany
    {
        return $this->hasMany(ShopProductAttribute::class, 'shop_attribute_id');
    }
}
