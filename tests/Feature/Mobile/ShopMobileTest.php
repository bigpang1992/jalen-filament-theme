<?php

namespace Tests\Feature\Mobile;

use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Models\Shop\ProductCategory;
use App\Models\Shop\ShopArticle;
use App\Models\Shop\ShopAttribute;
use App\Models\Shop\ShopGroup;
use App\Models\Shop\ShopSeckill;
use App\Support\FrontLocale;
use App\Support\ShopCart;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Once;
use Illuminate\Testing\TestResponse;
use Tests\MobileTestCase;

class ShopMobileTest extends MobileTestCase
{
    private const ADDRESS = [
        'name' => '测试顾客',
        'phone' => '13800001111',
        'email' => 'mobile-guest@example.com',
        'city' => '演示市',
        'street' => '演示路 8 号',
    ];

    public function test_shop_browse_pages(): void
    {
        $this->become(SiteKind::SHOP);
        $group = $this->openGroup();
        $news = ShopArticle::query()->visible()->where('kind', 'news')->firstOrFail();
        $child = ProductCategory::query()->whereNotNull('parent_id')->where('is_visible', true)->firstOrFail();
        $material = ShopAttribute::query()->where('name', '材质')->value('id');

        $this->assertPages([
            '/' => 'shop.home',
            '/products' => 'shop.index',
            '/products?category=home-living&sort=hot' => 'shop.index',
            '/products?category='.$child->slug => 'shop.index',
            '/products?brand=jalen-select&attr['.$material.']='.urlencode('纯棉') => 'shop.index',
            '/products/cotton-towel' => 'shop.show',
            '/products/canvas-tote' => 'shop.show',
            '/search' => 'shop.search',
            '/search?q='.urlencode('毛巾') => 'shop.search',
            '/search?q=nothing-matches-here' => 'shop.search',
            '/brands' => 'shop.brands',
            '/brands/jalen-select' => 'shop.brand-show',
            '/seckills' => 'shop.seckills',
            '/groups' => 'shop.groups',
            '/groups/'.$group->number => 'shop.group',
            '/coupons' => 'shop.coupon-center',
            '/help' => 'shop.help',
            '/news' => 'shop.news',
            '/news/'.$news->slug => 'shop.article',
            '/help/how-to-buy' => 'shop.article',
            '/about' => 'shop.article',
            '/cart' => 'shop.cart',
        ]);
    }

    public function test_listing_filters_and_sort_keep_desktop_links(): void
    {
        $this->become(SiteKind::SHOP);
        $url = '/products?category=home-living&brand=jalen-select&sort=price_asc';
        $desktop = (string) $this->desktop($url)->getContent();
        $mobile = $this->assertMobileParity($url, 'shop.index');

        $this->assertStringContainsString('jf-m-shop-filter', $mobile);
        $this->assertStringContainsString('jf-m-shop-sort', $mobile);
        preg_match('/<aside class="jf-mall-filter".*?<\/aside>/s', $desktop, $aside);
        preg_match('/<nav class="jf-mall-sort".*?<\/nav>/s', $desktop, $sort);
        preg_match_all('/href="([^"]+)"/', $aside[0].$sort[0], $links);
        $this->assertNotEmpty($links[1]);
        foreach (array_unique($links[1]) as $href) {
            $this->assertStringContainsString('href="'.$href.'"', $mobile, $href);
        }
    }

    public function test_product_detail_and_add_to_cart(): void
    {
        $this->become(SiteKind::SHOP);
        $tote = Product::query()->with('skus')->where('slug', 'canvas-tote')->firstOrFail();
        $sku = $tote->skus->firstWhere('is_visible', true);

        $html = $this->assertMobileParity('/products/canvas-tote', 'shop.show');
        $this->assertStringContainsString('id="jf-mall-buy-form"', $html);
        $this->assertStringContainsString('data-jf-m-gallery', $html);
        $this->assertMatchesRegularExpression('/type="radio" name="sku_id" value="'.$sku->id.'"/', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*form="jf-mall-buy-form"[^>]*name="buy_now"/', $html);
        $this->assertStringContainsString('js/front-mobile-shop.js', $html);

        $this->from('/products/canvas-tote');
        $this->mobilePost('/cart', ['product_id' => $tote->id, 'qty' => 1])->assertRedirect('/products/canvas-tote');
        $this->mobile('/products/canvas-tote')->assertSee('id="jf-error-sku_id"', false);

        $this->from('/products/canvas-tote');
        $this->mobilePost('/cart', ['product_id' => $tote->id, 'sku_id' => $sku->id, 'qty' => 2])->assertSessionHas('shop_ok');
        $this->assertSame(2, (int) ShopCart::lines()->first()['qty']);

        $cart = $this->assertMobileParity('/cart', 'shop.cart');
        $this->assertStringContainsString('id="jf-mall-cart-select"', $cart);
        $this->assertStringContainsString('form="jf-mall-cart-select"', $cart);
        $this->assertStringContainsString('jf-m-shop-cartline', $cart);

        $key = ShopCart::lines()->first()['key'];
        $this->mobilePost('/cart/update', ['key' => $key, 'qty' => 3])->assertSessionHas('shop_ok');
        $this->assertSame(3, (int) ShopCart::lines()->first()['qty']);
        $this->mobilePost('/cart/select', ['keys' => [$key]])->assertRedirect();
        $this->assertTrue(ShopCart::lines()->first()['selected']);

        $this->mobilePost('/cart', ['product_id' => $tote->id, 'sku_id' => $sku->id, 'qty' => 1, 'buy_now' => 1])
            ->assertRedirect('/checkout');
    }

    public function test_seckill_and_group_products(): void
    {
        $this->become(SiteKind::SHOP);
        $this->login($this->member('promo'));
        $seckill = ShopSeckill::query()->with('product')->where('is_active', true)->firstOrFail();
        $seckill->update(['starts_at' => now()->subHour(), 'ends_at' => now()->addHour()]);
        $html = $this->assertMobileParity('/products/'.$seckill->product->slug, 'shop.show');
        $this->assertStringContainsString('name="seckill_id"', $html);

        $group = $this->openGroup();
        ShopSeckill::query()->where('product_id', $group->product_id)->update(['is_active' => false]);
        $html = $this->assertMobileParity('/products/'.$group->product->slug, 'shop.show');
        $this->assertStringContainsString('name="start_group"', $html);
        $this->assertStringContainsString($group->number, $html);
        $this->assertStringContainsString('name="group_id"', $this->assertMobileParity('/groups/'.$group->number, 'shop.group'));

        $this->assertMobileParity('/coupons', 'shop.coupon-center');
    }

    public function test_checkout_contract_validation_and_success(): void
    {
        Mail::fake();
        $this->become(SiteKind::SHOP);
        $this->addToCart();

        $html = $this->assertMobileParity('/checkout', 'shop.checkout');
        foreach (['data-jf-checkout', 'id="jf-mall-place"', 'id="jf-mall-delivery"', 'data-jf-address-new', 'data-jf-invoice>', 'data-jf-invoice-fields', 'data-jf-invoice-title', 'data-jf-invoice-tax', 'form="jf-mall-place"'] as $marker) {
            $this->assertStringContainsString($marker, $html, $marker);
        }
        $this->assertStringNotContainsString('jf-m-field__label', $html);

        $this->from('/checkout');
        $this->mobilePost('/checkout', ['name' => '张三', 'phone' => '13800000000', 'notes' => '放门口'])
            ->assertRedirect('/checkout')
            ->assertSessionHasErrors(['city', 'street']);
        $this->mobile('/checkout')->assertOk()
            ->assertSee('id="jf-error-city"', false)
            ->assertSee('href="#jf-field-city"', false)
            ->assertSee('放门口');
        $this->mobile('/checkout?coupon_code=NOPE')->assertSee('id="jf-error-coupon_code"', false);
        $pickup = $this->assertMobileParity('/checkout?delivery_type=pickup', 'shop.checkout');
        $this->assertStringContainsString('name="pickup_store_id"', $pickup);
        $this->mobile('/checkout?delivery_type=express');

        $this->mobilePost('/checkout', self::ADDRESS)->assertSessionHas('shop_ok');
        $order = Order::query()->latest('id')->firstOrFail();
        $html = $this->assertMobileParity('/checkout/success/'.$order->number, 'shop.checkout-success');
        $this->assertStringContainsString($order->number, $html);
    }

    public function test_member_checkout_uses_saved_address(): void
    {
        $this->become(SiteKind::SHOP);
        $member = $this->member('saver');
        $member->shopAddresses()->create(['name' => '李四', 'phone' => '13900000000', 'city' => '甲市', 'street' => '乙路', 'is_default' => true]);
        $this->login($member);
        $this->addToCart();

        $html = $this->assertMobileParity('/checkout', 'shop.checkout');
        $this->assertStringContainsString('data-jf-address>', $html);
        $this->assertStringContainsString('data-jf-address-saved', $html);
    }

    public function test_forum_shop_pages(): void
    {
        Mail::fake();
        $this->become(SiteKind::FORUM_SHOP);
        $this->login($this->member('forumshop'));

        $this->assertPages([
            '/shop' => 'shop.home',
            '/products' => 'shop.index',
            '/search?type=products' => 'shop.search',
            '/search?type=products&q='.urlencode('毛巾') => 'shop.search',
        ]);
        $search = (string) $this->mobile('/search?type=products')->getContent();
        $this->assertStringContainsString('jf-m-segment', $search);
        $this->assertStringContainsString('name="type" value="products"', $search);

        $detail = $this->assertMobileParity('/products/cotton-towel', 'shop.show');
        $this->assertStringContainsString('jf-m-shop-discussions', $detail);
        $ebook = $this->assertMobileParity('/products/forum-ebook', 'shop.show');
        $this->assertStringNotContainsString('DEMO-2026', $ebook);

        $this->addToCart('forum-ebook');
        $this->assertMobileParity('/checkout', 'shop.checkout');

        $this->addToCart();
        $cart = $this->assertMobileParity('/cart', 'shop.cart');
        $this->assertStringContainsString('jf-forum-split', $cart);
        $checkout = $this->assertMobileParity('/checkout', 'shop.checkout');
        $this->assertStringContainsString('name="forum_credits"', $checkout);
        $this->assertStringContainsString('data-jf-checkout', $checkout);
    }

    public function test_locales_render_shop_copy(): void
    {
        $this->become(SiteKind::SHOP);
        SiteRuntime::setFrontLocales(true, 'zh_CN', FrontLocale::codes());
        Once::flush();
        $this->addToCart();

        foreach (FrontLocale::codes() as $locale) {
            foreach (['/' => 'shop.home', '/products' => 'shop.index', '/products/canvas-tote' => 'shop.show', '/checkout' => 'shop.checkout'] as $path => $page) {
                $this->assertMobileParity(FrontLocale::urlFor($locale, $path), $page);
            }
        }
        $this->mobile(FrontLocale::urlFor('ar', '/'))->assertSee('dir="rtl"', false);
    }

    private function openGroup(): ShopGroup
    {
        $product = Product::query()->where('group_enabled', true)->firstOrFail();

        return ShopGroup::query()->create([
            'number' => 'GMOBILE1',
            'product_id' => $product->id,
            'need_size' => 2,
            'price' => 10,
            'status' => 'open',
            'expires_at' => now()->addDay(),
        ]);
    }

    /** @param  array<string, mixed>  $data */
    private function mobilePost(string $url, array $data = []): TestResponse
    {
        Once::flush();

        return $this->withHeader('User-Agent', self::PHONE_UA)->post($url, $data);
    }
}
