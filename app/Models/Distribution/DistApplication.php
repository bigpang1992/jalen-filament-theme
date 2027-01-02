<?php

declare(strict_types=1);

namespace App\Models\Distribution;

use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class DistApplication extends Model
{
    protected $table = 'dist_applications';

    protected $fillable = [
        'customer_id',
        'type',
        'region_id',
        'social_channel',
        'note',
        'status',
        'admin_user_id',
        'reviewed_at',
        'review_note',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'region_id' => 'integer',
        'admin_user_id' => 'integer',
        'reviewed_at' => 'datetime',
    ];

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /** @return BelongsTo<DistRegion, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(DistRegion::class, 'region_id');
    }
}
