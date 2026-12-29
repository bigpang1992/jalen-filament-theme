<?php

namespace Tests\Feature;

use App\Enums\Forum\ForumNoticeType;
use App\Enums\OrderStatus;
use App\Enums\Shop\PaymentIntentStatus;
use App\Mail\ShopOrderNotice;
use App\Models\Forum\ForumNotification;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Models\Shop\ShopDigitalDelivery;
use App\Models\Shop\ShopPaymentIntent;
use App\Support\AppModules;
use App\Support\Shop\Payment\HmacChannel;
use App\Support\Shop\Payment\LatePayments;
use App\Support\ShopCheckout;
use App\Support\ShopWallet;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Database\Seeders\ForumCommerceSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Once;
use Illuminate\Testing\TestResponse;
use Tests\ForumTestCase;

class ForumTradePaymentTest extends ForumTestCase
{
    private const SECRET = 'test-only-secret-0123456789abcdef';

    private const ADDRESS = ['name' => '买家', 'phone' => '13800000000', 'city' => '演示市', 'street' => '演示路 1 号'];

    public function test_demo_and_wallet_channels_settle_through_intents(): void
    {
        $buyer = $this->member('payer');
        $this->login($buyer);

        $this->add('forum-ebook');
        $this->post('/checkout', ['payment_method' => 'wallet'])->assertSessionHas('shop_error');
        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, ShopPaymentIntent::query()->count());

        $this->post('/checkout', ['payment_method' => 'demo_online'])->assertSessionHas('shop_ok');
        $intent = ShopPaymentIntent::query()->firstOrFail();
        $this->assertSame(PaymentIntentStatus::Paid, $intent->status);
        $this->assertSame('demo_online', $intent->channel);

        ShopWallet::add($buyer, 100, 'recharge');
        $this->add('cotton-towel');
        $this->post('/checkout', [...self::ADDRESS, 'payment_method' => 'cash_on_delivery'])->assertSessionHas('shop_ok');
        $order = Order::query()->latest('id')->firstOrFail();
        $this->get('/orders/'.$order->number)->assertOk()->assertSee('value="wallet"', false)->assertDontSee('value="hmac"', false);

        $this->post('/orders/'.$order->number.'/pay', ['channel' => 'hmac'])->assertSessionHas('shop_error');
        $this->post('/orders/'.$order->number.'/pay', ['channel' => 'wallet'])->assertSessionHas('shop_ok');
        $this->assertSame('wallet', $order->fresh()->payment_method);
        $this->assertEquals(round(100 - (float) $order->total_price, 2), (float) $buyer->fresh()->balance);
        $this->post('/orders/'.$order->number.'/pay', ['channel' => 'wallet'])->assertStatus(422);

        $this->add('cotton-towel');
        $this->post('/checkout', [...self::ADDRESS, 'payment_method' => 'cash_on_delivery']);
        $second = Order::query()->latest('id')->firstOrFail();
        $this->post('/orders/'.$second->number.'/pay', ['channel' => 'demo_online'])->assertSessionHas('shop_ok');
        $this->assertNotNull($second->fresh()->paid_at);
    }

    public function test_hmac_callback_is_verified_and_idempotent(): void
    {
        $this->postJson('/payments/callback/hmac', [])->assertNotFound();
        $this->enableHmac();
        $this->login($this->member('hmacbuyer'));
        $this->add('forum-ebook');
        $this->get('/checkout')->assertOk()->assertSee('value="hmac"', false);
        $this->post('/checkout', ['payment_method' => 'hmac'])->assertSessionHas('shop_ok');
        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertNull($order->paid_at);

        $this->post('/orders/'.$order->number.'/pay', ['channel' => 'hmac'])->assertSessionHas('shop_ok', __('forum_commerce.payment_pending'));
        $this->assertSame(1, ShopPaymentIntent::query()->count());
        $intent = ShopPaymentIntent::query()->firstOrFail();

        $this->notify($intent, [], 'wrong-secret')->assertUnauthorized();
        $this->notify($intent, ['timestamp' => (string) (now()->getTimestamp() - 3600)])->assertUnauthorized();
        $this->notify($intent, ['amount' => '0.01'])->assertStatus(422);
        $this->notify($intent, ['currency' => 'USD'])->assertStatus(422);
        $this->notify($intent, ['reference' => 'missing'])->assertNotFound();
        $this->postJson('/payments/callback/demo_online', [])->assertNotFound();
        $this->assertNull($order->fresh()->paid_at);

        $this->notify($intent)->assertOk()->assertJson(['ok' => true, 'status' => 'paid']);
        $this->notify($intent)->assertOk();
        $replay = [
            'reference' => $intent->reference,
            'transaction_id' => 'TX-1',
            'amount' => number_format((float) $intent->amount, 2, '.', ''),
            'currency' => $intent->currency,
            'status' => 'paid',
            'timestamp' => (string) now()->getTimestamp(),
            'nonce' => 'replay-nonce-0123456789',
        ];
        $this->postJson('/payments/callback/hmac', $replay, [HmacChannel::SIGNATURE_HEADER => HmacChannel::sign($replay, self::SECRET)])->assertOk();
        $this->postJson('/payments/callback/hmac', $replay, [HmacChannel::SIGNATURE_HEADER => HmacChannel::sign($replay, self::SECRET)])->assertUnauthorized();
        $this->notify($intent, ['transaction_id' => 'TX-2'])->assertStatus(409);
        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
        $this->assertSame(1, ShopDigitalDelivery::query()->count());

        $this->add('forum-ebook');
        $this->post('/checkout', ['payment_method' => 'hmac']);
        $other = ShopPaymentIntent::query()->latest('id')->firstOrFail();
        $this->notify($other)->assertStatus(409);

        ShopCheckout::cancel($other->order);
        config(['shop-payments.late_payment' => 'wallet']);
        $this->notify($other, ['transaction_id' => 'TX-3'])->assertOk()->assertJson(['status' => 'credited']);
        $this->assertNull($other->order->fresh()->paid_at);
    }

    public function test_late_payment_is_credited_once_and_notifies(): void
    {
        Mail::fake();
        $this->enableHmac();
        config(['shop-payments.late_payment' => 'wallet']);
        $buyer = $this->member('latebuyer');
        $this->login($buyer);
        $this->add('forum-ebook');
        $this->post('/checkout', ['payment_method' => 'hmac'])->assertSessionHas('shop_ok');
        $intent = ShopPaymentIntent::query()->firstOrFail();
        ShopCheckout::cancel($intent->order);

        $this->notify($intent)->assertOk()->assertJson(['status' => 'credited']);
        $this->notify($intent)->assertOk()->assertJson(['status' => 'credited']);

        $this->assertEquals((float) $intent->amount, (float) $buyer->fresh()->balance);
        $this->assertSame(1, ForumNotification::query()->where('customer_id', $buyer->id)->where('type', ForumNoticeType::PaymentCredited->value)->count());
        Mail::assertQueued(ShopOrderNotice::class, fn (ShopOrderNotice $mail): bool => $mail->event === 'payment');
        $this->assertTrue(LatePayments::markRefunded($intent->fresh()));
        $this->assertEquals(0, (float) $buyer->fresh()->balance);
        $this->assertFalse(LatePayments::markRefunded($intent->fresh()));

        $this->get('/orders/'.$intent->order->number)->assertOk()->assertSee(LatePayments::notesFor($intent->order)[0]);
        $this->get('/forum/my/notifications')->assertOk()->assertSee(__('forum_common.notice_payment_credited'));
    }

    public function test_late_guest_payment_waits_for_refund(): void
    {
        Mail::fake();
        $this->enableHmac();
        $this->add('cotton-towel');
        $this->post('/checkout', [...self::ADDRESS, 'email' => 'guestpay@example.com', 'payment_method' => 'hmac'])->assertSessionHas('shop_ok');
        $intent = ShopPaymentIntent::query()->firstOrFail();
        ShopCheckout::cancel($intent->order);

        $this->notify($intent)->assertOk()->assertJson(['status' => 'unapplied']);
        $this->assertEquals(0, (float) $intent->order->customer->balance);
        $this->assertTrue(LatePayments::markRefunded($intent->fresh()));
        $this->assertFalse(LatePayments::markRefunded($intent->fresh()));
        $this->notify($intent)->assertOk()->assertJson(['status' => 'refunded']);
    }

    public function test_fulfillment_failure_does_not_roll_back_payment(): void
    {
        $this->enableHmac();
        $this->login($this->member('keeppaid'));
        $this->add('forum-ebook');
        $this->post('/checkout', ['payment_method' => 'hmac'])->assertSessionHas('shop_ok');
        $intent = ShopPaymentIntent::query()->firstOrFail();
        Product::query()->where('slug', 'forum-ebook')->delete();

        $this->notify($intent)->assertOk()->assertJson(['status' => 'paid']);
        $this->assertNotNull($intent->order->fresh()->paid_at);
        $this->assertSame(PaymentIntentStatus::Paid, $intent->fresh()->status);
    }

    public function test_late_payment_refund_policy(): void
    {
        $this->enableHmac();
        config(['shop-payments.late_payment' => 'refund']);
        $buyer = $this->member('refundpolicy');
        $this->login($buyer);
        $this->add('forum-ebook');
        $this->post('/checkout', ['payment_method' => 'hmac'])->assertSessionHas('shop_ok');
        $intent = ShopPaymentIntent::query()->firstOrFail();
        ShopCheckout::cancel($intent->order);

        $this->notify($intent)->assertOk()->assertJson(['status' => 'unapplied']);
        $this->assertEquals(0, (float) $buyer->fresh()->balance);
        $this->assertDatabaseHas('forum_notifications', ['customer_id' => $buyer->id, 'type' => ForumNoticeType::PaymentRefundPending->value]);
    }

    public function test_late_refund_shortfall_records_debt_and_later_credit_offsets_it(): void
    {
        $this->enableHmac();
        config(['shop-payments.late_payment' => 'wallet']);
        $buyer = $this->member('debtoff');
        $this->login($buyer);
        $this->add('forum-ebook');
        $this->post('/checkout', ['payment_method' => 'hmac'])->assertSessionHas('shop_ok');
        $intent = ShopPaymentIntent::query()->firstOrFail();
        ShopCheckout::cancel($intent->order);
        $this->notify($intent)->assertOk()->assertJson(['status' => 'credited']);

        ShopWallet::add($buyer, -1 * (float) $intent->amount, 'pay');
        $this->assertEquals(0, (float) $buyer->fresh()->balance);
        $this->assertTrue(LatePayments::markRefunded($intent->fresh()));
        $this->assertEquals(0, (float) $buyer->fresh()->balance);
        $this->assertEquals((float) $intent->amount, (float) $buyer->fresh()->wallet_debt);

        ShopWallet::add($buyer->fresh(), (float) $intent->amount, 'recharge');
        $this->assertEquals(0, (float) $buyer->fresh()->wallet_debt);
        $this->assertEquals(0, (float) $buyer->fresh()->balance);

        ShopWallet::add($buyer->fresh(), 12.5, 'recharge');
        $this->assertEquals(0, (float) $buyer->fresh()->wallet_debt);
        $this->assertEquals(12.5, (float) $buyer->fresh()->balance);
    }

    public function test_hmac_callback_without_nonce_is_rejected(): void
    {
        $this->enableHmac();
        $this->login($this->member('nonceless'));
        $this->add('forum-ebook');
        $this->post('/checkout', ['payment_method' => 'hmac'])->assertSessionHas('shop_ok');
        $intent = ShopPaymentIntent::query()->firstOrFail();
        $payload = [
            'reference' => $intent->reference,
            'transaction_id' => 'TX-NONCELESS',
            'amount' => number_format((float) $intent->amount, 2, '.', ''),
            'currency' => $intent->currency,
            'status' => 'paid',
            'timestamp' => (string) now()->getTimestamp(),
        ];

        $this->postJson('/payments/callback/hmac', $payload, [HmacChannel::SIGNATURE_HEADER => HmacChannel::sign($payload, self::SECRET)])
            ->assertStatus(400);
    }

    public function test_missing_product_marks_fulfillment_permanently_failed(): void
    {
        $this->enableHmac();
        $this->login($this->member('missprod'));
        $this->add('forum-ebook');
        $this->post('/checkout', ['payment_method' => 'hmac'])->assertSessionHas('shop_ok');
        $intent = ShopPaymentIntent::query()->firstOrFail();
        $intent->order->orderItems()->update(['product_id' => null]);

        $this->notify($intent)->assertOk()->assertJson(['status' => 'paid']);
        $delivery = ShopDigitalDelivery::query()->first();
        $this->assertNotNull($delivery);
        $this->assertTrue($delivery->isFailed());
        $this->assertGreaterThanOrEqual((int) config('shop-payments.delivery.max_attempts', 5), (int) $delivery->attempts);
    }

    public function test_demo_seeder_is_idempotent(): void
    {
        $seeder = new ForumCommerceSeeder;
        $seeder->seedDemo();
        $seeder->seedDemo();

        $this->assertSame(2, Order::query()->where('number', 'like', 'JFDEMO%')->where('status', OrderStatus::Delivered->value)->count());
    }

    public function test_pure_shop_keeps_legacy_behaviour(): void
    {
        SiteRuntime::setKind(SiteKind::SHOP);
        Once::flush();
        AppModules::applyRuntimeConfig();
        $this->enableHmac();

        $this->postJson('/payments/callback/hmac', [])->assertNotFound();
        $this->get('/forum/my/earnings')->assertNotFound();
        $this->add('cotton-towel');
        $this->get('/checkout')->assertOk()->assertDontSee('value="hmac"', false);
        $this->post('/checkout', [...self::ADDRESS, 'email' => 'pure@example.com', 'payment_method' => 'demo_online'])->assertSessionHas('shop_ok');

        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertNotNull($order->paid_at);
        $this->assertSame(0, ShopPaymentIntent::query()->count());
        $this->assertSame('physical', $order->orderItems()->value('product_kind'));
        $this->artisan('forum:cancel-expired-orders')->assertSuccessful();
    }

    private function enableHmac(): void
    {
        config(['shop-payments.channels.hmac.enabled' => true, 'shop-payments.channels.hmac.secret' => self::SECRET]);
    }

    private function add(string $slug): void
    {
        $this->post('/cart', ['product_id' => Product::query()->where('slug', $slug)->value('id'), 'qty' => 1])->assertRedirect();
    }

    /** @param  array<string, string>  $override */
    private function notify(ShopPaymentIntent $intent, array $override = [], string $secret = self::SECRET): TestResponse
    {
        $payload = [
            'reference' => $intent->reference,
            'transaction_id' => 'TX-1',
            'amount' => number_format((float) $intent->amount, 2, '.', ''),
            'currency' => $intent->currency,
            'status' => 'paid',
            'timestamp' => (string) now()->getTimestamp(),
            'nonce' => 'n'.bin2hex(random_bytes(12)),
            ...$override,
        ];

        return $this->postJson('/payments/callback/hmac', $payload, [HmacChannel::SIGNATURE_HEADER => HmacChannel::sign($payload, $secret)]);
    }
}
