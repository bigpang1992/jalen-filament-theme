<?php

namespace App\Models\Cms;

use App\Models\Concerns\HasFrontI18n;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Searchable;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string|null $category
 * @property string|null $excerpt
 * @property string|null $body
 * @property string $status
 * @property int $sort
 * @property array<string, mixed>|null $i18n
 */
class CmsArticle extends Model
{
    use HasFrontI18n;
    use Searchable;

    public function shouldBeSearchable(): bool
    {
        return $this->status === 'published';
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => (int) $this->id,
            'title' => (string) $this->title,
            'summary' => (string) ($this->summary ?? ''),
        ];
    }

    protected $table = 'cms_articles';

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
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }
}
