<?php

namespace App\Models\Forum;

use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForumNotification extends Model
{
    protected $table = 'forum_notifications';

    protected $guarded = [];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    /** @return BelongsTo<ForumThread, $this> */
    public function thread(): BelongsTo
    {
        return $this->belongsTo(ForumThread::class, 'thread_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'actor_id');
    }
}
