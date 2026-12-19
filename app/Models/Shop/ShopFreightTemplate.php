<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;

class ShopFreightTemplate extends Model
{
    protected $table = 'shop_freight_templates';

    protected $guarded = [];

    protected $casts = [
        'fee' => 'float',
        'free_over' => 'float',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
    ];
}
