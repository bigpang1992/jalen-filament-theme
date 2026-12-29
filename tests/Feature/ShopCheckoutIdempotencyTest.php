<?php

namespace Tests\Feature;

use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Support\AppModules;
use App\Support\ShopCart;
use App\Support\ShopCheckout;
use App\Support\ShopCheckoutIdempotency;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Once;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ShopCheckoutIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_idempotency_key_returns_same_order_without_double_deduction(): void
    {
        Cache::flush();

        $product = $this->product('idem-product', 'IDEM-001', 5);
        ShopCart::add($product, 2);

        $key = 'session-checkout-key-1';
        $payload = $this->payload($key);

        $first = ShopCheckout::place($payload);
        $second = ShopCheckout::place($payload);

        $this->assertSame($first->number, $second->number);
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(3, (int) $product->fresh()->qty);
        $this->assertSame(ShopCheckoutIdempotency::hash($key), $first->fresh()->idempotency_key);
    }

    public function test_cache_miss_still_replays_from_unique_order_key(): void
    {
        Cache::flush();

        $product = $this->product('idem-db', 'IDEM-002', 4);
        ShopCart::add($product, 1);
        $payload = $this->payload('db-unique-key');

        $first = ShopCheckout::place($payload);
        Cache::flush();
        $second = ShopCheckout::place($payload);

        $this->assertSame($first->number, $second->number);
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(3, (int) $product->fresh()->qty);
    }

    public function test_lock_conflict_does_not_create_second_order(): void
    {
        Cache::flush();

        $product = $this->product('idem-lock', 'IDEM-003', 6);
        ShopCart::add($product, 2);
        $key = 'lock-conflict-key';
        $payload = $this->payload($key);

        $first = ShopCheckout::place($payload);
        $hash = ShopCheckoutIdempotency::hash($key);
        Cache::flush();
        $this->assertTrue(ShopCheckoutIdempotency::claim($hash));

        $second = ShopCheckout::place($payload);

        $this->assertSame($first->number, $second->number);
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(4, (int) $product->fresh()->qty);
    }

    public function test_in_flight_lock_without_order_does_not_insert(): void
    {
        Cache::flush();

        $product = $this->product('idem-busy', 'IDEM-004', 5);
        ShopCart::add($product, 1);
        $key = 'in-flight-key';
        $this->assertTrue(ShopCheckoutIdempotency::claim(ShopCheckoutIdempotency::hash($key)));

        try {
            ShopCheckout::place($this->payload($key));
            $this->fail('进行中的占位应拒绝重复建单');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(5, (int) $product->fresh()->qty);
    }

    public function test_checkout_reuses_issued_key_until_cart_changes(): void
    {
        $product = $this->product('idem-session', 'IDEM-005', 8);
        ShopCart::add($product, 1);

        $first = ShopCheckout::issueIdempotencyKey();
        $second = ShopCheckout::issueIdempotencyKey();
        $this->assertSame($first, $second);

        ShopCart::add($product, 1);
        $third = ShopCheckout::issueIdempotencyKey();
        $this->assertNotSame($first, $third);
    }

    public function test_empty_idempotency_key_still_locks_and_replays(): void
    {
        Cache::flush();

        $product = $this->product('idem-empty', 'IDEM-006', 5);
        ShopCart::add($product, 1);
        $payload = $this->payload('');
        unset($payload['idempotency_key']);

        $first = ShopCheckout::place($payload);
        $second = ShopCheckout::place($payload);

        $this->assertSame($first->number, $second->number);
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(4, (int) $product->fresh()->qty);
        $this->assertNotNull($first->fresh()->idempotency_key);
    }

    public function test_http_checkout_reuses_get_issued_key_when_post_omits_it(): void
    {
        SiteRuntime::setKind(SiteKind::SHOP);
        Once::flush();
        AppModules::applyRuntimeConfig();

        $product = $this->product('idem-http', 'IDEM-007', 6);
        $this->post('/cart', ['product_id' => $product->id, 'qty' => 1])->assertRedirect();
        $html = (string) $this->get('/checkout')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/name="idempotency_key" value="([^"]+)"/', $html);
        preg_match('/name="idempotency_key" value="([^"]+)"/', $html, $match);
        $issued = $match[1] ?? '';
        $this->assertNotSame('', $issued);

        $this->post('/checkout', [
            'name' => 'Test Buyer',
            'phone' => '13800138000',
            'email' => 'idem-http@example.com',
            'city' => 'Shanghai',
            'street' => 'No. 1 Road',
            'delivery_type' => 'express',
            'payment_method' => 'cash_on_delivery',
        ])->assertRedirect();

        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame(ShopCheckoutIdempotency::hash($issued), $order->idempotency_key);

        $this->post('/cart', ['product_id' => $product->id, 'qty' => 1])->assertRedirect();
        $this->get('/checkout')->assertOk();
        $this->post('/checkout', [
            'idempotency_key' => 'tampered-checkout-key',
            'name' => 'Test Buyer',
            'phone' => '13800138000',
            'email' => 'idem-http@example.com',
            'city' => 'Shanghai',
            'street' => 'No. 1 Road',
            'delivery_type' => 'express',
            'payment_method' => 'cash_on_delivery',
        ])->assertRedirect();

        $this->assertSame(2, Order::query()->count());
        $latest = Order::query()->latest('id')->firstOrFail();
        $this->assertNotSame(ShopCheckoutIdempotency::hash('tampered-checkout-key'), $latest->idempotency_key);
    }

    private function product(string $slug, string $sku, int $qty): Product
    {
        return Product::query()->create([
            'name' => 'Idem Product',
            'slug' => $slug,
            'sku' => $sku,
            'price' => 99.00,
            'qty' => $qty,
            'is_visible' => true,
            'backorder' => false,
            'published_at' => now(),
        ]);
    }

    /** @return array<string, mixed> */
    private function payload(string $key): array
    {
        return [
            'idempotency_key' => $key,
            'name' => 'Test Buyer',
            'phone' => '13800138000',
            'email' => 'idem@example.com',
            'city' => 'Shanghai',
            'street' => 'No. 1 Road',
            'delivery_type' => 'express',
            'payment_method' => 'cash_on_delivery',
        ];
    }
}
