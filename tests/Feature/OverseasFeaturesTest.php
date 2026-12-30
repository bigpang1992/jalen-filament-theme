<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\ForumMessageSent;
use App\Events\OrderPaid;
use App\Models\Shop\Customer;
use App\Support\MarketRegion;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Laravel\Pennant\Feature;
use Tests\TestCase;

final class OverseasFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SiteRuntime::setKind(SiteKind::SHOP, false);
        Once::flush();
        Feature::purge();
    }

    public function test_health_endpoint_exposes_overseas_pennant_flags(): void
    {
        config([
            'market.region' => MarketRegion::OVERSEAS,
            'market.cookie_consent.enabled' => null,
            'social-auth.enabled' => false,
            'broadcasting.default' => 'log',
        ]);
        Feature::purge();

        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('features.market_overseas', true)
            ->assertJsonPath('features.cookie_consent', true)
            ->assertJsonPath('features.social_login', false)
            ->assertJsonPath('features.realtime_broadcast', false);
    }

    public function test_cookie_consent_banner_respects_region_and_persists_choice(): void
    {
        config(['market.region' => MarketRegion::OVERSEAS, 'market.cookie_consent.enabled' => null]);

        $this->get('/')->assertOk()->assertSee('/privacy/consent', false);

        $response = $this->post('/privacy/consent', ['choice' => 'essential']);
        $response->assertRedirect();
        $response->assertCookie(MarketRegion::cookieName(), 'essential');

        config(['market.region' => MarketRegion::CN, 'market.cookie_consent.enabled' => null]);
        $this->get('/')->assertOk()->assertDontSee('class="jf-consent"', false);
    }

    public function test_realtime_events_target_customer_private_channels(): void
    {
        $customer = Customer::factory()->create();

        $pmEvent = new ForumMessageSent((int) $customer->id, 10, 20, 99, 'Hello', now()->toIso8601String());
        $this->assertSame('private-forum.customer.'.$customer->id, $pmEvent->broadcastOn()[0]->name);
        $this->assertSame('forum.message.sent', $pmEvent->broadcastAs());

        $orderEvent = new OrderPaid((int) $customer->id, 'ORD100', 'stripe', 'USD', 19.99, now()->toIso8601String());
        $this->assertSame('private-shop.customer.'.$customer->id, $orderEvent->broadcastOn()[0]->name);
        $this->assertSame('shop.order.paid', $orderEvent->broadcastAs());
    }
}
