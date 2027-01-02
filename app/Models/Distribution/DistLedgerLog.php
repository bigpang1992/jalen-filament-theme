<?php

declare(strict_types=1);

namespace App\Models\Distribution;

use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class DistLedgerLog extends Model
{
    protected $table = 'dist_ledger_logs';

    public $timestamps = false;

    protected $fillable = [
        'source_key',
        'customer_id',
        'order_id',
        'type',
        'bucket',
        'delta',
        'balance_after',
        'memo',
        'created_at',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'order_id' => 'integer',
        'delta' => 'float',
        'balance_after' => 'float',
        'created_at' => 'datetime',
    ];

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
