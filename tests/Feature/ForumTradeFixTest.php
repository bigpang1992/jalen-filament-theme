<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ProductKind;
use App\Filament\Resources\Shop\Banners\Pages\CreateShopBanner;
use App\Filament\Resources\Shop\Orders\Pages\EditOrder;
use App\Filament\Resources\Shop\Orders\Pages\ListOrders;
use App\Filament\Resources\Shop\Orders\Schemas\OrderEditGuard;
use App\Models\Comment;
use App\Models\Forum\ForumMembership;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumSensitiveWord;
use App\Models\Forum\ForumThread;
use App\Models\Forum\ForumThreadPurchase;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\Product;
use App\Models\Shop\ShopAfterSale;
use App\Models\Shop\ShopBanner;
use App\Models\Shop\ShopCoupon;
use App\Models\Shop\ShopGroup;
use App\Models\Shop\ShopVirtualCode;
use App\Support\Forum\ForumAuthorIncome;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumMemberships;
use App\Support\Forum\ForumPaidThreads;
use App\Support\Forum\ForumPosting;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumRewards;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\ForumThreadInput;
use App\Support\Shop\Fulfillment\FulfillmentRegistry;
use App\Support\Shop\Fulfillment\FulfillmentStrategy;
use App\Support\Shop\Payment\PaymentRegistry;
use App\Support\Shop\ShopAfterSales;
use App\Support\Shop\ShopCsv;
use App\Support\Shop\ShopDigital;
use App\Support\Shop\ShopForumAccount;
use App\Support\Shop\ShopFulfillment;
use App\Support\Shop\ShopGroupJoin;
use App\Support\Shop\ShopLink;
use App\Support\Shop\ShopOrderTransitions;
use App\Support\Shop\ShopRefunds;
use App\Support\ShopCatalog;
use App\Support\ShopCheckout;
use App\Support\ShopCouponBook;
use App\Support\ShopPoints;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\DeadlockException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Once;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Tests\ForumAdminTestCase;

class ForumTradeFixTest extends ForumAdminTestCase
{
    private const ADDRESS = ['name' => '买家', 'phone' => '13800000000', 'city' => '演示市', 'street' => '演示路 1 号'];

    protected function tearDown(): void
    {
        FulfillmentRegistry::flush();
        $this->app['env'] = 'testing';
        parent::tearDown();
    }

    public function test_concurrency_errors_are_rethrown(): void
    {
        $order = $this->rawOrder($this->member('deadlock'), [$this->product('forum-ebook')], ['paid_at' => now()]);
        FulfillmentRegistry::register(new class implements FulfillmentStrategy
        {
            public function kind(): ProductKind
            {
                return ProductKind::Virtual;
            }

            public function reserve(Order $order, OrderItem $item, Product $product): void {}

            public function deliver(Customer $customer, OrderItem $item, Product $product, float $paid): string
            {
                throw new RuntimeException('Lock wait timeout exceeded; try restarting transaction');
            }

            public function revoke(array $itemIds): void {}
        });

        $this->expectException(DeadlockException::class);
        ShopFulfillment::fulfill($order);
    }

    public function test_membership_priority_and_far_future_dates(): void
    {
        $buyer = $this->member('priority');
        $month = $this->product('forum-vip-month');
        $year = $this->product('forum-vip-year');
        $month->membershipPlan->forceFill(['priority' => 10])->save();
        $order = $this->rawOrder($buyer, [$year, $month]);
        ForumMemberships::grant($buyer, $year->membershipPlan, $this->item($order, $year));
        ForumMemberships::grant($buyer, $month->membershipPlan, $this->item($order, $month));
        Once::flush();
        $this->assertSame($month->membership_plan_id, ForumMemberships::activePlan($buyer->id)->id);

        $row = ForumMembership::query()->firstOrFail();
        $row->forceFill(['ends_at' => '2045-01-01 00:00:00'])->save();
        $this->assertSame(2045, $row->fresh()->ends_at->year);
        $this->assertTrue(collect(Schema::getIndexes('forum_memberships'))->contains(fn (array $index): bool => $index['columns'] === ['customer_id', 'revoked_at', 'ends_at']));
        $this->get($this->adminUrl('forum/membership-plans'))->assertOk()->assertSee(__('forum_commerce.plan_priority'), false);
    }

    public function test_after_sale_before_shipping_and_return_targeting(): void
    {
        $buyer = $this->member('mixedfix');
        $this->login($buyer);
        $towel = $this->product('cotton-towel');
        $ebook = $this->product('forum-ebook');
        $this->add($towel);
        $this->add($ebook);
        $order = $this->place();
        $physical = $this->item($order, $towel);

        $this->post('/orders/'.$order->number.'/after-sale', ['type' => 'return', 'reason' => 'x', 'order_item_id' => $physical->id])->assertSessionHas('shop_error');
        $this->post('/orders/'.$order->number.'/after-sale', ['type' => 'refund', 'reason' => 'x', 'order_item_id' => $physical->id])->assertSessionHas('shop_ok');
        $sale = ShopAfterSale::query()->firstOrFail();
        ShopOrderTransitions::cancelAfterSale($sale);
        $this->assertValidationFails(fn () => ShopOrderTransitions::cancelAfterSale($sale));

        ForumSettings::save(['digital_after_sale' => ForumSettings::AFTER_SALE_NONE]);
        $order->update(['status' => OrderStatus::Shipped]);
        $this->assertFalse(ShopAfterSales::canApplyWhole($order->fresh()));
        $this->get('/orders/'.$order->number)->assertOk()->assertSee(__('forum_commerce.whole_order_blocked'), false);

        $first = $this->returnSale($order, 'ASR1');
        $second = $this->returnSale($order, 'ASR2');
        $payload = ['return_express_company' => '演示快递', 'return_express_no' => 'NO1'];
        $this->post('/orders/'.$order->number.'/after-sale/return', $payload)->assertSessionHasErrors('after_sale_id');
        $this->post('/orders/'.$order->number.'/after-sale/return', [...$payload, 'after_sale_id' => $first->id])->assertSessionHas('shop_ok');
        $this->assertSame('NO1', $first->fresh()->return_express_no);
        $this->assertNull($second->fresh()->return_express_no);

        ShopOrderTransitions::confirm($order);
        $this->assertValidationFails(fn () => ShopOrderTransitions::confirm($order));
    }

    public function test_code_import_validation(): void
    {
        $code = $this->product('forum-gift-code');
        $before = (int) $code->qty;
        $this->assertSame(1, ShopDigital::importCodes($code, ['NEW-1', 'new-1', 'demo-gift-0001', ' ']));
        $this->assertSame($before + 1, (int) $code->fresh()->qty);

        $this->assertValidationFails(fn () => ShopDigital::importCodes($code, ['OK-2', str_repeat('a', 256)]));
        $this->assertFalse(ShopVirtualCode::query()->where('code', 'OK-2')->exists());
    }

    public function test_digital_checkout_replay_skips_address_validation(): void
    {
        $this->login($this->member('replay'));
        $this->add($this->product('forum-ebook'));
        $key = \App\Support\ShopCheckoutIdempotency::issueForCheckout();
        $payload = ['payment_method' => 'demo_online', 'idempotency_key' => $key];
        $this->post('/checkout', $payload)->assertSessionHas('shop_ok');
        $order = Order::query()->latest('id')->firstOrFail();

        $this->post('/checkout', $payload)->assertRedirect('/checkout/success/'.$order->number);
        $this->assertSame(1, Order::query()->count());
    }

    public function test_item_refund_returns_points_and_claws_back_rewards(): void
    {
        $buyer = $this->member('pointsfix');
        ShopPoints::add($buyer, 1000, 'adjust');
        ForumRewards::changeCredit($buyer->id, 1000, ForumRewards::ADJUST, 'adjust:fix');
        $this->login($buyer);
        $towel = $this->product('cotton-towel');
        $ebook = $this->product('forum-ebook');
        $this->add($towel);
        $this->add($ebook);
        $this->post('/checkout', [...self::ADDRESS, 'payment_method' => 'demo_online', 'points' => 200, 'forum_credits' => 200])->assertSessionHas('shop_ok');
        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame(200, (int) $order->points_used);
        $this->assertSame(200, (int) $order->forum_credits_used);

        $order->update(['status' => OrderStatus::Delivered]);
        ShopCheckout::rewardOnDelivered($order);
        $awarded = (int) floor((float) $order->total_price);
        $this->assertSame(800 + $awarded, (int) $buyer->fresh()->points);

        $item = ShopRefunds::refundItem($order->id, $this->item($order, $ebook)->id);
        ShopRefunds::refundItem($order->id, $item->id);
        $returned = (int) $item->fresh()->refund_points;
        $this->assertGreaterThan(0, $returned);
        $this->assertLessThan(200, $returned);
        $this->assertSame($returned, (int) $item->fresh()->refund_credits);
        $this->assertSame(800 + $returned, ForumRewards::balance($buyer->id));

        $kept = (int) floor((float) $order->total_price - (float) $item->refund_amount);
        $this->assertSame(800 + $returned + $kept, (int) $buyer->fresh()->points);
        $this->assertSame($kept, (int) ForumProfiles::for($buyer)->fresh()->exp);

        ShopCheckout::cancel($order);
        $this->assertSame(1000, (int) $buyer->fresh()->points);
        $this->assertSame(1000, ForumRewards::balance($buyer->id));
        $this->assertSame(0, (int) ForumProfiles::for($buyer)->fresh()->exp);
    }

    public function test_reward_base_excludes_refunded_items(): void
    {
        $buyer = $this->member('basefix');
        $towel = $this->product('cotton-towel');
        $lamp = $this->product('desk-lamp');
        $order = $this->rawOrder($buyer, [$towel, $lamp], ['paid_at' => now()]);
        $item = ShopRefunds::refundItem($order->id, $this->item($order, $towel)->id);
        $order->update(['status' => OrderStatus::Delivered]);
        ShopCheckout::rewardOnDelivered($order);

        $this->assertSame((int) floor((float) $order->total_price - (float) $item->refund_amount), (int) $buyer->fresh()->points);
    }

    public function test_admin_unlisting_price_ceiling_and_author_debt(): void
    {
        $author = $this->member('fixauthor');
        $thread = $this->paidThread($author);
        ForumPaidThreads::setListed($thread, false);
        $this->login($author);
        $this->post('/forum/commerce/threads/'.$thread->id.'/listing', ['listed' => 1])->assertSessionHasErrors('forum');
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertSee(__('forum_commerce.admin_unlisted'), false);
        $this->assertTrue((bool) $thread->fresh()->paid_unlisted);
        $this->post('/forum/edit/'.$thread->id, ['title' => $thread->title, 'body' => '正文', 'price' => 0])->assertSessionHasErrors('forum');
        $this->assertSame((float) $thread->price, (float) $thread->fresh()->price);
        ForumPaidThreads::setListed($thread, true);
        $this->assertFalse(ForumPaidThreads::isAdminUnlisted($thread->fresh()));

        ForumSettings::save(['paid_thread_max_price' => 0]);
        $this->assertSame(100000, ForumPaidThreads::PRICE_CEILING);
        $this->assertValidationFails(fn () => ForumPaidThreads::reprice($thread, 100000.01));

        $product = $thread->fresh()->paidProduct;
        $first = $this->rawOrder($this->member('debt1'), [$product], ['paid_at' => now()]);
        ShopFulfillment::fulfill($first);
        $share = (float) ForumThreadPurchase::query()->firstOrFail()->author_share;
        Customer::query()->whereKey($author->id)->update(['balance' => 0]);
        ShopCheckout::cancel($first);
        $this->assertEquals($share, ForumAuthorIncome::debt($author->id));

        ShopFulfillment::fulfill($this->rawOrder($this->member('debt2'), [$product], ['paid_at' => now()]));
        $this->assertEquals(0, ForumAuthorIncome::debt($author->id));
        $this->assertEquals(0, (float) $author->fresh()->balance);
    }

    public function test_demo_payment_is_off_in_production(): void
    {
        $buyer = $this->member('demofix');
        $this->login($buyer);
        $order = $this->rawOrder($buyer, [$this->product('cotton-towel')]);
        $this->post('/orders/'.$order->number.'/pay')->assertSessionHas('shop_error', __('forum_commerce.error_channel'));
        $this->assertNull($order->fresh()->paid_at);

        $this->app['env'] = 'production';
        config(['shop-payments.channels.demo_online.enabled' => null]);
        $this->assertNull(PaymentRegistry::find('demo_online'));
        config(['shop-payments.channels.demo_online.enabled' => true]);
        $this->assertNotNull(PaymentRegistry::find('demo_online'));

        $author = $this->member('demoauthor');
        $thread = $this->paidThread($author);
        $demo = $this->rawOrder($buyer, [$thread->paidProduct], ['paid_at' => now()]);
        ShopFulfillment::fulfill($demo);
        $this->assertEquals(0, (float) ForumThreadPurchase::query()->firstOrFail()->author_share);
        ShopCheckout::cancel($demo);
        $this->assertEquals(0, (float) $buyer->fresh()->balance);
        $this->assertEquals(0, (float) $author->fresh()->balance);
    }

    public function test_group_completion_keeps_shipped_orders(): void
    {
        $towel = $this->product('cotton-towel');
        $group = ShopGroup::query()->create(['number' => 'GFIX1', 'product_id' => $towel->id, 'need_size' => 2, 'price' => 10, 'status' => 'open', 'expires_at' => now()->addDay()]);
        $a = $this->member('groupa');
        $b = $this->member('groupb');
        $first = $this->rawOrder($a, [$towel], ['status' => OrderStatus::Processing, 'group_id' => $group->id]);
        $second = $this->rawOrder($b, [$towel], ['status' => OrderStatus::Processing, 'group_id' => $group->id]);
        ShopGroupJoin::join($group->id, $a, $first);

        Livewire::test(ListOrders::class)->assertActionHidden(TestAction::make('ship')->table($first));
        $first->update(['status' => OrderStatus::Shipped]);
        ShopGroupJoin::join($group->id, $b, $second);
        $this->assertSame(OrderStatus::Shipped, $first->fresh()->status);
        $this->assertSame(OrderStatus::New, $second->fresh()->status);
    }

    public function test_logout_clears_shop_session(): void
    {
        $buyer = $this->member('logoutfix');
        $this->login($buyer);
        $this->add($this->product('cotton-towel'));
        $order = $this->place();
        $this->add($this->product('cotton-towel'));

        $this->post('/logout')->assertRedirect();
        $this->assertNull(session('shop_last_order'));
        $this->assertNull(session('shop_cart'));

        $this->withSession(['shop_last_order' => $order->number])->get('/orders/'.$order->number)->assertNotFound();
    }

    public function test_admin_order_edit_is_guarded(): void
    {
        $buyer = $this->member('editfix');
        $other = $this->member('editother');
        $this->login($buyer);
        $this->add($this->product('cotton-towel'));
        $order = $this->place();

        $page = Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->assertActionHidden('replicate')
            ->assertFormFieldDisabled('customer_id')
            ->assertFormFieldDisabled('payment_method')
            ->assertFormFieldDisabled('items');
        $page->set('data.customer_id', $other->id)->set('data.payment_method', 'wallet')->set('data.status', 'processing')->call('save');
        $fresh = $order->fresh();
        $this->assertSame($buyer->id, (int) $fresh->customer_id);
        $this->assertSame('demo_online', $fresh->payment_method);
        $this->assertSame(1, $fresh->orderItems()->count());
        $this->assertSame(OrderStatus::Processing, $fresh->status);

        $this->assertValidationFails(fn () => OrderEditGuard::save($fresh, ['status' => 'cancelled']));
        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
    }

    public function test_coupon_limits(): void
    {
        $coupon = ShopCoupon::query()->create(['code' => 'FIX1', 'name' => 'fix', 'type' => 'fixed', 'value' => 5, 'total' => 1]);
        $stale = $coupon->fresh();
        $buyer = $this->member('couponfix');
        $this->assertFalse(ShopCouponBook::canUse(null, $coupon));
        $this->assertTrue(ShopCouponBook::claim($buyer, $coupon));
        $this->assertFalse(ShopCouponBook::claim($this->member('couponlate'), $stale));

        $order = $this->rawOrder($buyer, [$this->product('cotton-towel')]);
        DB::transaction(fn () => ShopCouponBook::redeem($order, $buyer, $buyer, 'FIX1'));
        $this->assertSame($coupon->id, (int) $order->fresh()->coupon_id);
        $this->assertValidationFails(fn () => DB::transaction(fn () => ShopCouponBook::redeem($order, $buyer, $buyer, 'FIX1')));
    }

    public function test_address_limit_and_throttle(): void
    {
        $buyer = $this->member('addrfix');
        $this->login($buyer);
        for ($i = 0; $i < ShopForumAccount::MAX_ADDRESSES; $i++) {
            $this->assertTrue(ShopForumAccount::addAddress($buyer, self::ADDRESS));
        }
        $this->post('/account/addresses', self::ADDRESS)->assertSessionHas('shop_error');
        $this->assertSame(ShopForumAccount::MAX_ADDRESSES, $buyer->shopAddresses()->count());

        for ($i = 0; $i < 5; $i++) {
            $this->post('/account/password', []);
        }
        $this->post('/account/password', [])->assertStatus(429);
    }

    public function test_links_and_csv_are_sanitized(): void
    {
        URL::defaults(['locale' => 'zh_CN']);
        foreach (['javascript:alert(1)', 'JaVaScRiPt:alert(1)', '//evil.example', '/\\evil.example', 'data:text/html,x'] as $bad) {
            $this->assertFalse(ShopLink::isSafe($bad), $bad);
            $this->assertSame(route('front.cms.products'), ShopCatalog::frontUrl($bad));
        }
        $this->assertTrue(ShopLink::isSafe('/products?category=food'));
        $this->assertSame('https://example.com/a', ShopCatalog::frontUrl('https://example.com/a'));
        $this->assertValidationFails(fn () => ShopBanner::query()->create(['title' => 'x', 'url' => 'javascript:alert(1)']));
        Livewire::test(CreateShopBanner::class)->fillForm(['title' => 'x', 'url' => 'javascript:alert(1)'])->call('create')->assertHasFormErrors(['url']);

        $this->assertSame("'=1+1", ShopCsv::cell('=1+1'));
        $this->assertSame("'@SUM(A1)", ShopCsv::cell('@SUM(A1)'));
        $this->assertSame('13800000000', ShopCsv::cell('13800000000'));

        $this->rawOrder($this->member('csvfix'), [$this->product('cotton-towel')], ['paid_at' => now(), 'receiver_name' => '=HYPERLINK("x")']);
        Livewire::test(ListOrders::class)->callAction('export')->assertFileDownloaded();
    }

    public function test_reviews_follow_forum_rules(): void
    {
        $buyer = $this->member('reviewfix');
        $buyer->forceFill(['name' => 'RealShopName'])->save();
        $towel = $this->product('cotton-towel');
        $order = $this->rawOrder($buyer, [$towel], ['status' => OrderStatus::Delivered]);
        ForumSensitiveWord::query()->create(['word' => 'badword', 'action' => ForumSensitiveWord::REPLACE, 'replacement' => 'ok', 'is_active' => true]);
        $profile = ForumProfiles::for($buyer);
        $payload = ['product_id' => $towel->id, 'rating' => 5, 'content' => 'nice badword'];

        $profile->forceFill(['status' => ForumProfile::MUTED])->save();
        $this->login($buyer)->post('/orders/'.$order->number.'/review', $payload)->assertSessionHas('shop_error', __('front.forum.error_muted'));
        $profile->forceFill(['status' => ForumProfile::ACTIVE])->save();
        $this->login($buyer)->post('/orders/'.$order->number.'/review', $payload)->assertSessionHas('shop_ok');
        $this->post('/orders/'.$order->number.'/review', $payload)->assertSessionHas('shop_error', __('forum_commerce.error_reviewed'));
        $this->assertSame(['nice ok'], Comment::query()->where('order_id', $order->id)->pluck('content')->all());

        auth('shop')->logout();
        $this->get('/products/cotton-towel')->assertOk()->assertSee('reviewfix', false)->assertDontSee('RealShopName', false);
    }

    private function product(string $slug): Product
    {
        return Product::query()->where('slug', $slug)->firstOrFail();
    }

    private function add(Product $product): void
    {
        $this->post('/cart', ['product_id' => $product->id, 'qty' => 1])->assertRedirect();
    }

    private function place(): Order
    {
        $this->post('/checkout', [...self::ADDRESS, 'payment_method' => 'demo_online'])->assertSessionHas('shop_ok');

        return Order::query()->latest('id')->firstOrFail();
    }

    private function item(Order $order, Product $product): OrderItem
    {
        return $order->orderItems()->where('product_id', $product->id)->firstOrFail();
    }

    /** @param  list<Product>  $products */
    private function rawOrder(Customer $buyer, array $products, array $extra = []): Order
    {
        $order = Order::query()->create([
            'customer_id' => $buyer->id,
            'number' => 'F'.uniqid(),
            'total_price' => array_sum(array_map(fn (Product $p): float => (float) $p->price, $products)),
            'currency' => 'CNY',
            'shipping_price' => 0,
            'delivery_type' => 'express',
            'status' => OrderStatus::New,
            'payment_method' => 'demo_online',
            ...$extra,
        ]);
        foreach ($products as $product) {
            OrderItem::query()->create([
                'order_id' => $order->id, 'product_id' => $product->id, 'product_name' => $product->name,
                'qty' => 1, 'unit_price' => $product->price, 'product_kind' => $product->product_kind,
            ]);
        }

        return $order->fresh();
    }

    private function returnSale(Order $order, string $number): ShopAfterSale
    {
        return ShopAfterSale::query()->create([
            'number' => $number, 'order_id' => $order->id, 'customer_id' => $order->customer_id,
            'type' => 'return', 'status' => 'approved', 'reason' => 'x', 'amount' => 1,
        ]);
    }

    private function paidThread(Customer $author): ForumThread
    {
        return ForumPosting::createThread(ForumProfiles::for($author), ForumBoards::findBySlug('guides'), new ForumThreadInput(
            title: '修复测试专栏',
            body: 'HIDDENBODY',
            price: 10,
            preview: '预览',
        ))->fresh();
    }

    private function assertValidationFails(callable $run): void
    {
        try {
            $run();
        } catch (ValidationException) {
            $this->addToAssertionCount(1);

            return;
        }
        $this->fail('Expected ValidationException');
    }
}
