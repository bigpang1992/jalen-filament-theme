<?php

namespace App\Models\Forum;

use App\Enums\Forum\ForumPropEffect;
use App\Models\Concerns\HasFrontI18n;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ForumProp extends Model
{
    use HasFrontI18n;

    protected $table = 'forum_props';

    protected $guarded = [];

    protected $casts = [
        'i18n' => 'array',
        'price' => 'integer',
        'duration_hours' => 'integer',
        'stock' => 'integer',
        'daily_limit' => 'integer',
        'min_exp' => 'integer',
        'is_active' => 'boolean',
        'sort' => 'integer',
    ];

    /** @return HasMany<ForumUserProp, $this> */
    public function owners(): HasMany
    {
        return $this->hasMany(ForumUserProp::class, 'prop_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function label(): string
    {
        return (string) ($this->t('name', '') ?: $this->name);
    }

    public function summary(): string
    {
        return (string) $this->t('description', '');
    }

    public function effectType(): ?ForumPropEffect
    {
        return ForumPropEffect::tryFrom((string) $this->effect);
    }

    public function isSoldOut(): bool
    {
        return $this->stock !== null && $this->stock <= 0;
    }
}
