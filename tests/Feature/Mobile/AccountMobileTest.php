<?php

namespace Tests\Feature\Mobile;

use App\Enums\Forum\ForumPropEffect;
use App\Enums\Forum\ForumRelationTab;
use App\Enums\OrderStatus;
use App\Models\Forum\ForumMessage;
use App\Models\Forum\ForumProp;
use App\Models\Forum\ForumThread;
use App\Models\Forum\ForumUserProp;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Models\Shop\ShopAfterSale;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumNotifier;
use App\Support\Forum\ForumPosting;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumRegistration;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\ForumThreadInput;
use App\Support\FrontLocale;
use App\Support\ShopPasswordReset;
use App\Support\ShopWallet;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Once;
use Illuminate\Testing\TestResponse;
use Tests\MobileTestCase;

class AccountMobileTest extends MobileTestCase
{
    private const ADDRESS = ['name' => '买家', 'phone' => '13800000000', 'city' => '演示市', 'street' => '演示路 1 号'];

    public function test_shop_guest_pages(): void
    {
        $this->become(SiteKind::SHOP);

        $this->assertPages([
            '/login' => 'shop.login',
            '/register' => 'shop.register',
            '/forgot' => 'shop.forgot',
            '/reset/abc123?email=a@example.com' => 'shop.reset',
            '/orders' => 'shop.orders',
        ]);

        config(['jalen-site.shop_password_reset' => 'demo']);
        $this->assertStringContainsString('name="password_confirmation"', $this->assertMobileParity('/forgot', 'shop.forgot'));
        $this->mobile('/account')->assertRedirect('/login');
    }

    public function test_shop_member_pages(): void
    {
        $this->become(SiteKind::SHOP);
        $member = $this->member('mobileuser');
        $this->login($member);

        $product = Product::query()->where('slug', 'cotton-towel')->firstOrFail();
        $this->post('/account/addresses', [...self::ADDRESS, 'is_default' => 1])->assertSessionHas('shop_ok');
        $this->post('/favorite', ['product_id' => $product->id])->assertRedirect();
        ShopWallet::add($member, 30, 'recharge');
        $order = $this->placeOrder();
        $order->forceFill(['status' => OrderStatus::Delivered, 'paid_at' => now()])->save();
        $this->withSession(['shop_recent' => [$product->id]]);

        $pages = [
            '/account' => 'shop.account',
            '/account/profile' => 'shop.profile',
            '/account/addresses' => 'shop.addresses',
            '/account/favorites' => 'shop.favorites',
            '/account/points' => 'shop.points',
            '/account/wallet' => 'shop.wallet',
            '/account/coupons' => 'shop.coupons',
            '/account/after-sales' => 'shop.after-sales',
            '/account/reviews' => 'shop.reviews',
            '/account/history' => 'shop.history',
            '/orders' => 'shop.orders',
        ];
        foreach ($pages as $url => $page) {
            $html = $this->assertMobileParity($url, $page);
            $this->assertMatchesRegularExpression('/jf-m-account(nav|grid)/', $html, $url);
            $this->assertStringContainsString('css/front-mobile-account.css', $html, $url);
        }

        $this->mobile('/account/favorites')->assertSee('jf-m-product', false);
        $this->mobile('/account/history')->assertSee('jf-m-product', false);
        $this->assertMobileParity('/orders?status=unpaid', 'shop.orders');
        $this->assertMobileParity('/orders/'.$order->number, 'shop.order-show');
    }

    public function test_member_order_actions(): void
    {
        $this->become(SiteKind::SHOP);
        $this->login($this->member('orderer'));
        $order = $this->placeOrder();
        $url = '/orders/'.$order->number;

        $html = $this->assertMobileParity($url, 'shop.order-show');
        $this->assertStringContainsString('jf-m-account-order', $html);
        $this->assertStringContainsString($url.'/pay', $html);
        $this->mobilePost($url.'/pay')->assertSessionHas('shop_ok');
        $this->assertNotNull($order->fresh()->paid_at);

        $order->forceFill(['status' => OrderStatus::Shipped])->save();
        $this->assertStringContainsString($url.'/confirm', $this->assertMobileParity($url, 'shop.order-show'));
        $this->mobilePost($url.'/confirm')->assertSessionHas('shop_ok');

        $html = $this->assertMobileParity($url, 'shop.order-show');
        $this->assertStringContainsString('jf-m-account-orderfold', $html);
        $this->desktop($url)->assertDontSee('jf-m-account-orderfold', false);

        $this->mobilePost($url.'/after-sale', ['type' => 'return', 'reason' => '尺码不合'])->assertSessionHas('shop_ok');
        $this->assertMobileParity($url, 'shop.order-show');
        $this->assertStringContainsString('/cancel', $this->assertMobileParity('/account/after-sales', 'shop.after-sales'));

        ShopAfterSale::query()->where('order_id', $order->id)->update(['status' => 'approved']);
        $this->assertStringContainsString('return_express_no', $this->assertMobileParity($url, 'shop.order-show'));

        $item = $order->orderItems()->firstOrFail();
        $this->mobilePost($url.'/review', ['product_id' => $item->product_id, 'rating' => 4, 'content' => '手感不错'])->assertSessionHas('shop_ok');
        $this->assertStringContainsString('手感不错', $this->assertMobileParity('/account/reviews', 'shop.reviews'));

        $this->flushSession();
        $this->login($this->member('stranger'));
        $this->mobile($url)->assertNotFound();
    }

    public function test_guest_order_lookup(): void
    {
        $this->become(SiteKind::SHOP);
        $this->addToCart();
        $this->post('/checkout', [...self::ADDRESS, 'email' => 'guest-mobile@example.com'])->assertSessionHas('shop_ok');
        $order = Order::query()->latest('id')->firstOrFail();

        $this->assertStringContainsString('/orders/'.$order->number.'/pay', $this->assertMobileParity('/orders/'.$order->number, 'shop.order-show'));

        $this->flushSession();
        $this->mobile('/orders/'.$order->number)->assertNotFound();

        $html = $this->assertMobileParity('/orders?number='.$order->number.'&phone='.self::ADDRESS['phone'], 'shop.orders');
        $this->assertStringContainsString('jf-m-account-order', $html);
        $this->assertStringNotContainsString('/orders/'.$order->number.'/pay', $html);
        $this->assertStringNotContainsString('jf-m-accountnav', $html);

        $this->assertStringContainsString('jf-m-empty', $this->assertMobileParity('/orders?number=NOPE&phone=1', 'shop.orders'));
    }

    public function test_order_partial_keeps_desktop_signature(): void
    {
        $this->become(SiteKind::SHOP);
        $this->login($this->member('partial'));
        $order = $this->placeOrder();
        $order->forceFill(['status' => OrderStatus::Shipped])->save();
        $order->load(['orderItems.product', 'customer', 'address', 'traces', 'afterSales', 'pickupStore']);

        $html = view('front.mobile.shop.partials-order', ['order' => $order, 'rmaReasons' => collect()])->render();
        $this->assertStringContainsString($order->number, $html);
        $this->assertStringContainsString('name="reason"', $html);
        $this->assertStringContainsString('jf-m-account-orderops', $html);
    }

    public function test_mobile_login_register_and_reset(): void
    {
        $this->become(SiteKind::SHOP);
        $member = $this->member('signin');

        $this->from('/login')->mobilePost('/login', ['email' => $member->email, 'password' => 'wrong-pass'])->assertRedirect('/login');
        $this->assertGuest('shop');
        $this->mobile('/login')->assertOk()->assertSee('aria-invalid="true"', false);

        $this->mobilePost('/login', ['email' => $member->email, 'password' => 'Shop@1234'])->assertRedirect('/account');
        $this->assertAuthenticatedAs($member, 'shop');
        $this->mobile('/account')->assertOk()->assertSee('data-jf-page="shop.account"', false);
        $this->mobilePost('/logout')->assertRedirect();
        $this->assertGuest('shop');

        $token = str_repeat('a', 64);
        DB::table(ShopPasswordReset::TABLE)->insert(['email' => $member->email, 'token' => hash('sha256', $token), 'created_at' => now()]);
        $this->assertMobileParity('/reset/'.$token.'?email='.$member->email, 'shop.reset');
        $this->mobilePost('/reset/'.$token, ['email' => $member->email, 'password' => 'NewPass@1', 'password_confirmation' => 'NewPass@1'])->assertRedirect('/login');
        $this->assertTrue(Hash::check('NewPass@1', (string) $member->fresh()->password));

        $this->mobilePost('/register', ['name' => '新会员', 'email' => 'new@example.com', 'phone' => '13900000000', 'password' => 'Shop@1234'])
            ->assertRedirect('/account');
        $this->assertAuthenticated('shop');
    }

    public function test_forum_account_pages(): void
    {
        $this->become(SiteKind::FORUM_SHOP);
        $me = $this->member('forumme');
        $peer = $this->member('forumpeer');
        $thread = $this->thread($me, '我的移动端主题');
        $paid = ForumPosting::createThread(ForumProfiles::for($me), ForumBoards::findBySlug('guides'), new ForumThreadInput(
            title: '移动端专栏', body: 'PAIDSECRETBODY', price: 10, preview: '预览',
        ))->fresh();
        ForumPosting::reply(ForumProfiles::for($me), $thread, '我的回复内容');
        ForumPosting::reply(ForumProfiles::for($peer), $thread, '别人的回复');
        ForumNotifier::send($me->id, 'follow', $peer->id, null);
        ForumUserProp::query()->create([
            'customer_id' => $me->id,
            'prop_id' => ForumProp::query()->where('effect', ForumPropEffect::Sticky->value)->firstOrFail()->id,
            'qty' => 1,
        ]);

        $this->login($peer);
        $this->post('/forum/t/'.$paid->id.'/buy')->assertRedirect();
        $this->placeForumOrder();
        $this->post('/forum/my/messages/'.$me->id, ['body' => '来自对方的私信'])->assertSessionHasNoErrors();

        $this->login($me);
        $this->post('/forum/t/'.$thread->id.'/favorite')->assertRedirect();
        $this->post('/forum/social/follow/'.$peer->id)->assertSessionHasNoErrors();
        $this->post('/forum/drafts', ['board_id' => ForumBoards::findBySlug('lounge')->id, 'title' => '移动端草稿', 'body' => '草稿正文'])->assertSessionHasNoErrors();
        $this->addToCart('forum-ebook');
        $order = $this->placeForumOrder();

        $this->assertPages([
            '/forum/my/posts' => 'forum.my.posts',
            '/forum/my/posts?tab=replies' => 'forum.my.posts',
            '/forum/my/favorites' => 'forum.my.favorites',
            '/forum/my/notifications' => 'forum.my.notifications',
            '/forum/my/purchases' => 'forum.my.purchases',
            '/forum/my/credits' => 'forum.my.credits',
            '/forum/my/earnings' => 'forum.commerce.earnings',
            '/forum/my/drafts' => 'forum.content.drafts',
            '/forum/my/props' => 'forum.play.my-props',
            '/forum/my/messages' => 'forum.social.messages',
            '/forum/my/messages/'.$peer->id => 'forum.social.conversation',
            '/forum/my/relations' => 'forum.social.relations',
            '/forum/my/settings' => 'forum.social.settings',
        ]);
        foreach (ForumRelationTab::cases() as $tab) {
            $this->assertMobileParity('/forum/my/relations?tab='.$tab->value, 'forum.social.relations');
        }

        $this->mobile('/forum/my/posts')->assertSee('jf-m-thread', false)->assertDontSee('PAIDSECRETBODY');
        $this->mobile('/forum/my/favorites')->assertSee('我的移动端主题');
        $this->mobile('/forum/my/notifications')->assertSee('is-unread', false);
        $this->mobile('/forum/my/purchases')->assertSee('jf-forum-delivery', false);
        $this->mobile('/forum/my/earnings')->assertSee('移动端专栏');
        $this->mobile('/forum/my/drafts')->assertSee('移动端草稿');
        $this->mobile('/forum/my/props')->assertSee('jf-forum-play-inline', false);
        $this->mobile('/forum/my/relations')->assertSee('/forum/social/unfollow/'.$peer->id, false);

        $html = $this->assertMobileParity('/orders/'.$order->number, 'shop.order-show');
        $this->assertStringContainsString('jf-forum-commerce-reveal', $html);
        $this->assertMobileParity('/account', 'shop.account');
        $this->assertStringContainsString('name="signature"', $this->assertMobileParity('/account/profile', 'shop.profile'));
    }

    public function test_forum_register_and_unpaid_order(): void
    {
        $this->become(SiteKind::FORUM_SHOP);
        $html = $this->assertMobileParity('/register', 'shop.register');
        $this->assertStringContainsString('name="username"', $html);
        $this->assertStringContainsString('name="'.ForumRegistration::HONEYPOT.'"', $html);

        $this->login($this->member('unpaid'));
        $this->addToCart();
        $this->post('/checkout', [...self::ADDRESS, 'payment_method' => 'cash_on_delivery'])->assertSessionHas('shop_ok');
        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertStringContainsString('name="channel"', $this->assertMobileParity('/orders/'.$order->number, 'shop.order-show'));
    }

    public function test_mobile_message_sending(): void
    {
        $this->become(SiteKind::FORUM_SHOP);
        $alice = $this->member('alice');
        $bob = $this->member('bob');
        $url = '/forum/my/messages/'.$bob->id;

        $this->login($alice);
        $this->assertStringContainsString('jf-m-account-compose', $this->assertMobileParity($url, 'forum.social.conversation'));
        $this->mobilePost($url, ['body' => '手机私信 <b>你好</b>'])->assertRedirect($url);

        $message = ForumMessage::query()->where('sender_id', $alice->id)->firstOrFail();
        $html = $this->assertMobileParity($url, 'forum.social.conversation');
        $this->assertStringContainsString('id="m'.$message->id.'"', $html);
        $this->assertStringContainsString('is-own', $html);
        $this->assertStringContainsString('&lt;b&gt;你好&lt;/b&gt;', $html);

        $this->from($url)->mobilePost($url, ['body' => ''])->assertSessionHasErrors('body');
        $this->mobile($url)->assertOk()->assertSee('jf-field-error', false);

        $this->login($bob);
        $this->mobile('/forum/my/messages')->assertOk()->assertSee('alice')->assertSee('jf-m-count', false);
        $this->mobile('/forum/my/messages/'.$alice->id)->assertOk()->assertSee('/forum/my/messages/report/'.$message->id, false);

        ForumSettings::save(['pm_enabled' => false]);
        $html = $this->assertMobileParity('/forum/my/messages/'.$alice->id, 'forum.social.conversation');
        $this->assertStringContainsString('jf-m-account-denial', $html);
        $this->assertStringNotContainsString('jf-m-account-compose', $html);
    }

    public function test_locales_render_account_copy(): void
    {
        $this->become(SiteKind::SHOP);
        SiteRuntime::setFrontLocales(true, 'zh_CN', FrontLocale::codes());
        Once::flush();
        $this->login($this->member('polyglot'));

        foreach (FrontLocale::codes() as $locale) {
            $this->assertMobileParity(FrontLocale::urlFor($locale, '/account'), 'shop.account');
            $this->assertMobileParity(FrontLocale::urlFor($locale, '/account/addresses'), 'shop.addresses');
        }
    }

    /** @param  array<string, mixed>  $data */
    private function mobilePost(string $url, array $data = []): TestResponse
    {
        Once::flush();

        return $this->withHeader('User-Agent', self::PHONE_UA)->post($url, $data);
    }

    private function placeForumOrder(): Order
    {
        $this->post('/checkout', [...self::ADDRESS, 'payment_method' => 'demo_online'])->assertSessionHas('shop_ok');

        return Order::query()->latest('id')->firstOrFail();
    }

    private function thread(Customer $author, string $title): ForumThread
    {
        Once::flush();

        return ForumPosting::createThread(ForumProfiles::for($author), ForumBoards::findBySlug('lounge'), new ForumThreadInput(title: $title, body: '正文内容'));
    }
}
