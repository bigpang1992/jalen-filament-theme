<?php

declare(strict_types=1);

namespace App\Models\Distribution;

use App\Enums\Distribution\CommissionSourceType;
use App\Enums\Distribution\CommissionStatus;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class DistOrderCommission extends Model
{
    protected $table = 'dist_order_commissions';

    protected $fillable = [
        'order_id',
        'beneficiary_id',
        'source_type',
        'level_depth',
        'region_id',
        'rate',
        'base_amount',
        'amount',
        'clawed_amount',
        'status',
        'source_key',
        'settle_after_at',
        'settled_at',
    ];

    protected $casts = [
        'order_id' => 'integer',
        'beneficiary_id' => 'integer',
        'source_type' => CommissionSourceType::class,
        'level_depth' => 'integer',
        'region_id' => 'integer',
        'rate' => 'float',
        'base_amount' => 'float',
        'amount' => 'float',
        'clawed_amount' => 'float',
        'status' => CommissionStatus::class,
        'settle_after_at' => 'datetime',
        'settled_at' => 'datetime',
    ];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function beneficiary(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'beneficiary_id');
    }

    /** @return BelongsTo<DistRegion, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(DistRegion::class, 'region_id');
    }
}
