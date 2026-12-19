<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;

class ShopBanner extends Model
{
    protected $table = 'shop_banners';

    protected $guarded = [];

    protected $casts = [
        'is_visible' => 'boolean',
    ];
}
