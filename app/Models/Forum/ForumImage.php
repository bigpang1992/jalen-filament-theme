<?php

namespace App\Models\Forum;

use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ForumImage extends Model
{
    protected $table = 'forum_images';

    protected $guarded = [];

    protected $casts = [
        'customer_id' => 'integer',
    ];

    /** @return BelongsTo<Customer, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /** @return HasMany<ForumImageUsage, $this> */
    public function usages(): HasMany
    {
        return $this->hasMany(ForumImageUsage::class, 'image_id');
    }
}
