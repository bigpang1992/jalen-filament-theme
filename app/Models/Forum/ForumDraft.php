<?php

namespace App\Models\Forum;

use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForumDraft extends Model
{
    protected $table = 'forum_drafts';

    protected $guarded = [];

    protected $casts = [
        'customer_id' => 'integer',
        'board_id' => 'integer',
        'data' => 'array',
    ];

    /** @return BelongsTo<ForumBoard, $this> */
    public function board(): BelongsTo
    {
        return $this->belongsTo(ForumBoard::class, 'board_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function scopeOwnedBy(Builder $query, int $customerId): Builder
    {
        return $query->where('customer_id', $customerId);
    }

    public function extra(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }
}
