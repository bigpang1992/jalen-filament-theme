<?php

namespace App\Models\Shop;

use App\Support\ShopPlaceholder;
use Illuminate\Database\Eloquent\Model;

class ShopBanner extends Model
{
    protected $table = 'shop_banners';

    protected $guarded = [];

    protected $casts = [
        'is_visible' => 'boolean',
    ];

    public function imageUrl(): string
    {
        return ShopPlaceholder::bannerUrl($this->image);
    }
}
