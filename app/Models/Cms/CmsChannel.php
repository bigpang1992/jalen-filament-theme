<?php

namespace App\Models\Cms;

use App\Models\Concerns\HasFrontI18n;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CmsChannel extends Model
{
    use HasFrontI18n;

    protected $table = 'cms_channels';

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
}
