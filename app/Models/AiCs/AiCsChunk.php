<?php

declare(strict_types=1);

namespace App\Models\AiCs;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property list<float>|null $embedding
 * @property string|null $heading
 * @property string $body
 * @property string $source_type
 */
class AiCsChunk extends Model
{
    protected $table = 'ai_cs_chunks';

    protected $fillable = [
        'document_id',
        'source_type',
        'source_id',
        'source_key',
        'heading',
        'body',
        'locale',
        'is_searchable',
        'embedding',
        'embedding_model',
    ];

    protected function casts(): array
    {
        return [
            'is_searchable' => 'boolean',
            'embedding' => 'array',
            'source_id' => 'integer',
        ];
    }

    /** @return BelongsTo<AiCsDocument, $this> */
    public function document(): BelongsTo
    {
        return $this->belongsTo(AiCsDocument::class, 'document_id');
    }

    /** @param  Builder<self>  $query */
    public function scopeSearchable(Builder $query): Builder
    {
        return $query->where('is_searchable', true);
    }
}
