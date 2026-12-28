<?php

namespace App\Models\Shop;

use App\Enums\OrderStatus;
use Database\Factories\Shop\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @var string
     */
    protected $table = 'orders';

    /**
     * @var list<string>
     */
    protected $guarded = [];

    protected $casts = [
        'status' => OrderStatus::class,
    ];

    /** @return MorphOne<OrderAddress, $this> */
    public function address(): MorphOne
    {
        return $this->morphOne(OrderAddress::class, 'addressable');
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /** @return HasMany<OrderItem, $this> */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<ShopAfterSale, $this> */
    public function afterSales(): HasMany
    {
        return $this->hasMany(ShopAfterSale::class, 'order_id');
    }

    /** @return HasMany<ShopOrderTrace, $this> */
    public function traces(): HasMany
    {
        return $this->hasMany(ShopOrderTrace::class, 'order_id')->orderBy('happened_at');
    }

    /** @return BelongsTo<ShopGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(ShopGroup::class, 'group_id');
    }

    /** @return BelongsTo<ShopPickupStore, $this> */
    public function pickupStore(): BelongsTo
    {
        return $this->belongsTo(ShopPickupStore::class, 'pickup_store_id');
    }

    /** @return HasMany<ShopDigitalDelivery, $this> */
    public function digitalDeliveries(): HasMany
    {
        return $this->hasMany(ShopDigitalDelivery::class, 'order_id');
    }

    /** @return HasMany<ShopPaymentIntent, $this> */
    public function paymentIntents(): HasMany
    {
        return $this->hasMany(ShopPaymentIntent::class, 'order_id');
    }

    public function isPickup(): bool
    {
        return $this->delivery_type === 'pickup';
    }
}
