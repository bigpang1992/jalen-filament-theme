<?php

declare(strict_types=1);

namespace App\Models\AiCs;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $stored_path
 * @property string $original_name
 * @property string $title
 * @property string $status
 * @property bool $is_enabled
 */
class AiCsDocument extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_READY = 'ready';

    public const STATUS_FAILED = 'failed';

    protected $table = 'ai_cs_documents';

    protected $fillable = [
        'title',
        'original_name',
        'stored_path',
        'mime',
        'size',
        'status',
        'error_message',
        'is_enabled',
        'is_internal',
        'content_hash',
        'parsed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'is_internal' => 'boolean',
            'size' => 'integer',
            'parsed_at' => 'datetime',
        ];
    }

    /** @return HasMany<AiCsChunk, $this> */
    public function chunks(): HasMany
    {
        return $this->hasMany(AiCsChunk::class, 'document_id');
    }

    public function isSearchable(): bool
    {
        return $this->is_enabled && ! $this->is_internal && $this->status === self::STATUS_READY;
    }
}
