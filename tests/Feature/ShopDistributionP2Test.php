<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CountryCode;
use App\Enums\OrderStatus;
use App\Models\Distribution\DistAgentLevel;
use App\Models\Distribution\DistApplication;
use App\Models\Distribution\DistOrderCommission;
use App\Models\Distribution\DistRegion;
use App\Models\Distribution\DistRegionAgent;
use App\Models\Distribution\DistRiskFlag;
use App\Models\Distribution\DistSetting;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Support\AppModules;
use App\Support\Distribution\DistributionAgreementService;
use App\Support\Distribution\DistributionCommissionService;
use App\Support\Distribution\DistributionProgressService;
use App\Support\Distribution\DistributionRiskService;
use App\Support\Distribution\DistributionTreeService;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Tests\TestCase;

final class ShopDistributionP2Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        SiteRuntime::setKind(SiteKind::SHOP, false);
        Once::flush();
        AppModules::applyRuntimeConfig();

        DistSetting::query()->updateOrCreate(['id' => 1], [
            'enabled' => true,
            'base_mode' => 'net',
            'max_payout_rate' => 30.00,
            'peer_bonus_rate' => 2.00,
            'peer_bonus_depth' => 1,
            'region_max_rate' => 8.00,
            'settle_days' => 14,
            'cookie_days' => 30,
            'attribution_mode' => 'last',
            'bind_mode' => 'register',
            'self_buy_enabled' => false,
            'min_withdraw' => 10.00,
            'withdraw_fee_rate' => 0.00,
            'tax_threshold' => 600.00,
            'auto_become_distributor' => true,
            'allow_transfer_to_wallet' => true,
            'allow_group_buy' => true,
            'allow_seckill' => true,
            'require_tax_over_threshold' => false,
        ]);
    }

    public function test_csv_region_import_and_county_level_commission(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'us_regions_');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, "state,county,county_fips,zip\nCA,Los Angeles County,06037,90012\n");

        $this->artisan('distribution:import-regions', ['file' => $tmp])->assertExitCode(0);
        @unlink($tmp);

        $county = DistRegion::query()->where('code', 'US-CA-COUNTY-06037')->firstOrFail();
        $zip = DistRegion::query()->where('code', 'US-CA-90012')->firstOrFail();
        $this->assertSame((int) $county->id, (int) $zip->parent_id);

        $countyAgent = $this->makeMember('county_agent', '5551111');
        DistRegionAgent::query()->create([
            'region_id' => $county->id,
            'customer_id' => $countyAgent->id,
            'rate' => 4.00,
            'status' => 'active',
        ]);

        $buyer = $this->makeMember('buyer_la', '5552222');
        $order = $this->makeOrder($buyer, 100.00, 'CA', '90012', '200 Spring St');
        DistributionCommissionService::onOrderPaid($order);

        $comm = DistOrderCommission::query()->where('order_id', $order->id)->where('beneficiary_id', $countyAgent->id)->first();
        $this->assertNotNull($comm);
        $this->assertSame(4.00, (float) $comm->amount);
        $this->assertSame((int) $county->id, (int) $comm->region_id);
    }

    public function test_risk_flags_detect_same_phone_and_same_address(): void
    {
        $bronze = DistAgentLevel::query()->where('slug', 'bronze')->firstOrFail();
        $parent = $this->makeMember('agent_risk', '626-555-0199', true, (int) $bronze->id);
        $parent->shopAddresses()->create([
            'name' => 'Agent',
            'phone' => '6265550199',
            'country' => 'us',
            'state' => 'CA',
            'city' => 'LA',
            'zip' => '90012',
            'street' => '123 Sunset Blvd',
            'is_default' => true,
        ]);

        $buyer = $this->makeMember('buyer_risk', '6265550199');
        DistributionTreeService::bind((int) $buyer->id, (int) $parent->id);
        $order = $this->makeOrder($buyer, 100.00, 'CA', '90012-0001', '123  Sunset Blvd');

        DistributionCommissionService::onOrderPaid($order);
        $created = DistributionRiskService::inspectOrder($order);
        $this->assertSame(2, $created);
        $this->assertSame(0, DistributionRiskService::inspectOrder($order)); // 幂等
        $this->assertSame(2, DistRiskFlag::query()->where('order_id', $order->id)->count());
    }

    public function test_agreement_progress_masked_referrals_and_application(): void
    {
        $promoter = DistAgentLevel::query()->where('slug', 'promoter')->firstOrFail();
        $member = $this->makeMember('agree_user', '5553333', true, (int) $promoter->id);
        $child = $this->makeMember('Alice Wonderland', '5554444');
        DistributionTreeService::bind((int) $child->id, (int) $member->id);

        $progress = DistributionProgressService::nextLevelProgress($member);
        $this->assertNotNull($progress);
        $this->assertSame('bronze', $progress['next_level']->slug);

        $refs = DistributionProgressService::maskedDirectReferrals($member);
        $this->assertCount(1, $refs);
        $this->assertStringContainsString('***', $refs[0]['name']);
        $this->assertStringContainsString('***@', $refs[0]['contact']);

        $this->assertFalse(DistributionAgreementService::hasAgreed($member));
        $this->actingAs($member, 'shop')
            ->post('/account/distribution/agree', ['accept' => '1'])
            ->assertRedirect();
        $this->assertTrue(DistributionAgreementService::hasAgreed($member));

        $ca = DistRegion::query()->where('code', 'US-CA')->firstOrFail();
        $this->actingAs($member, 'shop')
            ->post('/account/distribution/apply', [
                'type' => 'region_agent',
                'region_id' => $ca->id,
                'social_channel' => 'YouTube @demo',
            ])
            ->assertRedirect();
        $this->assertSame(1, DistApplication::query()->where('customer_id', $member->id)->where('type', 'region_agent')->count());
    }

    public function test_frozen_commission_blocks_settlement_but_reverses_on_cancel(): void
    {
        $bronze = DistAgentLevel::query()->where('slug', 'bronze')->firstOrFail();
        $parent = $this->makeMember('agent_frz', '5556666', true, (int) $bronze->id);
        $buyer = $this->makeMember('buyer_frz', '5557777');
        DistributionTreeService::bind((int) $buyer->id, (int) $parent->id);

        $order = $this->makeOrder($buyer, 100.00, 'CA', '90012', '888 Olive St');
        $order->forceFill(['status' => OrderStatus::Delivered, 'delivered_at' => now()->subDays(20)])->save();
        DistributionCommissionService::onOrderPaid($order);

        $comm = DistOrderCommission::query()->where('order_id', $order->id)->firstOrFail();
        $comm->forceFill([
            'status' => \App\Enums\Distribution\CommissionStatus::Frozen,
            'settle_after_at' => now()->subDay(),
        ])->save();

        // 风控冻结到期不可自动结算
        $this->assertSame(0, DistributionCommissionService::settleDue());
        $this->assertSame(\App\Enums\Distribution\CommissionStatus::Frozen, $comm->fresh()->status);

        // 售后取消仍可作废已冻结佣金
        DistributionCommissionService::reverseOrder($order->fresh(), '风控确认刷单取消');
        $this->assertSame(\App\Enums\Distribution\CommissionStatus::Cancelled, $comm->fresh()->status);
    }

    private function makeMember(string $name, string $phone, bool $isDistributor = false, ?int $levelId = null): Customer
    {
        $customer = Customer::query()->create([
            'name' => $name,
            'email' => 'p2-'.uniqid().'@example.test',
            'password' => 'Secret#1234',
            'phone' => $phone,
            'is_distributor' => $isDistributor,
            'dist_agent_level_id' => $levelId,
        ]);
        DistributionTreeService::ensureNode((int) $customer->id);

        return $customer;
    }

    private function makeOrder(Customer $buyer, float $price, string $state, string $zip, string $street): Order
    {
        $product = Product::query()->create([
            'name' => 'P2 Item '.uniqid(),
            'slug' => 'p2-item-'.uniqid(),
            'sku' => 'P2-'.uniqid(),
            'price' => $price,
            'qty' => 20,
            'is_visible' => true,
            'dist_enabled' => true,
        ]);

        $order = Order::query()->create([
            'customer_id' => $buyer->id,
            'number' => 'JQ'.now()->format('ymdHis').strtoupper(substr(uniqid(), -4)),
            'total_price' => $price,
            'currency' => 'USD',
            'status' => OrderStatus::Processing,
            'paid_at' => now(),
        ]);
        $order->orderItems()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'qty' => 1,
            'unit_price' => $price,
        ]);
        $order->address()->create([
            'country' => CountryCode::Us,
            'street' => $street,
            'city' => 'Los Angeles',
            'state' => $state,
            'zip' => $zip,
        ]);

        return $order;
    }
}
