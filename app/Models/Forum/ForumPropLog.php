<?php

namespace App\Models\Forum;

use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForumPropLog extends Model
{
    protected $table = 'forum_prop_logs';

    protected $guarded = [];

    protected $hidden = ['request_token'];

    protected $casts = [
        'qty' => 'integer',
        'cost' => 'integer',
    ];

    /** @return BelongsTo<ForumProp, $this> */
    public function prop(): BelongsTo
    {
        return $this->belongsTo(ForumProp::class, 'prop_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /** @return BelongsTo<ForumThread, $this> */
    public function thread(): BelongsTo
    {
        return $this->belongsTo(ForumThread::class, 'thread_id');
    }
}
