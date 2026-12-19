<?php

namespace Tests\Feature;

use App\Filament\Resources\Cms\Pages\CmsPageResource;
use App\Filament\Resources\Shop\Products\ProductResource;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Support\AppModules;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Jalen\FilamentTheme\Foundation\Models\AdminPermission;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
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

        $this->get('/zh_CN')
            ->assertOk()
            ->assertSee('金桥优选', false)
            ->assertSee('热销榜单', false)
            ->assertSee('新品推荐', false)
            ->assertSee('纯棉毛巾三件套', false)
            ->assertSee('css/front-mall.css', false)
            ->assertSee('jf-skin-mall', false)
            ->assertDontSee('cdn.tailwindcss.com', false)
            ->assertDontSee('LikeShop', false)
            ->assertDontSee('likeshop', false);

        $this->get('/zh_CN/products')
            ->assertOk()
            ->assertSee('护眼台灯', false)
            ->assertSee('居家日用', false);

        $this->get('/zh_CN/products/cotton-towel')
            ->assertOk()
            ->assertSee('加入购物车', false)
            ->assertSee('39.90', false);

        $this->get('/zh_CN/login')->assertOk()->assertSee('登录', false);
        $this->get('/zh_CN/seckills')->assertOk()->assertSee('限时秒杀', false);
        $this->get('/zh_CN/products/canvas-tote')
            ->assertOk()
            ->assertSee('卡其', false)
            ->assertSee('请选择规格', false);

        $this->get('/zh_CN/news')->assertNotFound();
        $this->get('/zh_CN/templates')
            ->assertOk()
            ->assertSee('综合商城', false)
            ->assertDontSee('制造企业官网', false);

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

        $this->get('/zh_CN/products/admin-mug')
            ->assertOk()
            ->assertSee('后台新上架杯子', false)
            ->assertSee('26.50', false);

        $this->get('/zh_CN')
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

        $this->from('/zh_CN/products/cotton-towel')
            ->post('/zh_CN/cart', [
                'product_id' => $product->id,
                'qty' => 2,
            ])
            ->assertRedirect('/zh_CN/products/cotton-towel');

        $this->get('/zh_CN/cart')
            ->assertOk()
            ->assertSee('纯棉毛巾三件套', false)
            ->assertSee('79.80', false);

        $this->get('/zh_CN/checkout')->assertOk()->assertSee('货到付款', false);

        $this->post('/zh_CN/checkout', [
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

        $this->get('/zh_CN/orders/'.$order->number)
            ->assertOk()
            ->assertSee($order->number, false)
            ->assertSee('订单已提交', false);

        $this->get('/zh_CN/orders?number='.$order->number.'&phone=13800001111')
            ->assertOk()
            ->assertSee($order->number, false)
            ->assertSee('纯棉毛巾三件套', false);

        $this->assertSame(78, (int) $product->fresh()->qty);

        $this->post('/zh_CN/orders/'.$order->number.'/cancel')
            ->assertRedirect();
        $this->assertSame('cancelled', $order->fresh()->status->value);
        $this->assertSame(80, (int) $product->fresh()->qty);
    }

    public function test_guest_cannot_checkout_with_member_email(): void
    {
        $this->becomeShop();

        $product = Product::query()->where('slug', 'cotton-towel')->firstOrFail();
        $this->post('/zh_CN/cart', [
            'product_id' => $product->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->from('/zh_CN/checkout')
            ->post('/zh_CN/checkout', [
                'name' => '冒用会员',
                'phone' => '13800001111',
                'email' => 'buyer@example.com',
                'city' => '演示市',
                'street' => '演示路 8 号',
            ])
            ->assertRedirect('/zh_CN/checkout');

        $this->assertSame(0, Order::query()->where('receiver_phone', '13800001111')->count());
    }

    public function test_member_coupon_points_and_demo_pay(): void
    {
        $this->becomeShop();

        $this->post('/zh_CN/register', [
            'name' => '新会员',
            'email' => 'member@example.com',
            'phone' => '13900002222',
            'password' => 'Shop@1234',
            'invite_code' => 'JQDEMO01',
        ])->assertRedirect('/zh_CN/account');

        $this->post('/zh_CN/logout')->assertRedirect();

        $this->post('/zh_CN/login', [
            'email' => 'buyer@example.com',
            'password' => 'Shop@1234',
        ])->assertRedirect('/zh_CN/account');

        $this->post('/zh_CN/account/coupons', ['code' => 'JQ10'])
            ->assertRedirect();

        $product = Product::query()->where('slug', 'cotton-towel')->firstOrFail();
        $this->post('/zh_CN/cart', [
            'product_id' => $product->id,
            'qty' => 2,
        ])->assertRedirect();

        $this->get('/zh_CN/checkout?coupon_code=JQ10&points=200')
            ->assertOk()
            ->assertSee('75.80', false);

        $this->post('/zh_CN/checkout', [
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

        $this->get('/zh_CN/account')->assertOk()->assertSee('演示会员', false);
        $this->get('/zh_CN/account/coupons')->assertOk()->assertSee('JQ10', false);
    }

    public function test_starter_hides_shop_checkout(): void
    {
        $this->assertSame(SiteKind::STARTER, SiteKind::current());
        $this->get('/zh_CN/cart')->assertNotFound();
        $this->get('/zh_CN/checkout')->assertNotFound();
    }

    private function becomeShop(): void
    {
        SiteRuntime::setKind(SiteKind::SHOP);
        Once::flush();
        AppModules::applyRuntimeConfig();
    }
}
