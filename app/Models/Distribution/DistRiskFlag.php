<?php

declare(strict_types=1);

namespace App\Models\Distribution;

use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class DistRiskFlag extends Model
{
    protected $table = 'dist_risk_flags';

    protected $fillable = [
        'order_id',
        'customer_id',
        'rule',
        'severity',
        'detail',
        'status',
        'resolved_by',
        'resolved_at',
    ];

    protected $casts = [
        'order_id' => 'integer',
        'customer_id' => 'integer',
        'resolved_by' => 'integer',
        'resolved_at' => 'datetime',
    ];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
