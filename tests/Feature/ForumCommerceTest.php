<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Forum\ForumBoard;
use App\Models\Forum\ForumMembership;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThreadPurchase;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Models\Shop\ShopDigitalDelivery;
use App\Models\Shop\ShopVirtualCode;
use App\Support\AppModules;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumMemberships;
use App\Support\Forum\ForumPosting;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumRewards;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\ForumThreadInput;
use App\Support\Shop\ShopFulfillment;
use App\Support\ShopCheckout;
use App\Support\ShopMember;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Tests\TestCase;

class ForumCommerceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SiteRuntime::setKind(SiteKind::FORUM_SHOP);
        Once::flush();
        AppModules::applyRuntimeConfig();
    }

    public function test_paid_thread_stays_hidden_until_purchased(): void
    {
        $author = $this->member('writer');
        $board = ForumBoards::findBySlug('guides');
        $product = Product::query()->where('slug', 'desk-lamp')->firstOrFail();
        $thread = ForumPosting::createThread(ForumProfiles::for($author), $board, new ForumThreadInput(
            title: '付费专栏测试',
            body: 'SECRETBODY 正文',
            price: 10,
            preview: '公开预览内容',
            productId: $product->id,
        ));
        ForumPosting::reply(ForumProfiles::for($author), $thread, 'SECRETREPLY');

        foreach (['/', '/forum/t/'.$thread->id, '/forum/b/guides', '/search?q='.urlencode('付费专栏'), '/products/desk-lamp', '/sitemap.xml', '/forum/u/'.$author->id] as $path) {
            $this->get($path)->assertOk()->assertDontSee('SECRETBODY', false)->assertDontSee('SECRETREPLY', false);
        }
        $this->get('/search?q=SECRETBODY')->assertOk()->assertDontSee('付费专栏测试', false);
        $this->get('/forum/t/'.$thread->id)->assertSee('公开预览内容', false);
        $this->get('/products/forum-thread-'.$thread->id)->assertNotFound();

        $buyer = $this->member('reader');
        $this->actingAs($buyer, 'shop');
        $this->get('/forum/t/'.$thread->id)->assertDontSee('SECRETBODY', false);
        $this->post('/forum/t/'.$thread->id.'/reply', ['body' => '偷看'])->assertSessionHasErrors('forum');

        $this->post('/forum/t/'.$thread->id.'/buy')->assertRedirect('/checkout');
        $this->get('/checkout')->assertOk()->assertDontSee('value="cash_on_delivery"', false);
        $this->post('/checkout', ['payment_method' => 'demo_online'])->assertRedirect();

        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $purchase = ForumThreadPurchase::query()->where('order_id', $order->id)->firstOrFail();
        $this->assertEquals(7.0, (float) $purchase->author_share);
        $this->assertEquals(7.0, (float) $author->fresh()->balance);
        $this->get('/forum/t/'.$thread->id)->assertSee('SECRETBODY', false)->assertSee('SECRETREPLY', false);
        $this->get('/forum/my/purchases')->assertOk()->assertSee('付费专栏测试', false);

        ShopFulfillment::fulfill($order);
        $this->assertSame(1, ForumThreadPurchase::query()->count());

        ShopCheckout::cancel($order);
        $this->get('/forum/t/'.$thread->id)->assertDontSee('SECRETBODY', false);
        $this->assertEquals(0.0, (float) $author->fresh()->balance);
    }

    public function test_virtual_products_are_delivered_once(): void
    {
        $code = Product::query()->where('slug', 'forum-gift-code')->firstOrFail();
        $ebook = Product::query()->where('slug', 'forum-ebook')->firstOrFail();

        $this->post('/cart', ['product_id' => $code->id, 'qty' => 2]);
        $this->get('/checkout')->assertRedirect();
        $this->post('/checkout', ['payment_method' => 'demo_online'])->assertSessionHas('shop_error');

        $buyer = $this->member('digital');
        $this->actingAs($buyer, 'shop');
        $this->post('/cart', ['product_id' => $ebook->id, 'qty' => 1]);
        $this->post('/checkout', ['payment_method' => 'cash_on_delivery'])->assertSessionHas('shop_error');
        $this->assertSame(0, Order::query()->count());

        $this->post('/checkout', ['payment_method' => 'demo_online'])->assertRedirect();
        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame('digital', $order->delivery_type);
        $this->assertEquals(0.0, (float) $order->shipping_price);
        $this->assertSame(2, ShopVirtualCode::query()->whereNotNull('issued_at')->count());
        $this->assertSame(18, (int) $code->fresh()->qty);

        ShopFulfillment::fulfill($order);
        $this->assertSame(2, ShopDigitalDelivery::query()->count());
        $this->get('/orders/'.$order->number)->assertOk()->assertDontSee('DEMO-GIFT-0001', false)->assertDontSee('DEMO-2026', false);
        foreach (ShopDigitalDelivery::query()->pluck('id') as $deliveryId) {
            $this->post('/forum/commerce/deliveries/'.$deliveryId.'/reveal')->assertRedirect();
        }
        $this->get('/orders/'.$order->number)->assertOk()->assertSee('DEMO-GIFT-0001', false)->assertSee('DEMO-2026', false);
        $this->assertGreaterThan(0, (int) ForumProfile::query()->where('customer_id', $buyer->id)->value('exp'));

        ShopCheckout::cancel($order);
        $this->assertSame(2, ShopVirtualCode::query()->whereNotNull('revoked_at')->count());
        $this->assertSame(18, (int) $code->fresh()->qty);
        $this->get('/orders/'.$order->number)->assertOk()->assertDontSee('DEMO-GIFT-0001', false);
    }

    public function test_mixed_cart_checks_out_in_one_order(): void
    {
        $this->actingAs($this->member('mixed'), 'shop');
        $this->post('/cart', ['product_id' => Product::query()->where('slug', 'forum-ebook')->value('id'), 'qty' => 1]);
        $this->post('/cart', ['product_id' => Product::query()->where('slug', 'cotton-towel')->value('id'), 'qty' => 1]);

        $this->get('/cart')->assertOk()->assertSee('jf-forum-split', false);
        $this->get('/checkout')->assertOk()->assertSee('name="street"', false)->assertDontSee('value="cash_on_delivery"', false);
        $this->post('/checkout', ['name' => '混合', 'phone' => '13800000000', 'city' => '演示市', 'street' => '演示路 1 号', 'payment_method' => 'demo_online'])->assertRedirect();

        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame(OrderStatus::New, $order->status);
        $this->assertSame(1, $order->digitalDeliveries()->count());
    }

    public function test_membership_grants_renews_and_expires(): void
    {
        $buyer = $this->member('vip');
        $this->actingAs($buyer, 'shop');
        $plan = Product::query()->where('slug', 'forum-vip-month')->firstOrFail();

        $this->post('/cart', ['product_id' => $plan->id, 'qty' => 1]);
        $this->post('/checkout', ['payment_method' => 'demo_online'])->assertRedirect();
        $first = Order::query()->latest('id')->firstOrFail();

        $this->assertSame('VIP 月卡', ForumMemberships::activePlan($buyer->id)?->name);
        $this->assertSame('VIP 会员', ForumProfiles::effectiveGroup(ForumProfiles::for($buyer->fresh()))?->name);
        $this->assertEquals(0.95, ShopMember::groupPayRate());

        $this->post('/cart', ['product_id' => $plan->id, 'qty' => 1]);
        $this->post('/checkout', ['payment_method' => 'demo_online'])->assertRedirect();
        $this->assertSame(2, ForumMembership::query()->count());
        $this->assertGreaterThan(58, now()->diffInDays(ForumMemberships::expiresAt($buyer->id)));

        ShopCheckout::cancel($first);
        $this->assertLessThan(31, now()->diffInDays(ForumMemberships::expiresAt($buyer->id)));

        $this->travel(40)->days();
        Once::flush();
        $this->assertNull(ForumMemberships::activePlan($buyer->id));
    }

    public function test_forum_credit_redemption_switch(): void
    {
        $buyer = $this->member('credits');
        ForumRewards::changeCredit($buyer->id, 1000, ForumRewards::ADJUST, 'adjust:test');
        $this->actingAs($buyer, 'shop');
        $towel = Product::query()->where('slug', 'cotton-towel')->firstOrFail();
        $address = ['name' => '积分', 'phone' => '13800000000', 'city' => '演示市', 'street' => '演示路 1 号', 'payment_method' => 'demo_online'];

        $this->post('/cart', ['product_id' => $towel->id, 'qty' => 1]);
        $this->get('/checkout?forum_credits=500')->assertOk()->assertSee('name="forum_credits"', false);
        $this->post('/checkout', [...$address, 'forum_credits' => 500])->assertRedirect();

        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame(500, (int) $order->forum_credits_used);
        $this->assertEquals(5.0, (float) $order->forum_credit_discount);
        $this->assertEquals(42.9, (float) $order->total_price);
        $this->assertSame(500, ForumRewards::balance($buyer->id));

        ShopCheckout::cancel($order);
        $this->assertSame(1000, ForumRewards::balance($buyer->id));

        ForumSettings::save(['credit_redeem_enabled' => false]);
        $this->post('/cart', ['product_id' => $towel->id, 'qty' => 1]);
        $this->get('/checkout?forum_credits=500')->assertOk()->assertDontSee('name="forum_credits"', false);
        $this->post('/checkout', [...$address, 'forum_credits' => 500])->assertRedirect();
        $this->assertSame(0, (int) Order::query()->latest('id')->firstOrFail()->forum_credits_used);
        $this->assertSame(1000, ForumRewards::balance($buyer->id));
    }

    public function test_board_depth_is_limited(): void
    {
        $sub = ForumBoard::query()->where('slug', 'digital-gear')->firstOrFail();
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        ForumBoard::query()->create(['parent_id' => $sub->id, 'slug' => 'too-deep', 'name' => '过深']);
    }

    private function member(string $name): Customer
    {
        $customer = Customer::query()->create(['name' => $name, 'email' => $name.'@example.com', 'password' => 'Shop@1234']);
        ForumProfiles::for($customer, $name);

        return $customer->fresh();
    }
}
