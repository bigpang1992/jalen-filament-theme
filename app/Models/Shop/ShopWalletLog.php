<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopWalletLog extends Model
{
    protected $table = 'shop_wallet_logs';

    protected $guarded = [];

    protected $casts = [
        'delta' => 'float',
        'balance' => 'float',
    ];

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
