<?php

declare(strict_types=1);

namespace App\Models\Distribution;

use App\Enums\Distribution\DividendPoolStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class DistDividendPool extends Model
{
    protected $table = 'dist_dividend_pools';

    protected $fillable = [
        'period_key',
        'period_type',
        'base_amount',
        'pool_rate',
        'pool_amount',
        'adjustment_amount',
        'total_weight',
        'distributed_amount',
        'status',
        'reviewed_by',
        'reviewed_at',
        'distributed_at',
        'notes',
    ];

    protected $casts = [
        'base_amount' => 'float',
        'pool_rate' => 'float',
        'pool_amount' => 'float',
        'adjustment_amount' => 'float',
        'total_weight' => 'float',
        'distributed_amount' => 'float',
        'status' => DividendPoolStatus::class,
        'reviewed_by' => 'integer',
        'reviewed_at' => 'datetime',
        'distributed_at' => 'datetime',
    ];

    /** @return HasMany<DistDividendAllocation, $this> */
    public function allocations(): HasMany
    {
        return $this->hasMany(DistDividendAllocation::class, 'pool_id');
    }
}
