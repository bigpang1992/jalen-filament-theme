<?php

namespace App\Models\Shop;

use App\Enums\ProductKind;
use App\Support\AppModules;
use Database\Factories\Shop\OrderItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    /**
     * @var string
     */
    protected $table = 'order_items';

    /**
     * @var list<string>
     */
    protected $guarded = [];

    protected $casts = [
        'refunded_at' => 'datetime',
        'refund_amount' => 'float',
        'refund_points' => 'integer',
        'refund_credits' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (OrderItem $item): void {
            if ($item->product_kind === null && $item->product_id && AppModules::hasForum()) {
                $item->product_kind = (string) (Product::query()->whereKey($item->product_id)->value('product_kind') ?: ProductKind::Physical->value);
            }
        });
    }

    public function kind(): ProductKind
    {
        return ProductKind::tryFrom((string) $this->product_kind) ?? ProductKind::Physical;
    }

    public function isRefunded(): bool
    {
        return $this->refunded_at !== null;
    }

    /** @return HasOne<ShopDigitalDelivery, $this> */
    public function digitalDelivery(): HasOne
    {
        return $this->hasOne(ShopDigitalDelivery::class, 'order_item_id');
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
