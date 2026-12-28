<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ProductKind;
use App\Enums\Shop\DeliveryStatus;
use App\Models\Forum\ForumMembership;
use App\Models\Forum\ForumNotification;
use App\Models\Forum\ForumThread;
use App\Models\Forum\ForumThreadPurchase;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\Product;
use App\Models\Shop\ShopAfterSale;
use App\Models\Shop\ShopDigitalDelivery;
use App\Models\Shop\ShopVirtualCode;
use App\Models\Shop\ShopWalletLog;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumNotifier;
use App\Support\Forum\ForumPosting;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\ForumThreadInput;
use App\Support\Shop\Fulfillment\FulfillmentRegistry;
use App\Support\Shop\Fulfillment\FulfillmentStrategy;
use App\Support\Shop\Fulfillment\VirtualFulfillment;
use App\Support\Shop\Payment\HmacChannel;
use App\Support\Shop\ShopFulfillment;
use App\Support\Shop\ShopOrderAllocation;
use App\Support\Shop\ShopRefunds;
use App\Support\ShopCheckout;
use App\Support\ShopFreight;
use Illuminate\Support\Once;
use Tests\ForumTestCase;

class ForumTradeTest extends ForumTestCase
{
    private const ADDRESS = ['name' => '买家', 'phone' => '13800000000', 'city' => '演示市', 'street' => '演示路 1 号'];

    protected function tearDown(): void
    {
        FulfillmentRegistry::flush();
        parent::tearDown();
    }

    public function test_mixed_checkout_ships_only_physical_items(): void
    {
        $towel = $this->product('cotton-towel');
        $ebook = $this->product('forum-ebook');
        $this->add($towel);
        $this->add($ebook, 6);

        $this->get('/checkout')->assertRedirect('/login');
        $this->post('/checkout', [...self::ADDRESS, 'email' => 'guest@example.com', 'payment_method' => 'demo_online'])->assertSessionHas('shop_error');

        $this->login($this->member('mixer'));
        $expected = ShopFreight::fee((float) $towel->price);
        $this->assertGreaterThan(0, $expected);
        $this->assertEquals($expected, $this->get('/cart')->assertOk()->assertDontSee('forum_commerce.', false)->viewData('shipping'));
        $checkout = $this->get('/checkout')->assertOk()->assertDontSee('forum_commerce.', false);
        $this->assertEquals($expected, $checkout->viewData('quote')['shipping']);

        $this->post('/checkout', [...self::ADDRESS, 'payment_method' => 'cash_on_delivery'])->assertSessionHas('shop_error');
        $this->post('/checkout', ['payment_method' => 'demo_online'])->assertSessionHasErrors('street');
        $this->assertSame(0, Order::query()->count());

        $order = $this->place();
        $this->assertSame(OrderStatus::New, $order->status);
        $this->assertEquals($expected, (float) $order->shipping_price);
        $this->assertSame(ProductKind::Virtual, $this->item($order, $ebook)->kind());
        $this->assertSame(ProductKind::Physical, $this->item($order, $towel)->kind());
        $this->assertSame(1, $order->digitalDeliveries()->count());
        $this->assertEquals(round(19.9 * 6, 2), ShopOrderAllocation::for($order)->netOf($this->item($order, $ebook)));
        $this->get('/orders/'.$order->number)->assertOk()->assertSee('jf-forum-commerce-reveal', false)->assertDontSee('forum_commerce.', false);
    }

    public function test_item_refund_is_idempotent_and_not_repeated_on_cancel(): void
    {
        $buyer = $this->member('refunder');
        $this->login($buyer);
        $towel = $this->product('cotton-towel');
        $ebook = $this->product('forum-ebook');
        $stock = (int) $ebook->qty;
        $this->add($towel);
        $this->add($ebook);
        $order = $this->place();
        $item = $this->item($order, $ebook);

        $this->afterSale($order, $item)->assertSessionHas('shop_ok');
        $this->afterSale($order, $item)->assertSessionHas('shop_error');
        $sale = ShopAfterSale::query()->firstOrFail();
        $this->assertEquals(19.9, $sale->amount);

        ShopCheckout::settleAfterSale($sale);
        ShopCheckout::settleAfterSale($sale->fresh());
        ShopRefunds::refundItem($order->id, $item->id);

        $this->assertEquals(19.9, (float) $buyer->fresh()->balance);
        $this->assertSame($stock, (int) $ebook->fresh()->qty);
        $this->assertNotNull(ShopDigitalDelivery::query()->where('order_item_id', $item->id)->value('revoked_at'));
        $this->assertSame(OrderStatus::New, $order->fresh()->status);

        $towelStock = (int) $towel->fresh()->qty;
        ShopCheckout::cancel($order);
        $this->assertEquals((float) $order->total_price, (float) $buyer->fresh()->balance);
        $this->assertSame($stock, (int) $ebook->fresh()->qty);
        $this->assertSame($towelStock + 1, (int) $towel->fresh()->qty);
        $this->assertSame(1, ShopWalletLog::query()->where('reason', ShopRefunds::ITEM_REFUND)->count());
    }

    public function test_item_refund_revokes_membership_and_paid_thread(): void
    {
        ForumSettings::save(['digital_after_sale' => ForumSettings::AFTER_SALE_REVIEW]);
        $author = $this->member('seller');
        $thread = $this->paidThread($author);
        $buyer = $this->member('vipbuyer');
        $this->login($buyer);
        $vip = $this->product('forum-vip-month');
        $this->add($vip);
        $this->post('/forum/t/'.$thread->id.'/buy');
        $this->post('/cart/select', ['keys' => array_keys(session('shop_cart'))]);
        $order = $this->place();
        $this->assertSame(2, $order->orderItems()->count());

        $this->afterSale($order, $this->item($order, $vip))->assertSessionHas('shop_ok');
        ShopCheckout::settleAfterSale(ShopAfterSale::query()->latest('id')->firstOrFail());
        $this->assertNotNull(ForumMembership::query()->value('revoked_at'));
        $this->assertNull(ForumThreadPurchase::query()->value('revoked_at'));

        $this->afterSale($order, $this->item($order, $thread->paidProduct))->assertSessionHas('shop_ok');
        ShopCheckout::settleAfterSale(ShopAfterSale::query()->latest('id')->firstOrFail());
        $this->assertNotNull(ForumThreadPurchase::query()->value('revoked_at'));
        $this->assertEquals(0.0, (float) $author->fresh()->balance);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertEquals((float) $order->total_price, (float) $buyer->fresh()->balance);
    }

    public function test_code_refund_policy_respects_viewing(): void
    {
        $code = $this->product('forum-gift-code');
        $buyer = $this->member('coder');
        $this->login($buyer);
        ForumSettings::save(['code_refund_policy' => ForumSettings::CODE_RESTOCK]);

        $this->add($code);
        $order = $this->place();
        ShopCheckout::cancel($order);
        $this->assertSame(20, (int) $code->fresh()->qty);
        $this->assertSame(20, ShopVirtualCode::query()->available()->count());

        $this->add($code);
        $order = $this->place();
        $delivery = $order->digitalDeliveries()->firstOrFail();
        $this->login($this->member('peeker'));
        $this->post('/forum/commerce/deliveries/'.$delivery->id.'/reveal')->assertNotFound();
        $this->login($buyer);
        $this->post('/forum/commerce/deliveries/'.$delivery->id.'/reveal')->assertRedirect();
        $viewedAt = $delivery->fresh()->viewed_at;
        $this->travel(1)->minutes();
        $this->post('/forum/commerce/deliveries/'.$delivery->id.'/reveal')->assertRedirect();
        $this->assertEquals($viewedAt, $delivery->fresh()->viewed_at);
        $this->assertSame(1, ShopVirtualCode::query()->whereNotNull('viewed_at')->count());
        ShopCheckout::cancel($order);
        $this->assertSame(19, (int) $code->fresh()->qty);
        $this->post('/forum/commerce/deliveries/'.$delivery->id.'/reveal')->assertSessionHasErrors('forum');

        $code->forceFill(['code_refund_policy' => ForumSettings::CODE_VOID])->save();
        $this->add($code);
        ShopCheckout::cancel($this->place());
        $this->assertSame(18, (int) $code->fresh()->qty);
    }

    public function test_codes_are_reserved_for_unpaid_orders(): void
    {
        $this->enableHmac();
        $code = $this->product('forum-gift-code');
        $this->login($this->member('holder'));
        $this->add($code, 20);
        $order = $this->place(HmacChannel::NAME);
        $this->assertNull($order->paid_at);
        $this->assertSame(20, ShopVirtualCode::query()->reserved()->count());
        $this->assertSame(0, (int) $code->fresh()->qty);

        $code->forceFill(['qty' => 5])->save();
        $this->login($this->member('racer'));
        $this->add($code);
        $this->post('/checkout', [...self::ADDRESS, 'payment_method' => 'demo_online'])->assertSessionHas('shop_error');
        $this->assertSame(1, Order::query()->count());

        ShopCheckout::cancel($order);
        $this->assertSame(20, ShopVirtualCode::query()->available()->count());
        $this->assertSame(20, (int) $code->fresh()->qty);
    }

    public function test_failed_delivery_keeps_order_and_retries(): void
    {
        $buyer = $this->member('unlucky');
        $this->login($buyer);
        FulfillmentRegistry::register($this->brokenStrategy());
        $this->add($this->product('forum-ebook'));
        $order = $this->place();

        $this->assertNotNull($order->paid_at);
        $this->assertSame(OrderStatus::New, $order->status);
        $delivery = $order->digitalDeliveries()->firstOrFail();
        $this->assertSame(DeliveryStatus::Failed, $delivery->status);
        $this->assertSame(1, $delivery->attempts);
        $this->assertStringNotContainsString('secret-sql', (string) $delivery->error);
        $this->assertSame(1, ForumNotification::query()->where('customer_id', $buyer->id)->where('type', ForumNotifier::DELIVERY_FAILED)->count());
        $this->get('/orders/'.$order->number)->assertOk()->assertSee(__('forum_commerce.delivery_failed_hint'), false);
        $this->get('/forum/my/purchases')->assertOk()->assertDontSee('forum_commerce.', false);

        config(['shop-payments.delivery.max_attempts' => 2]);
        $this->artisan('forum:retry-deliveries')->assertSuccessful();
        $this->artisan('forum:retry-deliveries')->assertSuccessful();
        $this->assertSame(2, $delivery->fresh()->attempts);

        FulfillmentRegistry::register(new VirtualFulfillment);
        $this->assertTrue(ShopFulfillment::retry($delivery));
        $this->assertFalse(ShopFulfillment::retry($delivery));
        $this->assertSame(DeliveryStatus::Delivered, $delivery->fresh()->status);
        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
    }

    public function test_digital_after_sale_policies(): void
    {
        $buyer = $this->member('policy');
        $this->login($buyer);
        $ebook = $this->product('forum-ebook');
        $this->add($ebook);
        $order = $this->place();
        $item = $this->item($order, $ebook);

        $this->afterSale($order, $item, 'return')->assertSessionHas('shop_error', __('forum_commerce.error_digital_return'));
        $this->post('/orders/'.$order->number.'/after-sale', ['type' => 'refund', 'reason' => 'x', 'order_item_id' => 99999])->assertSessionHas('shop_error');

        ForumSettings::save(['digital_after_sale' => ForumSettings::AFTER_SALE_NONE]);
        $this->afterSale($order, $item)->assertSessionHas('shop_error', __('forum_commerce.error_after_sale_none'));

        ForumSettings::save(['digital_after_sale' => ForumSettings::AFTER_SALE_UNVIEWED]);
        $this->travel(8)->days();
        $this->afterSale($order, $item)->assertSessionHas('shop_error', __('forum_commerce.error_after_sale_expired'));
        $this->travelBack();
        $this->post('/forum/commerce/deliveries/'.$order->digitalDeliveries()->value('id').'/reveal');
        $this->afterSale($order, $item)->assertSessionHas('shop_error', __('forum_commerce.error_after_sale_viewed'));
        $this->post('/orders/'.$order->number.'/after-sale', ['type' => 'refund', 'reason' => 'x'])->assertSessionHas('shop_error');

        ForumSettings::save(['digital_after_sale' => ForumSettings::AFTER_SALE_REVIEW]);
        $this->afterSale($order, $item)->assertSessionHas('shop_ok');
        $this->assertSame('pending', ShopAfterSale::query()->value('status'));

        $this->login($this->member('intruder'));
        $this->afterSale($order, $item)->assertNotFound();
    }

    public function test_buyer_cancel_follows_digital_policy(): void
    {
        $this->login($this->member('canceller'));
        $this->add($this->product('cotton-towel'));
        $this->add($this->product('forum-ebook'));
        $order = $this->place();

        ForumSettings::save(['digital_after_sale' => ForumSettings::AFTER_SALE_REVIEW]);
        $this->post('/orders/'.$order->number.'/cancel')->assertSessionHas('shop_error', __('forum_commerce.error_cancel_needs_review'));
        ForumSettings::save(['digital_after_sale' => ForumSettings::AFTER_SALE_NONE]);
        $this->post('/orders/'.$order->number.'/cancel')->assertSessionHas('shop_error');
        $this->assertSame(OrderStatus::New, $order->fresh()->status);
        $cancelUrl = '/orders/'.$order->number.'/cancel';
        $this->get('/orders/'.$order->number)->assertOk()->assertDontSee($cancelUrl);

        ForumSettings::save(['digital_after_sale' => ForumSettings::AFTER_SALE_UNVIEWED]);
        $this->get('/orders/'.$order->number)->assertOk()->assertSee($cancelUrl);
        $this->post('/orders/'.$order->number.'/cancel')->assertSessionHas('shop_ok');
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_expired_orders_are_cancelled(): void
    {
        $this->enableHmac();
        $this->login($this->member('late'));
        $this->add($this->product('forum-gift-code'));
        $expired = $this->place(HmacChannel::NAME);
        $this->add($this->product('cotton-towel'));
        $cod = $this->place('cash_on_delivery');
        $this->travel(31)->minutes();

        ForumSettings::save(['order_timeout_minutes' => 0]);
        $this->artisan('forum:cancel-expired-orders')->assertSuccessful();
        $this->assertSame(OrderStatus::New, $expired->fresh()->status);

        ForumSettings::save(['order_timeout_minutes' => 30]);
        $this->artisan('forum:cancel-expired-orders')->assertSuccessful();
        $this->artisan('forum:cancel-expired-orders')->assertSuccessful();
        $this->assertSame(OrderStatus::Cancelled, $expired->fresh()->status);
        $this->assertSame(OrderStatus::New, $cod->fresh()->status);
        $this->assertSame(20, (int) $this->product('forum-gift-code')->qty);
    }

    public function test_membership_expiry_reminder_and_renewal(): void
    {
        $buyer = $this->member('expiring');
        $renewer = $this->member('renewer');
        $vip = $this->product('forum-vip-month');
        $this->login($renewer);
        $this->add($vip);
        $this->place();
        $this->add($vip);
        $this->place();
        $this->login($buyer);
        $this->add($vip);
        $this->place();

        $this->get('/forum/membership')->assertOk()->assertDontSee('jf-forum-commerce-notice', false);
        $this->travel(28)->days();
        Once::flush();
        $this->artisan('forum:remind-memberships')->assertSuccessful();
        $this->artisan('forum:remind-memberships')->assertSuccessful();

        $notices = ForumNotification::query()->where('type', ForumNotifier::MEMBERSHIP_EXPIRING)->pluck('customer_id')->all();
        $this->assertEquals([$buyer->id], $notices);
        $this->get('/forum/membership')->assertOk()->assertSee('jf-forum-commerce-notice', false)->assertDontSee('forum_commerce.', false);
    }

    public function test_paid_thread_listing_pricing_and_earnings(): void
    {
        $author = $this->member('writer2');
        $buyer = $this->member('reader2');
        $other = $this->member('reader3');
        $thread = $this->paidThread($author);
        $listing = '/forum/commerce/threads/'.$thread->id.'/listing';
        $price = '/forum/commerce/threads/'.$thread->id.'/price';

        $this->login($buyer);
        $this->post($listing, ['listed' => 0])->assertSessionHasErrors('forum');
        $this->post($price, ['price' => 1])->assertSessionHasErrors('forum');
        $this->post('/forum/t/'.$thread->id.'/buy');
        $order = $this->place();

        $this->login($author);
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertSee('jf-forum-commerce-manage', false)->assertDontSee('forum_commerce.', false);
        $this->post($price, ['price' => 0])->assertSessionHasErrors('price');
        $this->post($price, ['price' => 501])->assertSessionHasErrors('forum');
        $this->post($price, ['price' => 12.5])->assertSessionHas('forum_ok');
        $this->assertEquals(12.5, (float) $thread->fresh()->paidProduct->price);
        $this->post($listing, ['listed' => 0])->assertSessionHas('forum_ok');
        $this->post($listing, ['listed' => 0])->assertSessionHas('forum_ok');
        $this->assertTrue($thread->fresh()->paid_unlisted);

        $this->get('/forum/my/earnings')->assertOk()->assertSee($thread->title, false)->assertSee('7.00', false)->assertDontSee('forum_commerce.', false);
        ShopCheckout::cancel($order);
        $summary = $this->get('/forum/my/earnings')->assertOk()->viewData('summary');
        $this->assertEquals(['total' => 0.0, 'revoked' => 7.0, 'count' => 0], $summary);

        $this->post($listing, ['listed' => 1]);
        $this->login($buyer);
        $this->post('/forum/t/'.$thread->id.'/buy');
        $this->place();
        $this->login($author);
        $this->post($listing, ['listed' => 0]);

        $this->login($buyer);
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertSee('HIDDENBODY', false);
        $this->assertSame(0, $this->get('/forum/my/earnings')->assertOk()->viewData('summary')['count']);
        $this->login($other);
        $this->post('/forum/t/'.$thread->id.'/buy')->assertSessionHasErrors('forum');

        $this->login($author);
        $this->post($listing, ['listed' => 1])->assertSessionHas('forum_ok');
        $thread->forceFill(['read_exp' => 500])->save();
        $this->login($other);
        $this->post('/forum/t/'.$thread->id.'/buy')->assertSessionHasErrors(['forum' => __('forum_commerce.error_read_exp', ['exp' => 500])]);
    }

    public function test_guest_cannot_open_commerce_routes(): void
    {
        $this->get('/forum/my/earnings')->assertRedirect('/login');
        $this->post('/forum/commerce/deliveries/1/reveal')->assertRedirect('/login');

        $keys = array_keys(require lang_path('zh_CN/forum_commerce.php'));
        foreach (['zh_TW', 'en', 'es', 'fr', 'de', 'ja', 'ar'] as $locale) {
            $this->assertSame($keys, array_keys(require lang_path($locale.'/forum_commerce.php')));
        }
        $this->login($this->member('english'));
        $this->get('/en/forum/my/earnings')->assertOk()->assertSee('Paid thread earnings', false);
    }

    private function product(string $slug): Product
    {
        return Product::query()->where('slug', $slug)->firstOrFail();
    }

    private function add(Product $product, int $qty = 1): void
    {
        $this->post('/cart', ['product_id' => $product->id, 'qty' => $qty])->assertRedirect();
    }

    private function place(string $method = 'demo_online'): Order
    {
        $this->post('/checkout', [...self::ADDRESS, 'payment_method' => $method])->assertSessionHas('shop_ok');

        return Order::query()->latest('id')->firstOrFail();
    }

    private function item(Order $order, Product $product): OrderItem
    {
        return $order->orderItems()->where('product_id', $product->id)->firstOrFail();
    }

    private function afterSale(Order $order, OrderItem $item, string $type = 'refund')
    {
        return $this->post('/orders/'.$order->number.'/after-sale', ['type' => $type, 'reason' => '不想要了', 'order_item_id' => $item->id]);
    }

    private function paidThread(Customer $author): ForumThread
    {
        return ForumPosting::createThread(ForumProfiles::for($author), ForumBoards::findBySlug('guides'), new ForumThreadInput(
            title: '交易测试专栏',
            body: 'HIDDENBODY',
            price: 10,
            preview: '预览',
        ))->fresh();
    }

    private function enableHmac(): void
    {
        config(['shop-payments.channels.hmac.enabled' => true, 'shop-payments.channels.hmac.secret' => str_repeat('k', 32)]);
    }

    private function brokenStrategy(): FulfillmentStrategy
    {
        return new class implements FulfillmentStrategy
        {
            public function kind(): ProductKind
            {
                return ProductKind::Virtual;
            }

            public function reserve(Order $order, OrderItem $item, Product $product): void {}

            public function deliver(Customer $customer, OrderItem $item, Product $product, float $paid): string
            {
                throw new \RuntimeException('secret-sql');
            }

            public function revoke(array $itemIds): void {}
        };
    }
}
