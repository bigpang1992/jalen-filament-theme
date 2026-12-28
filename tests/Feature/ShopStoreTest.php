<?php

namespace Tests\Feature;

use App\Filament\Resources\Cms\Pages\CmsPageResource;
use App\Filament\Resources\Shop\Products\ProductResource;
use App\Mail\ShopOrderNotice;
use App\Mail\ShopPasswordResetMail;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Models\Shop\ShopAfterSale;
use App\Models\Shop\ShopAttribute;
use App\Models\Shop\ShopCoupon;
use App\Models\Shop\ShopCouponUsage;
use App\Models\Shop\ShopCustomerGroup;
use App\Models\Shop\ShopPickupStore;
use App\Support\AppModules;
use App\Support\FrontSlug;
use App\Support\ShopCheckout;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Once;
use Jalen\FilamentTheme\Foundation\Models\AdminPermission;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;
use Jalen\FilamentTheme\Foundation\Support\AdminPermissions;
use Tests\TestCase;

class ShopStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_switch_to_shop_opens_storefront_and_hides_cms(): void
    {
        $this->becomeShop();

        $this->assertSame(SiteKind::SHOP, SiteKind::current());
        $this->assertTrue(AppModules::enabled('shop'));
        $this->assertFalse(AppModules::enabled('cms'));
        $this->assertTrue(ProductResource::isDiscovered());
        $this->assertFalse(CmsPageResource::isDiscovered());

        $this->get('/')
            ->assertOk()
            ->assertSee('Jalen优选', false)
            ->assertSee('热销榜单', false)
            ->assertSee('新品推荐', false)
            ->assertSee('好物优选', false)
            ->assertSee('商城资讯', false)
            ->assertSee('居家日用', false)
            ->assertSee('纯棉毛巾三件套', false)
            ->assertSee('css/front-mall.css', false)
            ->assertSee('jf-skin-mall', false)
            ->assertDontSee('cdn.tailwindcss.com', false)
            ->assertDontSee('LikeShop', false)
            ->assertDontSee('likeshop', false);

        $this->get('/products')
            ->assertOk()
            ->assertSee('护眼台灯', false)
            ->assertSee('居家日用', false);

        $this->get('/products?sort=hot')
            ->assertOk()
            ->assertSee('纯棉毛巾三件套', false)
            ->assertSee('已售', false)
            ->assertSee('Jalen优选', false);

        $this->get('/products?category=home-living')
            ->assertOk()
            ->assertSee('毛巾浴巾', false)
            ->assertSee('纯棉毛巾三件套', false);

        $this->get('/products?brand=jalen-select')
            ->assertOk()
            ->assertSee('纯棉毛巾三件套', false)
            ->assertDontSee('折叠收纳箱', false);

        $this->get('/products/cotton-towel')
            ->assertOk()
            ->assertSee('加入购物车', false)
            ->assertSee('立即购买', false)
            ->assertSee('39.90', false);

        $this->get('/login')->assertOk()->assertSee('登录', false)->assertSee('忘记密码', false);
        $this->get('/seckills')->assertOk()->assertSee('限时秒杀', false);
        $this->get('/groups')->assertOk()->assertSee('积木创意盒', false);
        $this->get('/coupons')->assertOk()->assertSee('JQ10', false);
        $this->get('/news')->assertOk()->assertSee('Jalen优选开业说明', false);
        $this->get('/help')->assertOk()->assertSee('如何下单', false);
        $this->get('/help/how-to-buy')->assertOk()->assertSee('如何下单', false);
        $this->get('/brands')->assertOk()->assertSee('品牌列表', false)->assertSee('Jalen优选', false);
        $this->get('/brands/jalen-select')->assertOk()->assertSee('纯棉毛巾三件套', false);
        $this->get('/pages/about')->assertOk()->assertSee('关于我们', false)->assertSee('400-000-2608', false);
        $this->get('/pages/privacy')->assertOk()->assertSee('隐私政策', false);
        $this->get('/products/cotton-towel')->assertOk()->assertSee('商品参数', false)->assertSee('纯棉', false);
        $this->get('/products?sort=name_asc')->assertOk()->assertSee('名称 A-Z', false)->assertSee('名称 Z-A', false);
        $materialId = ShopAttribute::query()->where('name', '材质')->value('id');
        $this->get('/products?attr['.$materialId.']=纯棉')
            ->assertOk()
            ->assertSee('材质', false)
            ->assertSee('纯棉毛巾三件套', false)
            ->assertDontSee('帆布托特包', false);
        $this->get('/products/canvas-tote')
            ->assertOk()
            ->assertSee('卡其', false)
            ->assertSee('请选择规格', false);

        $this->get('/templates')->assertNotFound();
        $this->get('/docs')->assertNotFound();

        $this->get('/en/products/cotton-towel')
            ->assertOk()
            ->assertSee('Cotton towel set', false)
            ->assertSee('Soft and absorbent for daily washing.', false)
            ->assertDontSee('本商品为演示商城资料', false);
    }

    public function test_admin_created_product_appears_and_shop_dashboard_loads(): void
    {
        $this->becomeShop();

        Product::query()->create([
            'name' => '后台新上架杯子',
            'slug' => 'admin-mug',
            'sku' => 'ADMINMUG',
            'description' => '<p>后台新增的演示杯子。</p>',
            'qty' => 12,
            'price' => 26.50,
            'is_visible' => true,
            'featured' => true,
            'type' => 'deliverable',
            'published_at' => now()->toDateString(),
        ]);

        $this->get('/products/admin-mug')
            ->assertOk()
            ->assertSee('后台新上架杯子', false)
            ->assertSee('26.50', false);

        $this->get('/')
            ->assertOk()
            ->assertSee('后台新上架杯子', false);

        AdminPermissions::sync();
        $admin = AdminUser::query()->create([
            'username' => 'shop_admin',
            'password' => 'password',
            'name' => 'Shop Admin',
        ]);
        $role = AdminRole::query()->create(['name' => 'Shop Role', 'slug' => 'shop-role']);
        $role->permissions()->sync(AdminPermission::query()->whereIn('slug', ['shop.view'])->pluck('id'));
        $admin->roles()->attach($role);

        $adminPath = trim((string) config('jalen-foundation.admin_path', 'j7p3w8'), '/');

        $this->actingAs($admin, 'admin')
            ->get('/'.$adminPath)
            ->assertRedirect('/'.$adminPath.'/shop');

        $this->actingAs($admin, 'admin')
            ->followingRedirects()
            ->get('/'.$adminPath)
            ->assertOk()
            ->assertDontSee('Route [filament.admin.resources.hr.leave-requests.index] not defined.', false);
    }

    public function test_cart_checkout_and_order_lookup(): void
    {
        $this->becomeShop();

        $product = Product::query()->where('slug', 'cotton-towel')->firstOrFail();

        $this->from('/products/cotton-towel')
            ->post('/cart', [
                'product_id' => $product->id,
                'qty' => 2,
            ])
            ->assertRedirect('/products/cotton-towel');

        $this->get('/cart')
            ->assertOk()
            ->assertSee('纯棉毛巾三件套', false)
            ->assertSee('79.80', false);

        $this->get('/checkout')->assertOk()->assertSee('货到付款', false);

        $this->post('/checkout', [
            'name' => '测试顾客',
            'phone' => '13800001111',
            'email' => 'guest-buyer@example.com',
            'city' => '演示市',
            'street' => '演示路 8 号',
            'notes' => '请工作日配送',
        ])->assertRedirect();

        $order = Order::query()->latest('id')->first();
        $this->assertNotNull($order);
        $this->assertSame('13800001111', $order->customer?->phone);
        $this->assertEquals(87.80, (float) $order->total_price);

        $this->get('/orders/'.$order->number)
            ->assertOk()
            ->assertSee($order->number, false)
            ->assertSee('订单已提交', false);

        $this->get('/orders?number='.$order->number.'&phone=13800001111')
            ->assertOk()
            ->assertSee($order->number, false)
            ->assertSee('纯棉毛巾三件套', false);

        $this->get('/checkout/success/'.$order->number)
            ->assertOk()
            ->assertSee('下单成功', false)
            ->assertSee($order->number, false);

        $this->assertSame(78, (int) $product->fresh()->qty);

        $this->post('/orders/'.$order->number.'/cancel')
            ->assertRedirect();
        $this->assertSame('cancelled', $order->fresh()->status->value);
        $this->assertSame(80, (int) $product->fresh()->qty);
    }

    public function test_guest_cannot_checkout_with_member_email(): void
    {
        $this->becomeShop();

        $product = Product::query()->where('slug', 'cotton-towel')->firstOrFail();
        $this->post('/cart', [
            'product_id' => $product->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->from('/checkout')
            ->post('/checkout', [
                'name' => '冒用会员',
                'phone' => '13800001111',
                'email' => 'buyer@example.com',
                'city' => '演示市',
                'street' => '演示路 8 号',
            ])
            ->assertRedirect('/checkout');

        $this->assertSame(0, Order::query()->where('receiver_phone', '13800001111')->count());
    }

    public function test_member_coupon_points_and_demo_pay(): void
    {
        $this->becomeShop();

        $this->post('/register', [
            'name' => '新会员',
            'email' => 'member@example.com',
            'phone' => '13900002222',
            'password' => 'Shop@1234',
            'invite_code' => 'JQDEMO01',
        ])->assertRedirect('/account');

        $this->post('/logout')->assertRedirect();

        $this->post('/login', [
            'email' => 'buyer@example.com',
            'password' => 'Shop@1234',
        ])->assertRedirect('/account');

        $this->post('/account/coupons', ['code' => 'JQ10'])
            ->assertRedirect();

        $product = Product::query()->where('slug', 'cotton-towel')->firstOrFail();
        $this->post('/cart', [
            'product_id' => $product->id,
            'qty' => 2,
        ])->assertRedirect();

        $this->get('/checkout?coupon_code=JQ10&points=200')
            ->assertOk()
            ->assertSee('75.80', false);

        $this->post('/checkout', [
            'name' => '演示会员',
            'phone' => '13800002608',
            'city' => '演示市',
            'street' => '演示路 9 号',
            'coupon_code' => 'JQ10',
            'points' => 200,
            'payment_method' => 'demo_online',
        ])->assertRedirect();

        $order = Order::query()->latest('id')->first();
        $this->assertNotNull($order);
        $this->assertEquals(75.80, (float) $order->total_price);
        $this->assertNotNull($order->paid_at);
        $this->assertSame('JQ10', $order->coupon_code);

        $this->get('/account')->assertOk()->assertSee('演示会员', false);
        $this->get('/account/coupons')->assertOk()->assertSee('JQ10', false);
        $this->get('/account/wallet')->assertOk()->assertSee('我的余额', false);
        $this->get('/account/profile')->assertOk()->assertSee('个人资料', false);
        $this->get('/orders?status=new')->assertOk()->assertSee('待发货', false);
    }

    public function test_wallet_buy_now_cart_select_and_forgot_password(): void
    {
        $this->becomeShop();

        $this->post('/login', [
            'email' => 'buyer@example.com',
            'password' => 'Shop@1234',
        ])->assertRedirect('/account');

        $this->post('/account/wallet', ['amount' => 50])->assertRedirect();
        $this->assertEquals(250.0, (float) Customer::query()->where('email', 'buyer@example.com')->value('balance'));

        $product = Product::query()->where('slug', 'cotton-towel')->firstOrFail();
        $this->post('/cart', [
            'product_id' => $product->id,
            'qty' => 1,
            'buy_now' => 1,
        ])->assertRedirect('/checkout');

        $this->post('/checkout', [
            'name' => '演示会员',
            'phone' => '13800002608',
            'city' => '演示市',
            'street' => '演示路 9 号',
            'payment_method' => 'wallet',
        ])->assertRedirect();

        $order = Order::query()->latest('id')->first();
        $this->assertNotNull($order);
        $this->assertSame('wallet', $order->payment_method);
        $this->assertNotNull($order->paid_at);
        $this->assertEquals(200 + 50 - (float) $order->total_price, (float) Customer::query()->where('email', 'buyer@example.com')->value('balance'));
        $this->assertSame(81, (int) $product->fresh()->sales_count);

        $this->post('/logout')->assertRedirect();

        Mail::fake();
        $this->post('/forgot', [
            'email' => 'buyer@example.com',
        ])->assertRedirect()->assertSessionHas('shop_ok');

        $captured = null;
        Mail::assertQueued(ShopPasswordResetMail::class, function (ShopPasswordResetMail $mail) use (&$captured): bool {
            $captured = $mail;

            return $mail->hasTo('buyer@example.com');
        });
        $this->assertInstanceOf(ShopPasswordResetMail::class, $captured);

        $this->get($captured->resetUrl)->assertOk()->assertSee(__('front.shop.reset_new_password'), false);
        $this->post(route('front.shop.reset.submit', ['token' => $captured->token]), [
            'email' => 'buyer@example.com',
            'password' => 'Shop@5678',
            'password_confirmation' => 'Shop@5678',
        ])->assertRedirect('/login');

        $this->post(route('front.shop.reset.submit', ['token' => $captured->token]), [
            'email' => 'buyer@example.com',
            'password' => 'Shop@9999',
            'password_confirmation' => 'Shop@9999',
        ])->assertSessionHas('shop_error');

        $this->post('/login', [
            'email' => 'buyer@example.com',
            'password' => 'Shop@5678',
        ])->assertRedirect('/account');
    }

    public function test_guest_customer_requires_email_verification_to_claim(): void
    {
        $this->becomeShop();
        Mail::fake();
        $guest = Customer::query()->create(['name' => '游客', 'email' => 'guest@example.com', 'phone' => '13800000000']);
        $form = ['name' => '冒领', 'email' => 'guest@example.com', 'phone' => '13900000000', 'password' => 'Shop@1234'];

        $this->post('/register', $form)->assertRedirect()->assertSessionHas('shop_ok', __('front.forum.guest_claim_sent'));
        $this->post('/register', $form)->assertRedirect();
        $this->assertFalse($guest->fresh()->isMember());
        $this->assertSame('游客', $guest->fresh()->name);
        $this->assertGuest('shop');
        Mail::assertQueuedCount(1);

        $captured = Mail::queued(ShopPasswordResetMail::class)->first();
        $this->post(route('front.shop.reset.submit', ['token' => $captured->token]), [
            'email' => 'guest@example.com',
            'password' => 'Shop@5678',
            'password_confirmation' => 'Shop@5678',
        ])->assertRedirect('/login');

        $claimed = $guest->fresh();
        $this->assertTrue($claimed->isMember());
        $this->assertNotNull($claimed->customer_group_id);
        $this->post('/login', ['email' => 'guest@example.com', 'password' => 'Shop@5678'])->assertRedirect('/account');
        $this->assertAuthenticatedAs($claimed, 'shop');
    }

    public function test_demo_password_reset_sets_password_on_the_form(): void
    {
        config(['jalen-site.shop_password_reset' => 'demo']);
        $this->becomeShop();

        $this->get('/forgot')->assertOk()->assertSee(__('front.shop.reset_demo_notice'), false);

        $this->post('/forgot', [
            'email' => 'buyer@example.com',
            'phone' => '13800002608',
            'password' => 'Shop@5678',
            'password_confirmation' => 'Shop@5678',
        ])->assertRedirect('/login');

        $this->post('/login', [
            'email' => 'buyer@example.com',
            'password' => 'Shop@5678',
        ])->assertRedirect('/account');
    }

    public function test_order_emails_member_when_placed_and_shipped(): void
    {
        Mail::fake();
        $this->becomeShop();

        $this->post('/login', [
            'email' => 'buyer@example.com',
            'password' => 'Shop@1234',
        ])->assertRedirect('/account');

        $product = Product::query()->where('slug', 'cotton-towel')->firstOrFail();
        $this->post('/cart', [
            'product_id' => $product->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->post('/checkout', [
            'name' => '演示会员',
            'phone' => '13800002608',
            'city' => '演示市',
            'street' => '演示路 9 号',
            'payment_method' => 'cash_on_delivery',
        ])->assertRedirect();

        Mail::assertQueued(ShopOrderNotice::class, fn (ShopOrderNotice $mail): bool => $mail->event === 'placed' && $mail->hasTo('buyer@example.com'));

        $order = Order::query()->latest('id')->firstOrFail();
        $order->update(['status' => 'shipped']);

        Mail::assertQueued(ShopOrderNotice::class, fn (ShopOrderNotice $mail): bool => $mail->event === 'shipped' && $mail->hasTo('buyer@example.com'));
    }

    public function test_site_tax_rate_is_stored_on_the_order(): void
    {
        $this->becomeShop();
        $site = SiteSetting::query()->firstOrFail();
        $site->forceFill(['tax_rate' => 10, 'currency_code' => 'USD'])->save();
        Once::flush();

        $this->post('/login', [
            'email' => 'buyer@example.com',
            'password' => 'Shop@1234',
        ]);

        $product = Product::query()->where('slug', 'cotton-towel')->firstOrFail();
        $this->get('/products/'.$product->slug)
            ->assertOk()
            ->assertSee('$', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('summary_large_image', false);

        $this->post('/cart', [
            'product_id' => $product->id,
            'qty' => 1,
        ]);
        $this->post('/checkout', [
            'name' => '演示会员',
            'phone' => '13800002608',
            'city' => '演示市',
            'street' => '演示路 9 号',
            'payment_method' => 'cash_on_delivery',
        ])->assertRedirect();

        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame('USD', $order->currency);
        $this->assertGreaterThan(0, (float) $order->tax_amount);
        $net = (float) $order->total_price - (float) $order->tax_amount - (float) $order->shipping_price;
        $this->assertEqualsWithDelta(
            round(($net + (float) $order->shipping_price) * 0.10, 2),
            (float) $order->tax_amount,
            0.02,
        );
    }

    public function test_return_after_sale_needs_express_then_admin_complete(): void
    {
        $this->becomeShop();

        $this->post('/login', [
            'email' => 'buyer@example.com',
            'password' => 'Shop@1234',
        ])->assertRedirect('/account');

        $product = Product::query()->where('slug', 'cotton-towel')->firstOrFail();
        $qtyBefore = (int) $product->qty;
        $this->post('/cart', [
            'product_id' => $product->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->post('/checkout', [
            'name' => '演示会员',
            'phone' => '13800002608',
            'city' => '演示市',
            'street' => '演示路 9 号',
            'payment_method' => 'cash_on_delivery',
        ])->assertRedirect();

        $order = Order::query()->latest('id')->firstOrFail();
        $order->update(['status' => 'shipped']);

        $this->post('/orders/'.$order->number.'/after-sale', [
            'type' => 'return',
            'reason' => '尺寸不合适',
        ])->assertRedirect();

        $sale = ShopAfterSale::query()->where('order_id', $order->id)->firstOrFail();
        $sale->update(['status' => 'approved']);

        $this->post('/orders/'.$order->number.'/after-sale/return', [
            'return_express_company' => '演示快递',
            'return_express_no' => 'YT0002608',
        ])->assertRedirect();

        $this->assertSame('returning', $sale->fresh()->status);
        $this->get('/account/after-sales')->assertOk()->assertSee($sale->number, false);

        $sale->update(['status' => 'completed']);
        ShopCheckout::settleAfterSale($sale->fresh(['order']));

        $this->assertSame('completed', $sale->fresh()->status);
        $this->assertSame('cancelled', $order->fresh()->status->value);
        $this->assertSame($qtyBefore, (int) $product->fresh()->qty);
    }

    public function test_pc_ops_register_gift_pickup_seckill_slots_and_after_sale_cancel(): void
    {
        $this->becomeShop();

        $this->get('/products/cotton-towel')
            ->assertOk()
            ->assertSee('去领券', false);

        $this->get('/seckills')
            ->assertOk()
            ->assertSee('进行中', false)
            ->assertSee('即将开始', false);

        $this->post('/register', [
            'name' => '新会员乙',
            'email' => 'gift@example.com',
            'phone' => '13900003333',
            'password' => 'Shop@1234',
        ])->assertRedirect('/account');

        $giftCustomer = Customer::query()->where('email', 'gift@example.com')->firstOrFail();
        $giftCoupon = ShopCoupon::query()->where('code', 'JQNEW')->firstOrFail();
        $this->assertTrue(
            ShopCouponUsage::query()->where('customer_id', $giftCustomer->id)->where('coupon_id', $giftCoupon->id)->exists()
        );
        $this->get('/account/coupons')->assertOk()->assertSee('JQNEW', false);
        $this->post('/logout')->assertRedirect();

        $this->post('/login', [
            'email' => 'buyer@example.com',
            'password' => 'Shop@1234',
        ])->assertRedirect('/account');

        $this->get('/products/desk-lamp')
            ->assertOk()
            ->assertSee('会员价', false)
            ->assertSee('79.00', false);

        $store = ShopPickupStore::query()->where('name', 'Jalen优选演示自提点')->firstOrFail();
        $product = Product::query()->where('slug', 'cotton-towel')->firstOrFail();
        $this->post('/cart', [
            'product_id' => $product->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->get('/checkout?delivery_type=pickup')
            ->assertOk()
            ->assertSee('到店自提', false)
            ->assertSee('Jalen优选演示自提点', false);

        $this->post('/checkout', [
            'name' => '演示会员',
            'phone' => '13800002608',
            'delivery_type' => 'pickup',
            'pickup_store_id' => $store->id,
            'payment_method' => 'cash_on_delivery',
        ])->assertRedirect();

        $pickupOrder = Order::query()->latest('id')->firstOrFail();
        $this->assertSame('pickup', $pickupOrder->delivery_type);
        $this->assertSame($store->id, (int) $pickupOrder->pickup_store_id);
        $this->assertNotEmpty($pickupOrder->pickup_code);
        $this->assertEquals(0.0, (float) $pickupOrder->shipping_price);
        $this->get('/orders/'.$pickupOrder->number)
            ->assertOk()
            ->assertSee($pickupOrder->pickup_code, false)
            ->assertSee('Jalen优选演示自提点', false);

        $this->post('/cart', [
            'product_id' => $product->id,
            'qty' => 1,
        ])->assertRedirect();
        $this->post('/checkout', [
            'name' => '演示会员',
            'phone' => '13800002608',
            'city' => '演示市',
            'street' => '演示路 9 号',
            'payment_method' => 'cash_on_delivery',
        ])->assertRedirect();
        $order = Order::query()->latest('id')->firstOrFail();
        $order->update(['status' => 'shipped']);
        $this->post('/orders/'.$order->number.'/after-sale', [
            'type' => 'refund',
            'reason' => '不想要了',
        ])->assertRedirect();
        $sale = ShopAfterSale::query()->where('order_id', $order->id)->firstOrFail();
        $this->post('/orders/'.$order->number.'/after-sale/'.$sale->id.'/cancel')
            ->assertRedirect();
        $this->assertSame('cancelled', $sale->fresh()->status);
        $this->get('/account/after-sales')->assertOk()->assertSee($sale->number, false);
        $this->get('/account/history')->assertOk()->assertSee('浏览记录', false);
    }

    public function test_customer_group_discount_and_admin_catalog_ops(): void
    {
        $this->becomeShop();

        $group = ShopCustomerGroup::query()->where('name', '优选会员')->firstOrFail();
        Customer::query()->where('email', 'buyer@example.com')->update(['customer_group_id' => $group->id]);

        $this->post('/login', [
            'email' => 'buyer@example.com',
            'password' => 'Shop@1234',
        ])->assertRedirect('/account');

        $product = Product::query()->where('slug', 'cotton-towel')->firstOrFail();
        $this->post('/cart', [
            'product_id' => $product->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->get('/cart')->assertOk()->assertSee('37.91', false);

        $this->get('/orders')->assertOk();

        AdminPermissions::sync();
        $admin = AdminUser::query()->create([
            'username' => 'shop_ops',
            'password' => 'password',
            'name' => 'Shop Ops',
        ]);
        $role = AdminRole::query()->create(['name' => 'Shop Ops Role', 'slug' => 'shop-ops']);
        $role->permissions()->sync(AdminPermission::query()->whereIn('slug', ['shop.view'])->pluck('id'));
        $admin->roles()->attach($role);
        $adminPath = trim((string) config('jalen-foundation.admin_path', 'j7p3w8'), '/');

        $this->actingAs($admin, 'admin')
            ->get('/'.$adminPath.'/shop/attributes')
            ->assertOk()
            ->assertSee('材质', false);
        $this->actingAs($admin, 'admin')
            ->get('/'.$adminPath.'/shop/customer-groups')
            ->assertOk()
            ->assertSee('优选会员', false);
        $this->actingAs($admin, 'admin')
            ->get('/'.$adminPath.'/shop/rma-reasons')
            ->assertOk()
            ->assertSee('拍错规格', false);
    }

    public function test_ar_shop_demo_announcement_is_not_chinese(): void
    {
        $this->becomeShop();
        SiteRuntime::setFrontLocales(true, 'zh_CN', ['zh_CN', 'en', 'ar']);
        Once::flush();

        $html = $this->get('/ar')->assertOk()->getContent();
        foreach (['Jalen优选', '满 99 元包邮', '演示商城', '可领券'] as $chinese) {
            $this->assertStringNotContainsString($chinese, $html, '/ar still shows '.$chinese);
        }
        $this->assertStringContainsString('Jalen Select', $html);
    }

    public function test_english_shop_pages_do_not_mix_chinese_catalog(): void
    {
        $this->becomeShop();

        $this->get('/en/templates')->assertNotFound();

        foreach (['/en', '/en/products', '/en/products/cotton-towel', '/en/cart', '/en/login'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            foreach (['纯棉毛巾三件套', '居家日用', '日常好物', 'Jalen优选', '护眼台灯', '综合商城'] as $chinese) {
                $this->assertStringNotContainsString($chinese, $html, $path.' still shows '.$chinese);
            }
        }

        $this->get('/en')->assertSee('Jalen Select', false)->assertSee('Cotton towel set', false)->assertDontSee('/zh_CN/products', false);
        $this->get('/en/login')->assertSee('Sign in', false);
        $this->get('/en/products')->assertOk()->assertSee('Cotton', false)->assertDontSee('纯棉', false)->assertDontSee('%E7%BA%AF%E6%A3%89', false);
    }

    public function test_starter_hides_shop_checkout(): void
    {
        $this->assertSame(SiteKind::STARTER, SiteKind::current());
        $this->get('/cart')->assertNotFound();
        $this->get('/checkout')->assertNotFound();
    }

    public function test_shop_nav_and_footer_do_not_repeat_catalog_links(): void
    {
        $this->becomeShop();

        $html = $this->get('/')->assertOk()->getContent();
        $header = (string) strstr($html, '</header>', true);
        $footer = substr($html, (int) strpos($html, '<footer'));
        $products = route('front.cms.products');

        $this->assertSame(1, substr_count($header, 'href="'.$products.'"'));
        $this->assertStringContainsString('全部商品分类', $header);
        $this->assertStringNotContainsString('>全部商品</a>', $header);
        $this->assertSame(1, substr_count($footer, 'href="'.$products.'"'));
        $this->assertSame(1, substr_count($footer, 'href="'.route('front.shop.help').'"'));
    }

    public function test_front_slug_falls_back_when_name_has_no_ascii(): void
    {
        $slug = FrontSlug::from('纯棉毛巾', 'product');
        $this->assertNotSame('', $slug);
        $this->assertMatchesRegularExpression('/^product-[a-z0-9]{6}$/', $slug);
        $this->assertSame('cotton-towel', FrontSlug::from('Cotton Towel', 'product'));
    }

    private function becomeShop(): void
    {
        SiteRuntime::setKind(SiteKind::SHOP);
        Once::flush();
        AppModules::applyRuntimeConfig();
    }
}
