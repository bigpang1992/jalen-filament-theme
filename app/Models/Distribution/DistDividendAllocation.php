<?php

declare(strict_types=1);

namespace App\Models\Distribution;

use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class DistDividendAllocation extends Model
{
    protected $table = 'dist_dividend_allocations';

    protected $fillable = [
        'pool_id',
        'customer_id',
        'agent_level_id',
        'weight',
        'amount',
        'status',
    ];

    protected $casts = [
        'pool_id' => 'integer',
        'customer_id' => 'integer',
        'agent_level_id' => 'integer',
        'weight' => 'float',
        'amount' => 'float',
    ];

    /** @return BelongsTo<DistDividendPool, $this> */
    public function pool(): BelongsTo
    {
        return $this->belongsTo(DistDividendPool::class, 'pool_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /** @return BelongsTo<DistAgentLevel, $this> */
    public function agentLevel(): BelongsTo
    {
        return $this->belongsTo(DistAgentLevel::class, 'agent_level_id');
    }
}
