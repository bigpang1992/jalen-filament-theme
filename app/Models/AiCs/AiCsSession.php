<?php

declare(strict_types=1);

namespace App\Models\AiCs;

use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiCsSession extends Model
{
    use Prunable;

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

    /** @return Builder<static> */
    public function prunable(): Builder
    {
        $days = max(7, (int) config('ai-cs.session_retention_days', 90));
        $cutoff = now()->subDays($days);

        return static::query()->where(function (Builder $query) use ($cutoff): void {
            $query->where('last_message_at', '<', $cutoff)
                ->orWhere(function (Builder $inner) use ($cutoff): void {
                    $inner->whereNull('last_message_at')->where('updated_at', '<', $cutoff);
                });
        });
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
