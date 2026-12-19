<?php

namespace App\Models\Cms;

use App\Models\Concerns\HasFrontI18n;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CmsProductCategory extends Model
{
    use HasFrontI18n;

    protected $table = 'cms_product_categories';

    protected $guarded = [];

    protected $casts = [
        'is_visible' => 'boolean',
        'i18n' => 'array',
    ];

    /** @param  Builder<self>  $query */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true)->orderBy('sort')->orderBy('id');
    }

    /** @return HasMany<CmsProduct, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(CmsProduct::class, 'category_id');
    }
}
