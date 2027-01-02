<?php

declare(strict_types=1);

namespace App\Models\Distribution;

use App\Enums\Distribution\WithdrawalStatus;
use App\Models\Shop\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class DistWithdrawal extends Model
{
    protected $table = 'dist_withdrawals';

    protected $fillable = [
        'number',
        'customer_id',
        'amount',
        'fee',
        'net_amount',
        'method',
        'payout_account',
        'status',
        'voucher_note',
        'admin_user_id',
        'reviewed_at',
        'paid_at',
        'reject_reason',
    ];

    protected $casts = [
        'customer_id' => 'integer',
        'amount' => 'float',
        'fee' => 'float',
        'net_amount' => 'float',
        'status' => WithdrawalStatus::class,
        'admin_user_id' => 'integer',
        'reviewed_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
