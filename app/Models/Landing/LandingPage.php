<?php

namespace App\Models\Landing;

use App\Models\Concerns\HasFrontI18n;
use App\Support\FrontLocale;
use App\Support\LandingDemo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $slug
 * @property string|null $skin
 * @property string $title
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property string $status
 * @property bool $is_home
 * @property array<string, mixed>|null $blocks
 * @property array<string, mixed>|null $i18n
 */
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

    public function block(string $key, mixed $default = null): mixed
    {
        $translated = $this->t('blocks');
        $base = is_array($this->blocks) ? $this->blocks : [];
        $locale = FrontLocale::normalize(app()->getLocale());
        if (is_array($translated)) {
            $blocks = LandingDemo::mergeMedia($base, $translated);
        } elseif (in_array($locale, ['zh_CN', 'zh_TW'], true)) {
            $blocks = $base;
        } else {
            $english = is_array($this->i18n['en']['blocks'] ?? null) ? $this->i18n['en']['blocks'] : [];
            $blocks = $english !== [] ? LandingDemo::mergeMedia($base, $english) : [];
        }

        return $blocks[$key] ?? $default;
    }
}
