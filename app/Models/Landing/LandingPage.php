<?php

namespace App\Models\Landing;

use App\Models\Concerns\HasFrontI18n;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LandingPage extends Model
{
    use HasFrontI18n;

    protected $table = 'landing_pages';

    protected $guarded = [];

    protected $casts = [
        'blocks' => 'array',
        'i18n' => 'array',
        'is_home' => 'boolean',
        'published_at' => 'datetime',
    ];

    /** @return HasMany<LandingLead, $this> */
    public function leads(): HasMany
    {
        return $this->hasMany(LandingLead::class, 'landing_page_id');
    }

    /** @param  Builder<self>  $query */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where(function (Builder $inner): void {
                $inner->whereNull('published_at')->orWhere('published_at', '<=', now());
            });
    }

    /**
     * @return array<string, mixed>
     */
    public function block(string $key, mixed $default = null): mixed
    {
        $translated = $this->t('blocks');
        $blocks = is_array($translated) ? $translated : (is_array($this->blocks) ? $this->blocks : []);

        return $blocks[$key] ?? $default;
    }
}
