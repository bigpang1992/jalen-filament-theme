<?php

namespace App\Models\Cms;

use App\Models\Concerns\HasFrontI18n;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $slug
 * @property string $kind
 * @property string $title
 * @property string|null $excerpt
 * @property string|null $body
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property string $status
 * @property int $sort
 * @property array<string, mixed>|null $i18n
 */
class CmsPage extends Model
{
    use HasFrontI18n;

    protected $table = 'cms_pages';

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
            });
    }
}
