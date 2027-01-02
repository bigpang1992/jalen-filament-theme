<?php

declare(strict_types=1);

namespace App\Models\Distribution;

use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class DistAccount extends Model
{
    protected $table = 'dist_accounts';

    protected $primaryKey = 'customer_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'customer_id',
        'pending_amount',
        'available_amount',
        'frozen_amount',
        'debt_amount',
        'total_earned',
        'total_withdrawn',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'pending_amount' => 'float',
        'available_amount' => 'float',
        'frozen_amount' => 'float',
        'debt_amount' => 'float',
        'total_earned' => 'float',
        'total_withdrawn' => 'float',
    ];

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
