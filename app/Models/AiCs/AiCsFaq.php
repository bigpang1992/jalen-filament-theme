<?php

declare(strict_types=1);

namespace App\Models\AiCs;

use App\Support\AiCs\AiCsLiveIndex;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AiCsFaq extends Model
{
    protected $table = 'ai_cs_faqs';

    protected $fillable = [
        'question',
        'answer',
        'i18n',
        'is_enabled',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'i18n' => 'array',
            'is_enabled' => 'boolean',
            'sort' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(static fn () => AiCsLiveIndex::forget());
        static::deleted(static fn () => AiCsLiveIndex::forget());
    }

    /** @param  Builder<self>  $query */
    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('is_enabled', true);
    }

    public function localized(string $field, string $locale): string
    {
        $i18n = is_array($this->i18n) ? $this->i18n : [];
        $value = $i18n[$locale][$field] ?? null;
        if (is_string($value) && trim($value) !== '') {
            return $value;
        }

        return (string) ($this->{$field} ?? '');
    }
}
