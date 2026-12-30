<?php

declare(strict_types=1);

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class CustomerSocialAccount extends Model
{
    protected $table = 'customer_social_accounts';

    protected $fillable = [
        'customer_id',
        'provider',
        'provider_id',
        'email',
        'name',
        'avatar',
        'meta',
        'linked_at',
    ];

    protected $casts = [
        'meta' => 'array',
        'linked_at' => 'datetime',
    ];

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
