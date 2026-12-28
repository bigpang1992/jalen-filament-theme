<?php

namespace App\Models\Forum;

use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForumPostRevision extends Model
{
    protected $table = 'forum_post_revisions';

    protected $guarded = [];

    protected $casts = [
        'post_id' => 'integer',
        'customer_id' => 'integer',
        'admin_id' => 'integer',
    ];

    /** @return BelongsTo<ForumPost, $this> */
    public function post(): BelongsTo
    {
        return $this->belongsTo(ForumPost::class, 'post_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
