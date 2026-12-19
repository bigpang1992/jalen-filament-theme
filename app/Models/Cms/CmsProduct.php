<?php

namespace App\Models\Cms;

use App\Models\Concerns\HasFrontI18n;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmsProduct extends Model
{
    use HasFrontI18n;

    protected $table = 'cms_products';

    protected $guarded = [];

    protected $casts = [
        'published_at' => 'datetime',
        'is_featured' => 'boolean',
        'gallery' => 'array',
        'i18n' => 'array',
    ];

    /** @return BelongsTo<CmsProductCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(CmsProductCategory::class, 'category_id');
    }

    /** @param  Builder<self>  $query */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where(function (Builder $inner): void {
                $inner->whereNull('published_at')->orWhere('published_at', '<=', now());
            })
            ->orderByDesc('is_featured')
            ->orderBy('sort')
            ->orderByDesc('id');
    }

    /**
     * @return list<string>
     */
    public function specLines(): array
    {
        $raw = $this->t('specs');
        if (is_array($raw)) {
            $lines = [];
            foreach ($raw as $line) {
                if (is_string($line) && trim($line) !== '') {
                    $lines[] = trim($line);
                }
            }

            return $lines;
        }

        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $lines = [];
            foreach ($decoded as $line) {
                if (is_string($line) && trim($line) !== '') {
                    $lines[] = trim($line);
                }
            }

            return $lines;
        }

        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw) ?: [])));
    }
}
