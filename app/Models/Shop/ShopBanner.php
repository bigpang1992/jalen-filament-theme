<?php

namespace App\Models\Shop;

use App\Support\Shop\ShopLink;
use App\Support\ShopPlaceholder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class ShopBanner extends Model
{
    protected $table = 'shop_banners';

    protected $guarded = [];

    protected $casts = [
        'is_visible' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (ShopBanner $banner): void {
            if (! $banner->isDirty('url') || blank($banner->url)) {
                return;
            }
            $url = trim((string) $banner->url);
            if (! ShopLink::isSafe($url)) {
                throw ValidationException::withMessages(['url' => __('forum_commerce.error_link')]);
            }
            $banner->url = $url;
        });
    }

    public function imageUrl(): string
    {
        return ShopPlaceholder::bannerUrl($this->image);
    }
}
