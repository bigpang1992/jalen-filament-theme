<?php

declare(strict_types=1);

namespace App\Models\Shop;

use App\Enums\Shop\PaymentIntentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopPaymentIntent extends Model
{
    protected $table = 'shop_payment_intents';

    protected $guarded = [];

    protected $casts = [
        'amount' => 'float',
        'status' => PaymentIntentStatus::class,
        'paid_at' => 'datetime',
    ];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id')->withTrashed();
    }
}
