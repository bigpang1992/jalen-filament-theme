<?php

namespace App\Models\Forum;

use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForumUserProp extends Model
{
    protected $table = 'forum_user_props';

    protected $guarded = [];

    protected $casts = [
        'qty' => 'integer',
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
}
