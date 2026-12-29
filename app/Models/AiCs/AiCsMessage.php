<?php

declare(strict_types=1);

namespace App\Models\AiCs;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiCsMessage extends Model
{
    public const ROLE_USER = 'user';

    public const ROLE_ASSISTANT = 'assistant';

    public const ROLE_STAFF = 'staff';

    public const ROLE_SYSTEM = 'system';

    protected $table = 'ai_cs_messages';

    protected $fillable = [
        'session_id',
        'role',
        'body',
        'meta',
        'admin_user_id',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
        ];
    }

    /** @return BelongsTo<AiCsSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AiCsSession::class, 'session_id');
    }
}
