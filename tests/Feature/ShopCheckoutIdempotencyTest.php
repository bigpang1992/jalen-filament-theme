<?php

namespace Tests\Feature;

use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Support\ShopCart;
use App\Support\ShopCheckout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ShopCheckoutIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_idempotency_key_returns_same_order_without_double_deduction(): void
    {
        Cache::flush();

        $product = Product::query()->create([
            'name' => 'Idem Product',
            'slug' => 'idem-product',
            'sku' => 'IDEM-001',
            'price' => 99.00,
            'qty' => 5,
            'is_visible' => true,
            'backorder' => false,
            'published_at' => now(),
        ]);

        ShopCart::add($product, 2);

        $key = ShopCheckout::issueIdempotencyKey();
        $payload = [
            'idempotency_key' => $key,
            'name' => 'Test Buyer',
            'phone' => '13800138000',
            'email' => 'idem@example.com',
            'city' => 'Shanghai',
            'street' => 'No. 1 Road',
            'delivery_type' => 'express',
            'payment_method' => 'cash_on_delivery',
        ];

        $first = ShopCheckout::place($payload);
        $second = ShopCheckout::place($payload);

        $this->assertSame($first->number, $second->number);
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(3, (int) $product->fresh()->qty);
    }
}
