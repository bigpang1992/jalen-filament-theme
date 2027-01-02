<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CountryCode;
use App\Enums\Distribution\CommissionSourceType;
use App\Enums\Distribution\CommissionStatus;
use App\Enums\Distribution\DividendPoolStatus;
use App\Enums\Distribution\RegionLevel;
use App\Enums\Distribution\WithdrawalStatus;
use App\Enums\OrderStatus;
use App\Models\Distribution\DistAccount;
use App\Models\Distribution\DistAgentLevel;
use App\Models\Distribution\DistDividendPool;
use App\Models\Distribution\DistMemberStat;
use App\Models\Distribution\DistOrderCommission;
use App\Models\Distribution\DistRegion;
use App\Models\Distribution\DistRegionAgent;
use App\Models\Distribution\DistRelationLog;
use App\Models\Distribution\DistSetting;
use App\Models\Distribution\DistTaxProfile;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Models\Shop\ShopCustomerGroup;
use App\Support\AppModules;
use App\Support\Distribution\AgentLevelService;
use App\Support\Distribution\DistributionCommissionService;
use App\Support\Distribution\DistributionDividendService;
use App\Support\Distribution\DistributionLedgerService;
use App\Support\Distribution\DistributionTaxService;
use App\Support\Distribution\DistributionTreeService;
use App\Support\Distribution\DistributionWithdrawalService;
use App\Support\Distribution\MemberLevelService;
use App\Support\Distribution\UsRegionNormalizer;
use App\Support\Shop\Checkout\ShopOrderCanceller;
use App\Support\Shop\ShopOrderDirectActions;
use App\Support\Shop\ShopRegistration;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Once;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ShopDistributionTest extends TestCase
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
        ]);
    }

    public function test_baseline_seeds_us_states_and_levels(): void
    {
        $this->assertSame(1, DistRegion::query()->where('code', 'US')->count());
        $this->assertSame(51, DistRegion::query()->where('level', RegionLevel::State->value)->count());
        $this->assertTrue(DistAgentLevel::query()->count() >= 4);
    }

    public function test_tree_bind_cycle_prevention_and_atomic_reassign(): void
    {
        $a = $this->makeMember('a');
        $b = $this->makeMember('b');
        $c = $this->makeMember('c');
        $d = $this->makeMember('d');
        $x = $this->makeMember('x');

        DistributionTreeService::bind((int) $b->id, (int) $a->id);
        DistributionTreeService::bind((int) $c->id, (int) $b->id);
        DistributionTreeService::bind((int) $d->id, (int) $c->id);

        $this->assertSame([(int) $c->id, (int) $b->id, (int) $a->id], DistributionTreeService::ancestorIds((int) $d->id));
        $this->assertSame(3, (int) DistMemberStat::query()->find($a->id)?->team_count);

        // 禁止将上级改为自己的下级
        try {
            DistributionTreeService::reassign((int) $a->id, (int) $d->id, 1, '非法成环');
            $this->fail('Should throw on cycle');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // 将 B 整条子树 (B, C, D) 换线到 X 下
        $affected = DistributionTreeService::reassign((int) $b->id, (int) $x->id, 99, '团队迁移');
        $this->assertSame(3, $affected);
        $this->assertSame((int) $x->id, (int) $b->fresh()->parent_id);
        $this->assertSame([(int) $c->id, (int) $b->id, (int) $x->id], DistributionTreeService::ancestorIds((int) $d->id));
        $this->assertSame(0, (int) DistMemberStat::query()->find($a->id)?->team_count);
        $this->assertSame(3, (int) DistMemberStat::query()->find($x->id)?->team_count);
        $this->assertSame(1, DistRelationLog::query()->where('customer_id', $b->id)->where('action', 'reassign')->count());
    }

    public function test_registration_binds_tree_paths_atomically(): void
    {
        $referrer = $this->makeMember('ref');
        $child = ShopRegistration::create([
            'name' => 'Child',
            'email' => 'child-dist@example.test',
            'phone' => '5550101',
            'password' => 'Secret#1234',
            'invite_code' => $referrer->invite_code,
        ]);

        $this->assertSame((int) $referrer->id, (int) $child->parent_id);
        $this->assertSame([(int) $referrer->id], DistributionTreeService::ancestorIds((int) $child->id));
    }

    public function test_differential_infinite_tree_peer_bonus_and_us_region_commission(): void
    {
        $levels = DistAgentLevel::query()->orderBy('rank')->get()->keyBy('slug');

        $partner = $this->makeMember('partner', true, (int) $levels['partner']->id); // 30%
        $peerPartner = $this->makeMember('peer_partner', true, (int) $levels['partner']->id); // 30%, peer 2%
        $normalUser = $this->makeMember('skip_me', false, null); // 非分销商紧缩跳过
        $bronze = $this->makeMember('bronze', true, (int) $levels['bronze']->id); // 12%
        $promoter = $this->makeMember('promoter', true, (int) $levels['promoter']->id); // 5%
        $buyer = $this->makeMember('buyer', false, null);

        DistributionTreeService::bind((int) $partner->id, (int) $peerPartner->id);
        DistributionTreeService::bind((int) $normalUser->id, (int) $partner->id);
        DistributionTreeService::bind((int) $bronze->id, (int) $normalUser->id);
        DistributionTreeService::bind((int) $promoter->id, (int) $bronze->id);
        DistributionTreeService::bind((int) $buyer->id, (int) $promoter->id);

        // 美国州与邮编代理
        $ca = DistRegion::query()->where('code', 'US-CA')->firstOrFail();
        $zip = DistRegion::query()->firstOrCreate(
            ['code' => 'US-CA-90001'],
            ['parent_id' => $ca->id, 'level' => RegionLevel::Zip, 'name' => 'Los Angeles 90001', 'state_code' => 'CA', 'zip_code' => '90001', 'is_active' => true],
        );
        $stateAgent = $this->makeMember('state_agent');
        $zipAgent = $this->makeMember('zip_agent');
        DistRegionAgent::query()->create(['region_id' => $ca->id, 'customer_id' => $stateAgent->id, 'rate' => 8.00, 'status' => 'active']);
        DistRegionAgent::query()->create(['region_id' => $zip->id, 'customer_id' => $zipAgent->id, 'rate' => 5.00, 'status' => 'active']);

        $order = $this->makePhysicalOrder($buyer, 100.00, 'California', '90001-1234', 10.00, 5.00);
        // 重复调用验证幂等
        DistributionCommissionService::onOrderPaid($order);
        DistributionCommissionService::onOrderPaid($order);

        // 基数 = 100（不含税10和运费5）
        $commissions = DistOrderCommission::query()->where('order_id', $order->id)->get();
        $this->assertSame(5.00, (float) $commissions->firstWhere('beneficiary_id', $promoter->id)?->amount);
        $this->assertSame(7.00, (float) $commissions->firstWhere('beneficiary_id', $bronze->id)?->amount);
        $this->assertNull($commissions->firstWhere('beneficiary_id', $normalUser->id)); // 被跳过
        $this->assertSame(18.00, (float) $commissions->firstWhere('beneficiary_id', $partner->id)?->amount);
        $this->assertSame(2.00, (float) $commissions->firstWhere('beneficiary_id', $peerPartner->id)?->amount);
        $this->assertSame(CommissionSourceType::Peer, $commissions->firstWhere('beneficiary_id', $peerPartner->id)?->source_type);

        // 极差总额严格 = 30.00（5 + 7 + 18）
        $diffSum = $commissions->where('source_type', CommissionSourceType::Differential)->sum('amount');
        $this->assertSame(30.00, round((float) $diffSum, 2));

        // 区域代理：ZIP 5%，State 极差 3%
        $this->assertSame(5.00, (float) $commissions->firstWhere('beneficiary_id', $zipAgent->id)?->amount);
        $this->assertSame(3.00, (float) $commissions->firstWhere('beneficiary_id', $stateAgent->id)?->amount);
    }

    public function test_lifecycle_settle_after_sale_clawback_and_debt_offset(): void
    {
        $levels = DistAgentLevel::query()->orderBy('rank')->get()->keyBy('slug');
        $parent = $this->makeMember('p1', true, (int) $levels['bronze']->id); // 12%
        $buyer = $this->makeMember('b1');
        DistributionTreeService::bind((int) $buyer->id, (int) $parent->id);

        $order = $this->makePhysicalOrder($buyer, 200.00, 'TX', '75001');
        DistributionCommissionService::onOrderPaid($order);

        $this->assertSame(24.00, (float) DistributionLedgerService::accountFor((int) $parent->id)->pending_amount);

        // 模拟发货 -> 确认收货（同时验证前置状态锁修复）
        $order->forceFill(['status' => OrderStatus::Shipped])->save();
        ShopOrderDirectActions::confirmOrder($order);
        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);

        // 重复确认收货必须抛出异常
        try {
            ShopOrderDirectActions::confirmOrder($order->fresh());
            $this->fail('Duplicate confirmOrder must fail');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // 未过 14 天冻结期不可结算
        $this->assertSame(0, DistributionCommissionService::settleDue());

        // 推进可结算时间后完成结算
        DistOrderCommission::query()->where('order_id', $order->id)->update(['settle_after_at' => now()->subMinute()]);
        $this->assertSame(1, DistributionCommissionService::settleDue());
        $acc = DistAccount::query()->findOrFail($parent->id);
        $this->assertSame(0.00, (float) $acc->pending_amount);
        $this->assertSame(24.00, (float) $acc->available_amount);

        // 先提现 20 到商城余额，只剩 4 可提现
        $wd = DistributionWithdrawalService::apply($parent, 20.00, 'wallet');
        $this->assertSame(WithdrawalStatus::Paid, $wd->status);
        $this->assertSame(20.00, (float) $parent->fresh()->balance);

        // 此时发生整单售后取消 -> 追回 24，扣掉可用 4，剩下 20 记入 debt_amount
        ShopOrderCanceller::cancel($order->fresh(), '售后退款');
        $acc = DistAccount::query()->findOrFail($parent->id);
        $this->assertSame(0.00, (float) $acc->available_amount);
        $this->assertSame(20.00, (float) $acc->debt_amount);
        $this->assertSame(CommissionStatus::ClawedBack, DistOrderCommission::query()->where('order_id', $order->id)->first()?->status);

        // 后续分红入账 30，自动抵扣 20 欠款，实入 10
        DistributionLedgerService::creditAvailable((int) $parent->id, 30.00, 'test:offset:1', 'dividend', '抵扣测试');
        $acc = DistAccount::query()->findOrFail($parent->id);
        $this->assertSame(0.00, (float) $acc->debt_amount);
        $this->assertSame(10.00, (float) $acc->available_amount);
    }

    public function test_dividend_pool_two_phase_and_withdraw_reject(): void
    {
        $levels = DistAgentLevel::query()->orderBy('rank')->get()->keyBy('slug');
        $bronze = $this->makeMember('div_bronze', true, (int) $levels['bronze']->id); // weight 1
        $partner = $this->makeMember('div_partner', true, (int) $levels['partner']->id); // weight 5

        $pool = DistDividendPool::query()->create([
            'period_key' => '2027-01',
            'period_type' => 'monthly',
            'base_amount' => 12000.00,
            'pool_rate' => 5.00,
            'adjustment_amount' => 0.00,
            'status' => DividendPoolStatus::Draft,
        ]);

        $pool = DistributionDividendService::calculatePool($pool);
        $this->assertSame(DividendPoolStatus::PendingReview, $pool->status);
        $this->assertSame(600.00, (float) $pool->pool_amount);
        $this->assertSame(6.00, (float) $pool->total_weight);

        $pool = DistributionDividendService::distributePool($pool, 1);
        $this->assertSame(DividendPoolStatus::Distributed, $pool->status);
        $this->assertSame(100.00, (float) DistributionLedgerService::accountFor((int) $bronze->id)->available_amount);
        $this->assertSame(500.00, (float) DistributionLedgerService::accountFor((int) $partner->id)->available_amount);

        // 幂等防重复发放
        DistributionDividendService::distributePool($pool, 1);
        $this->assertSame(500.00, (float) DistributionLedgerService::accountFor((int) $partner->id)->available_amount);

        // 提现冻结与驳回解冻
        $wd = DistributionWithdrawalService::apply($partner, 200.00, 'bank', 'ACH ****1234');
        $this->assertSame(300.00, (float) DistributionLedgerService::accountFor((int) $partner->id)->available_amount);
        $this->assertSame(200.00, (float) DistributionLedgerService::accountFor((int) $partner->id)->frozen_amount);

        DistributionWithdrawalService::reject($wd, 1, '账户核验失败');
        $this->assertSame(500.00, (float) DistributionLedgerService::accountFor((int) $partner->id)->available_amount);
        $this->assertSame(0.00, (float) DistributionLedgerService::accountFor((int) $partner->id)->frozen_amount);
    }

    public function test_tax_encryption_and_1099_threshold_report(): void
    {
        $agent = $this->makeMember('tax_agent');
        DistributionTaxService::saveProfile($agent, [
            'tax_form_type' => 'w9',
            'legal_name' => 'John Doe LLC',
            'tax_id' => '123-45-6789',
            'country' => 'US',
            'address' => '100 Main St, LA, CA 90001',
        ]);

        // 数据库原始值绝不能是明文
        $raw = (string) DB::table('dist_tax_profiles')->where('customer_id', $agent->id)->value('tax_id_encrypted');
        $this->assertStringNotContainsString('123456789', $raw);
        $profile = DistTaxProfile::query()->findOrFail($agent->id);
        $this->assertSame('***-**-6789', $profile->maskedTaxId());

        DistributionLedgerService::creditAvailable((int) $agent->id, 650.00, 'tax:div:1', 'dividend', '分红');
        $report = DistributionTaxService::annual1099Report((int) now()->year);
        $entry = $report->firstWhere('customer_id', $agent->id);
        $this->assertNotNull($entry);
        $this->assertTrue($entry['threshold_reached']);
        $this->assertSame('***-**-6789', $entry['masked_tax_id']);
    }

    public function test_member_and_agent_level_auto_upgrade_and_us_normalizer(): void
    {
        $this->assertSame('CA', UsRegionNormalizer::normalizeState('california'));
        $this->assertSame('NY', UsRegionNormalizer::normalizeState('NY'));
        $this->assertSame('90001', UsRegionNormalizer::normalizeZip('90001-1234'));

        $vip = ShopCustomerGroup::query()->create([
            'name' => 'VIP Gold',
            'discount_percent' => 90,
            'level_rank' => 2,
            'upgrade_mode' => 'spend',
            'min_spend' => 500,
            'maintain_spend' => 300,
            'validity_days' => 30,
            'is_active' => true,
        ]);
        $member = $this->makeMember('vip_test');
        MemberLevelService::recordOrderSpend($member, 600.00);
        $this->assertSame($vip->id, $member->fresh()->customer_group_id);
        $this->assertNotNull($member->fresh()->level_expires_at);

        // 验证保级：未降级，延期
        $member->forceFill(['level_expires_at' => now()->subDay()])->save();
        $this->assertSame(0, MemberLevelService::reconcileExpiredLevels());
        $this->assertSame($vip->id, $member->fresh()->customer_group_id);

        // 代理等级自动晋升检查
        $bronze = DistAgentLevel::query()->where('slug', 'bronze')->firstOrFail();
        $promoter = DistAgentLevel::query()->where('slug', 'promoter')->firstOrFail();
        $agent = $this->makeMember('auto_up', true, (int) $promoter->id);
        for ($i = 0; $i < 5; $i++) {
            $child = $this->makeMember('child_'.$i);
            DistributionTreeService::bind((int) $child->id, (int) $agent->id);
        }
        DistributionTreeService::addSales((int) $agent->id, 500.00);
        DistributionTreeService::addSales((int) $child->id, 1500.00);
        $this->assertSame($bronze->id, AgentLevelService::evaluate($agent->fresh())?->id);
    }

    public function test_front_distribution_center_renders_for_member(): void
    {
        $member = $this->makeMember('front_user');
        $this->actingAs($member, 'shop')
            ->get('/account/distribution')
            ->assertOk();

        // 移动端视图渲染校验
        $this->actingAs($member, 'shop')
            ->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1')
            ->get('/account/distribution')
            ->assertOk();
    }

    private function makeMember(string $prefix, bool $isDistributor = false, ?int $agentLevelId = null): Customer
    {
        $customer = Customer::query()->create([
            'name' => $prefix,
            'email' => $prefix.'-'.uniqid().'@example.test',
            'password' => 'Secret#1234',
            'phone' => '5550001',
            'is_distributor' => $isDistributor,
            'dist_agent_level_id' => $agentLevelId,
        ]);
        DistributionTreeService::ensureNode((int) $customer->id);

        return $customer;
    }

    private function makePhysicalOrder(
        Customer $buyer,
        float $goodsNet,
        string $state,
        string $zip,
        float $tax = 0.00,
        float $shipping = 0.00,
    ): Order {
        $product = Product::query()->create([
            'name' => 'Dist Item '.uniqid(),
            'slug' => 'dist-item-'.uniqid(),
            'sku' => 'DIST-'.strtoupper(uniqid()),
            'price' => $goodsNet,
            'qty' => 100,
            'is_visible' => true,
            'dist_enabled' => true,
        ]);

        $order = Order::query()->create([
            'customer_id' => $buyer->id,
            'number' => 'JQ'.now()->format('ymdHis').strtoupper(substr(uniqid(), -4)),
            'total_price' => $goodsNet + $tax + $shipping,
            'tax_amount' => $tax,
            'shipping_price' => $shipping,
            'currency' => 'USD',
            'status' => OrderStatus::Processing,
            'paid_at' => now(),
        ]);

        $order->orderItems()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'qty' => 1,
            'unit_price' => $goodsNet,
        ]);

        $order->address()->create([
            'country' => CountryCode::Us,
            'street' => '100 Main St',
            'city' => 'Los Angeles',
            'state' => $state,
            'zip' => $zip,
        ]);

        return $order;
    }
}
