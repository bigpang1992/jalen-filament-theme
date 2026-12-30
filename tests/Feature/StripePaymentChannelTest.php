<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Shop\PaymentIntentStatus;
use App\Events\OrderPaid;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\ShopPaymentIntent;
use App\Support\Shop\Payment\PaymentException;
use App\Support\Shop\Payment\PaymentReceipt;
use App\Support\Shop\Payment\StripeChannel;
use App\Support\Shop\StripeBillingService;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Once;
use Laravel\Pennant\Feature;
use Stripe\StripeClient;
use Tests\TestCase;

final class StripePaymentChannelTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'sk_test_dummy_secret_value';

    private const WEBHOOK_SECRET = 'whsec_test_dummy_webhook_secret_123456';

    protected function setUp(): void
    {
        parent::setUp();
        SiteRuntime::setKind(SiteKind::FORUM_SHOP, false);
        Once::flush();

        config([
            'shop-payments.channels.stripe.enabled' => true,
            'shop-payments.channels.stripe.secret' => self::SECRET,
            'shop-payments.channels.stripe.webhook_secret' => self::WEBHOOK_SECRET,
            'shop-payments.channels.stripe.tolerance' => 300,
            'cashier.secret' => self::SECRET,
            'cashier.webhook.secret' => self::WEBHOOK_SECRET,
        ]);
    }

    public function test_channel_requires_enabled_and_both_secrets(): void
    {
        $this->assertTrue((new StripeChannel(config('shop-payments.channels.stripe')))->isEnabled());
        $this->assertFalse((new StripeChannel(['enabled' => true, 'secret' => self::SECRET, 'webhook_secret' => '']))->isEnabled());
        $this->assertFalse((new StripeChannel(['enabled' => false, 'secret' => self::SECRET, 'webhook_secret' => self::WEBHOOK_SECRET]))->isEnabled());
        $this->assertTrue(StripeBillingService::isConfigured());
    }

    public function test_webhook_rejects_invalid_signature_and_unpaid_event(): void
    {
        $channel = new StripeChannel(config('shop-payments.channels.stripe'));
        $request = Request::create('/payments/callback/stripe', 'POST', [], [], [], [
            'HTTP_Stripe-Signature' => 't=123,v1=bad',
        ], '{"type":"checkout.session.completed"}');

        $this->expectException(PaymentException::class);
        $channel->verifyCallback($request);
    }

    public function test_signed_stripe_webhook_settles_order_idempotently(): void
    {
        $customer = Customer::factory()->create(['email' => 'buyer@example.com']);
        $order = Order::query()->create([
            'customer_id' => $customer->id,
            'number' => 'ORDSTRIPE01',
            'total_price' => 49.50,
            'currency' => 'USD',
            'status' => OrderStatus::New,
            'payment_method' => StripeChannel::NAME,
        ]);
        $intent = ShopPaymentIntent::query()->create([
            'order_id' => $order->id,
            'channel' => StripeChannel::NAME,
            'reference' => 'PISTRIPE01',
            'amount' => 49.50,
            'currency' => 'USD',
            'status' => PaymentIntentStatus::Pending,
        ]);

        $payload = json_encode([
            'id' => 'evt_test_1',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_1',
                    'payment_intent' => 'pi_test_1',
                    'payment_status' => 'paid',
                    'amount_total' => 4950,
                    'currency' => 'usd',
                    'client_reference_id' => $intent->reference,
                    'metadata' => [
                        'reference' => $intent->reference,
                        'order_number' => $order->number,
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $header = $this->signPayload($payload);

        $this->call('POST', '/payments/callback/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_Stripe-Signature' => $header,
        ], $payload)
            ->assertOk()
            ->assertJson(['ok' => true, 'status' => PaymentIntentStatus::Paid->value]);

        $this->assertNotNull($order->fresh()->paid_at);
        $this->assertSame('pi_test_1', $intent->fresh()->transaction_id);

        // 幂等重放仍返回 200
        $this->call('POST', '/payments/callback/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_Stripe-Signature' => $header,
        ], $payload)
            ->assertOk()
            ->assertJson(['ok' => true, 'status' => PaymentIntentStatus::Paid->value]);
    }

    public function test_zero_decimal_currency_jpy_uses_whole_units_and_settles(): void
    {
        $this->assertSame(1000, PaymentReceipt::minorUnits(1000, 'JPY'));
        $this->assertSame(4950, PaymentReceipt::minorUnits(49.50, 'USD'));

        $customer = Customer::factory()->create(['email' => 'jp@example.com']);
        $order = Order::query()->create([
            'customer_id' => $customer->id,
            'number' => 'ORDJPY01',
            'total_price' => 1500,
            'currency' => 'JPY',
            'status' => OrderStatus::New,
            'payment_method' => StripeChannel::NAME,
        ]);
        $intent = ShopPaymentIntent::query()->create([
            'order_id' => $order->id,
            'channel' => StripeChannel::NAME,
            'reference' => 'PIJPY01',
            'amount' => 1500,
            'currency' => 'JPY',
            'status' => PaymentIntentStatus::Pending,
        ]);

        // 校验 initiate() 传给 Stripe 的 unit_amount 为 1500 而非 150000
        $captured = null;
        $sessions = new class($captured)
        {
            public function __construct(public mixed &$captured) {}

            /** @param  array<string, mixed>  $params */
            public function create(array $params): object
            {
                $this->captured = $params;

                return (object) ['url' => 'https://checkout.stripe.com/c/pay/cs_test_jpy'];
            }
        };
        $stripeClient = \Mockery::mock(StripeClient::class);
        $stripeClient->checkout = (object) ['sessions' => $sessions];

        $channel = new StripeChannel(config('shop-payments.channels.stripe'), $stripeClient);
        $init = $channel->initiate($intent, $order);
        $this->assertSame('https://checkout.stripe.com/c/pay/cs_test_jpy', $init->redirectUrl);
        $this->assertSame(1500, $captured['line_items'][0]['price_data']['unit_amount']);
        $this->assertSame('jpy', $captured['line_items'][0]['price_data']['currency']);

        // 校验 async_payment_succeeded 回调按 1500 日元正常入账并派发 OrderPaid
        Event::fake([OrderPaid::class]);
        config(['broadcasting.default' => 'reverb']);

        $payload = json_encode([
            'id' => 'evt_jpy_1',
            'type' => 'checkout.session.async_payment_succeeded',
            'data' => [
                'object' => [
                    'id' => 'cs_jpy_1',
                    'payment_intent' => 'pi_jpy_1',
                    'payment_status' => 'paid',
                    'amount_total' => 1500,
                    'currency' => 'jpy',
                    'metadata' => ['reference' => $intent->reference],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $this->call('POST', '/payments/callback/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_Stripe-Signature' => $this->signPayload($payload),
        ], $payload)
            ->assertOk()
            ->assertJson(['ok' => true, 'status' => PaymentIntentStatus::Paid->value]);

        Event::assertDispatched(OrderPaid::class, fn (OrderPaid $event): bool => $event->orderNumber === 'ORDJPY01' && $event->currency === 'JPY');
    }

    public function test_unpaid_async_and_unrelated_events_return_200_ignored(): void
    {
        $unpaid = json_encode([
            'id' => 'evt_unpaid',
            'type' => 'checkout.session.completed',
            'data' => ['object' => ['id' => 'cs_u', 'payment_status' => 'unpaid']],
        ], JSON_THROW_ON_ERROR);

        $this->call('POST', '/payments/callback/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_Stripe-Signature' => $this->signPayload($unpaid),
        ], $unpaid)
            ->assertOk()
            ->assertJson(['ok' => true, 'ignored' => true, 'reason' => 'awaiting_payment']);

        $unrelated = json_encode([
            'id' => 'evt_other',
            'type' => 'customer.updated',
            'data' => ['object' => ['id' => 'cus_1']],
        ], JSON_THROW_ON_ERROR);

        $this->call('POST', '/payments/callback/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_Stripe-Signature' => $this->signPayload($unrelated),
        ], $unrelated)
            ->assertOk()
            ->assertJson(['ok' => true, 'ignored' => true, 'reason' => 'unsupported_event']);
    }

    public function test_pennant_stripe_flag_tracks_channel_config(): void
    {
        config([
            'cashier.secret' => '',
            'cashier.webhook.secret' => '',
            'shop-payments.channels.stripe.enabled' => true,
            'shop-payments.channels.stripe.secret' => self::SECRET,
            'shop-payments.channels.stripe.webhook_secret' => self::WEBHOOK_SECRET,
        ]);
        Feature::purge();

        $this->assertTrue(Feature::active('stripe-payments'));
    }

    private function signPayload(string $payload): string
    {
        $timestamp = now()->getTimestamp();
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, self::WEBHOOK_SECRET);

        return "t={$timestamp},v1={$signature}";
    }
}
