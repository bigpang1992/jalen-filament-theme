<?php

namespace App\Models\Shop;

use App\Enums\ProductKind;
use App\Enums\Shop\DeliveryStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopDigitalDelivery extends Model
{
    protected $table = 'shop_digital_deliveries';

    protected $guarded = [];

    protected $hidden = ['content'];

    protected $casts = [
        'revoked_at' => 'datetime',
        'viewed_at' => 'datetime',
        'status' => DeliveryStatus::class,
        'attempts' => 'integer',
        'is_code' => 'boolean',
    ];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /** @return BelongsTo<OrderItem, $this> */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('status', DeliveryStatus::Failed->value)->whereNull('revoked_at');
    }

    public function isFailed(): bool
    {
        return $this->status === DeliveryStatus::Failed;
    }

    public function isSealed(): bool
    {
        return $this->kind === ProductKind::Virtual->value && $this->viewed_at === null;
    }
}
