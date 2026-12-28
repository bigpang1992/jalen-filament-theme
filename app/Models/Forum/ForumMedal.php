<?php

namespace App\Models\Forum;

use App\Enums\Forum\ForumMedalColor;
use App\Enums\Forum\ForumMedalCondition;
use App\Enums\Forum\ForumMedalIcon;
use App\Models\Concerns\HasFrontI18n;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ForumMedal extends Model
{
    use HasFrontI18n;

    protected $table = 'forum_medals';

    protected $guarded = [];

    protected $casts = [
        'i18n' => 'array',
        'threshold' => 'integer',
        'is_active' => 'boolean',
        'sort' => 'integer',
    ];

    /** @return HasMany<ForumUserMedal, $this> */
    public function holders(): HasMany
    {
        return $this->hasMany(ForumUserMedal::class, 'medal_id')->whereNull('revoked_at');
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

    public function glyph(): string
    {
        return (ForumMedalIcon::tryFrom((string) $this->icon) ?? ForumMedalIcon::Star)->glyph();
    }

    public function colorKey(): string
    {
        return (ForumMedalColor::tryFrom((string) $this->color) ?? ForumMedalColor::Gold)->value;
    }

    public function conditionType(): ?ForumMedalCondition
    {
        return ForumMedalCondition::tryFrom((string) $this->condition);
    }
}
