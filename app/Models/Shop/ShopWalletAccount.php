<?php

declare(strict_types=1);

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;

final class ShopWalletAccount extends Model
{
    protected $table = 'shop_wallet_accounts';

    protected $primaryKey = 'customer_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'customer_id',
        'wallet_debt',
    ];

    protected $casts = [
        'wallet_debt' => 'float',
    ];
}
