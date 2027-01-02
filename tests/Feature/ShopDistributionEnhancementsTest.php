<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Distribution\DistAgentLevel;
use App\Models\Distribution\DistMemberStat;
use App\Models\Distribution\DistOrderCommission;
use App\Models\Distribution\DistSetting;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Models\Shop\ShopCustomerGroup;
use App\Support\AppModules;
use App\Support\Distribution\DistributionCommissionService;
use App\Support\Distribution\DistributionLedgerService;
use App\Support\Distribution\DistributionTaxService;
use App\Support\Distribution\DistributionTreeService;
use App\Support\Distribution\DistributionWithdrawalService;
use App\Support\Shop\Checkout\ShopOrderCanceller;
use App\Support\Shop\Checkout\ShopOrderRewarder;
use App\Support\Shop\ShopOrderDirectActions;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ShopDistributionEnhancementsTest extends TestCase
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
            'base_mode' => 'profit',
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
            'auto_become_distributor' => false,
            'allow_transfer_to_wallet' => true,
            'allow_group_buy' => false,
            'allow_seckill' => false,
            'require_tax_over_threshold' => true,
        ]);
    }

    public function test_profit_falls_back_to_product_cost_and_respects_rate_override(): void
    {
        $partnerLevel = DistAgentLevel::query()->where('slug', 'partner')->firstOrFail(); // 30%
        $parent = $this->makeMember('p_cost', true, (int) $partnerLevel->id);
        $buyer = $this->makeMember('b_cost');
        DistributionTreeService::bind((int) $buyer->id, (int) $parent->id);

        // 仅填既有 products.cost = 40，cost_price 为空；单品封顶 10%
        $product = Product::query()->create([
            'name' => 'Profit Item',
            'slug' => 'profit-item-'.uniqid(),
            'sku' => 'PRF-'.uniqid(),
            'price' => 100.00,
            'cost' => 40.00,
            'qty' => 10,
            'is_visible' => true,
            'dist_enabled' => true,
            'dist_rate_override' => 10.00,
        ]);
        $order = $this->makeOrder($buyer, $product, 100.00);
        DistributionCommissionService::onOrderPaid($order);

        $comm = DistOrderCommission::query()->where('order_id', $order->id)->firstOrFail();
        // 毛利基数 = 100 - 40 = 60；封顶 10% => 佣金 6.00
        $this->assertSame(60.00, (float) $comm->base_amount);
        $this->assertSame(10.00, (float) $comm->rate);
        $this->assertSame(6.00, (float) $comm->amount);
    }

    public function test_promo_orders_excluded_and_sales_reversed_on_cancel(): void
    {
        $bronze = DistAgentLevel::query()->where('slug', 'bronze')->firstOrFail(); // 12%
        $parent = $this->makeMember('p_promo', true, (int) $bronze->id);
        $buyer = $this->makeMember('b_promo');
        DistributionTreeService::bind((int) $buyer->id, (int) $parent->id);

        $product = Product::query()->create([
            'name' => 'Promo Item',
            'slug' => 'promo-item-'.uniqid(),
            'sku' => 'PRM-'.uniqid(),
            'price' => 100.00,
            'cost' => 0.00,
            'qty' => 10,
            'is_visible' => true,
            'dist_enabled' => true,
        ]);

        // 拼团/秒杀订单在关闭开关时不分佣
        $seckillOrder = $this->makeOrder($buyer, $product, 100.00, seckillId: 99);
        DistributionCommissionService::onOrderPaid($seckillOrder);
        $this->assertSame(0, DistOrderCommission::query()->where('order_id', $seckillOrder->id)->count());

        // 普通订单签收后累计业绩 -> 售后取消后业绩与成长值应回滚
        $normalOrder = $this->makeOrder($buyer, $product, 100.00);
        DistributionCommissionService::onOrderPaid($normalOrder);
        $normalOrder->forceFill(['status' => OrderStatus::Shipped])->save();
        ShopOrderDirectActions::confirmOrder($normalOrder);

        $this->assertSame(100.00, (float) $buyer->fresh()->total_spent);
        $this->assertSame(100.00, (float) DistMemberStat::query()->find($parent->id)?->team_sales);

        ShopOrderCanceller::cancel($normalOrder->fresh(), '签收后退货');
        $this->assertSame(0.00, (float) $buyer->fresh()->total_spent);
        $this->assertSame(0.00, (float) DistMemberStat::query()->find($parent->id)?->team_sales);
    }

    public function test_member_points_rate_tax_gate_and_reconcile_command(): void
    {
        $vip = ShopCustomerGroup::query()->create([
            'name' => 'VIP 2x',
            'discount_percent' => 95,
            'level_rank' => 1,
            'points_rate' => 2.00,
            'is_active' => true,
        ]);
        $member = $this->makeMember('vip_pts');
        $member->forceFill(['customer_group_id' => $vip->id])->save();

        $product = Product::query()->create([
            'name' => 'Points Item',
            'slug' => 'pts-item-'.uniqid(),
            'sku' => 'PTS-'.uniqid(),
            'price' => 50.00,
            'qty' => 10,
            'is_visible' => true,
        ]);
        $order = $this->makeOrder($member, $product, 50.00);
        $order->forceFill(['status' => OrderStatus::Delivered])->save();
        ShopOrderRewarder::rewardOnDelivered($order);
        $this->assertSame(100, (int) $member->fresh()->points);

        // 未签署 FTC 协议时外部提现被拦截；签署后仍受 $600 阈值验税拦截；审核通过后可提现
        DistributionLedgerService::addPending((int) $member->id, 650.00, 'rec:p1', null, 'p1');
        DistributionLedgerService::settleToAvailable((int) $member->id, 650.00, 'rec:s1', null, 's1');

        try {
            DistributionWithdrawalService::apply($member, 50.00, 'bank', 'ACH 9999');
            $this->fail('Should block external withdrawal without FTC agreement');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        \App\Support\Distribution\DistributionAgreementService::record($member, '127.0.0.1');

        try {
            DistributionWithdrawalService::apply($member, 50.00, 'bank', 'ACH 9999');
            $this->fail('Should block external withdrawal without verified tax profile');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $profile = DistributionTaxService::saveProfile($member, [
            'tax_form_type' => 'w9',
            'legal_name' => 'VIP LLC',
            'tax_id' => '987-65-4321',
        ]);
        $profile->forceFill(['status' => 'verified', 'verified_at' => now()])->save();

        $wd = DistributionWithdrawalService::apply($member, 50.00, 'bank', 'ACH 9999');
        $this->assertSame(50.00, (float) $wd->amount);

        // 复式账本与闭合表对账应 0 误差通过
        $this->artisan('distribution:reconcile')->assertExitCode(0);
    }

    private function makeMember(string $prefix, bool $isDistributor = false, ?int $levelId = null): Customer
    {
        $customer = Customer::query()->create([
            'name' => $prefix,
            'email' => $prefix.'-'.uniqid().'@example.test',
            'password' => 'Secret#1234',
            'phone' => '5550009',
            'is_distributor' => $isDistributor,
            'dist_agent_level_id' => $levelId,
        ]);
        DistributionTreeService::ensureNode((int) $customer->id);

        return $customer;
    }

    private function makeOrder(Customer $buyer, Product $product, float $price, ?int $seckillId = null): Order
    {
        $order = Order::query()->create([
            'customer_id' => $buyer->id,
            'number' => 'JQ'.now()->format('ymdHis').strtoupper(substr(uniqid(), -4)),
            'total_price' => $price,
            'currency' => 'USD',
            'status' => OrderStatus::Processing,
            'paid_at' => now(),
            'seckill_id' => $seckillId,
        ]);
        $order->orderItems()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'qty' => 1,
            'unit_price' => $price,
        ]);

        return $order;
    }
}
