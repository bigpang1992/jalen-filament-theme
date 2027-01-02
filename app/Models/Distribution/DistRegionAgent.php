<?php

declare(strict_types=1);

namespace App\Models\Distribution;

use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class DistRegionAgent extends Model
{
    protected $table = 'dist_region_agents';

    protected $fillable = [
        'region_id',
        'customer_id',
        'rate',
        'status',
        'starts_at',
        'ends_at',
        'notes',
    ];

    protected $casts = [
        'region_id' => 'integer',
        'customer_id' => 'integer',
        'rate' => 'float',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    /** @return BelongsTo<DistRegion, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(DistRegion::class, 'region_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
