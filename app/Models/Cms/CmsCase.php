<?php

namespace App\Models\Cms;

use App\Models\Concerns\HasFrontI18n;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CmsCase extends Model
{
    use HasFrontI18n;

    protected $table = 'cms_cases';

    protected $guarded = [];

    protected $casts = [
        'published_at' => 'datetime',
        'i18n' => 'array',
    ];

    /** @param  Builder<self>  $query */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where(function (Builder $inner): void {
                $inner->whereNull('published_at')->orWhere('published_at', '<=', now());
            })
            ->orderBy('sort')
            ->orderByDesc('id');
    }
}
