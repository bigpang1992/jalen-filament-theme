<?php

namespace App\Models\Forum;

use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForumUserMedal extends Model
{
    protected $table = 'forum_user_medals';

    protected $guarded = [];

    protected $casts = [
        'revoked_at' => 'datetime',
    ];

    /** @return BelongsTo<ForumMedal, $this> */
    public function medal(): BelongsTo
    {
        return $this->belongsTo(ForumMedal::class, 'medal_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function scopeHeld(Builder $query): Builder
    {
        return $query->whereNull('revoked_at');
    }
}
