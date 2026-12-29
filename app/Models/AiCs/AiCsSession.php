<?php

declare(strict_types=1);

namespace App\Models\AiCs;

use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiCsSession extends Model
{
    protected $table = 'ai_cs_sessions';

    protected $fillable = [
        'public_id',
        'visitor_hash',
        'customer_id',
        'locale',
        'ip_hash',
        'needs_human',
        'human_reason',
        'last_message_at',
    ];

    protected function casts(): array
    {
        return [
            'needs_human' => 'boolean',
            'last_message_at' => 'datetime',
        ];
    }

    /** @return HasMany<AiCsMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(AiCsMessage::class, 'session_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
