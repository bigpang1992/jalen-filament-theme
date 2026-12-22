<?php

use App\Http\Controllers\Front\AiWorkflowController;
use App\Http\Controllers\Front\CatalogController;
use App\Http\Controllers\Front\CmsController;
use App\Http\Controllers\Front\HomeController;
use App\Http\Controllers\Front\ShopAccountController;
use App\Http\Controllers\Front\ShopController;
use App\Http\Middleware\EnsureShopMember;
use App\Http\Controllers\Front\LandingController;
use App\Http\Controllers\Front\RobotsController;
use App\Http\Controllers\Front\SaveLandingHeroCopy;
use App\Http\Controllers\Front\SaveOfficialHomeCopy;
use App\Http\Controllers\Front\SitemapController;
use App\Http\Controllers\Front\TemplateController;
use App\Http\Middleware\EnsureFrontModule;
use App\Http\Middleware\EnsureStarterGuide;
use App\Http\Middleware\EnsureShopFront;
use App\Http\Middleware\FrontMaintenance;
use App\Http\Middleware\SetFrontLocale;
use App\Support\FrontLocale;
use Illuminate\Support\Facades\Route;

$adminPath = trim((string) config('jalen-foundation.admin_path', 'admin'), '/');
$localePattern = implode('|', FrontLocale::codes());

$front = static function () use ($adminPath): void {
    Route::get('/', HomeController::class)->name('front.home');

    Route::get('/about', [CmsController::class, 'about'])->name('front.about');

    Route::middleware(EnsureStarterGuide::class)->group(function () use ($adminPath): void {
        Route::view('/docs', 'front.docs', [
            'adminPath' => $adminPath,
        ])->name('front.docs');

        Route::get('/ai', AiWorkflowController::class)
            ->name('front.ai');

        Route::get('/templates', [TemplateController::class, 'index'])
            ->name('front.templates.index');

        Route::get('/templates/{slug}', [TemplateController::class, 'show'])
            ->where('slug', '[a-z0-9\-]+')
            ->name('front.templates.show');

    });

    Route::post('/templates/{slug}/apply', [TemplateController::class, 'apply'])
        ->where('slug', '[a-z0-9\-]+')
        ->middleware([EnsureStarterGuide::class, 'throttle:20,1'])
        ->name('front.templates.apply');

    Route::post('/visual-edit/official-home', SaveOfficialHomeCopy::class)
        ->middleware('throttle:30,1')
        ->name('front.visual.official-home');

    Route::post('/visual-edit/landing/{slug}', SaveLandingHeroCopy::class)
        ->where('slug', '[a-z0-9\-]+')
        ->middleware('throttle:30,1')
        ->name('front.visual.landing');

    Route::get('/products', [CatalogController::class, 'products'])->name('front.cms.products');
    Route::get('/products/{slug}', [CatalogController::class, 'productShow'])
        ->where('slug', '[a-z0-9\-]+')
        ->name('front.cms.products.show');
    Route::get('/search', [CatalogController::class, 'search'])->name('front.cms.search');
    Route::get('/pages/{slug}', [CmsController::class, 'page'])
        ->where('slug', '[a-z0-9\-]+')
        ->name('front.cms.page');
    Route::get('/news', [CmsController::class, 'news'])->name('front.cms.news');
    Route::get('/news/{slug}', [CmsController::class, 'newsShow'])
        ->where('slug', '[a-z0-9\-]+')
        ->name('front.cms.news.show');

    Route::middleware(EnsureFrontModule::class.':cms')->group(function (): void {
        Route::get('/cases', [CmsController::class, 'cases'])->name('front.cms.cases');
        Route::get('/cases/{slug}', [CmsController::class, 'caseShow'])
            ->where('slug', '[a-z0-9\-]+')
            ->name('front.cms.cases.show');
        Route::get('/contact', [CmsController::class, 'contact'])->name('front.cms.contact');
        Route::post('/contact', [CmsController::class, 'submitContact'])
            ->middleware('throttle:10,1')
            ->name('front.cms.contact.submit');
        Route::get('/c/{slug}', [CmsController::class, 'channel'])
            ->where('slug', '[a-z0-9\-]+')
            ->name('front.cms.channel');
    });

    Route::middleware(EnsureShopFront::class)->group(function (): void {
        Route::get('/cart', [ShopController::class, 'cart'])->name('front.shop.cart');
        Route::post('/cart', [ShopController::class, 'addToCart'])
            ->middleware('throttle:30,1')
            ->name('front.shop.cart.add');
        Route::post('/cart/update', [ShopController::class, 'updateCart'])
            ->middleware('throttle:30,1')
            ->name('front.shop.cart.update');
        Route::post('/cart/select', [ShopController::class, 'selectCart'])
            ->middleware('throttle:30,1')
            ->name('front.shop.cart.select');
        Route::get('/checkout', [ShopController::class, 'checkout'])->name('front.shop.checkout');
        Route::post('/checkout', [ShopController::class, 'placeOrder'])
            ->middleware('throttle:10,1')
            ->name('front.shop.checkout.place');
        Route::get('/orders', [ShopController::class, 'orders'])
            ->middleware('throttle:20,1')
            ->name('front.shop.orders');
        Route::get('/orders/{number}', [ShopController::class, 'orderShow'])
            ->where('number', '[A-Za-z0-9]+')
            ->middleware('throttle:20,1')
            ->name('front.shop.order');
        Route::get('/help', [ShopController::class, 'help'])->name('front.shop.help');
        Route::get('/help/{slug}', [ShopController::class, 'helpShow'])
            ->where('slug', '[a-z0-9\-]+')
            ->name('front.shop.help.show');
        Route::get('/coupons', [ShopController::class, 'couponCenter'])->name('front.shop.coupon_center');
        Route::get('/groups', [ShopController::class, 'groups'])->name('front.shop.groups');
        Route::get('/seckills', [ShopController::class, 'seckills'])->name('front.shop.seckills');
        Route::get('/groups/{number}', [ShopController::class, 'groupShow'])
            ->where('number', '[A-Za-z0-9]+')
            ->name('front.shop.group');
        Route::get('/brands', [ShopController::class, 'brands'])->name('front.shop.brands');
        Route::get('/brands/{slug}', [ShopController::class, 'brandShow'])
            ->where('slug', '[a-z0-9\-]+')
            ->name('front.shop.brand');
        Route::get('/checkout/success/{number}', [ShopController::class, 'checkoutSuccess'])
            ->where('number', '[A-Za-z0-9]+')
            ->name('front.shop.checkout.success');
        Route::post('/orders/{number}/cancel', [ShopController::class, 'cancelOrder'])
            ->where('number', '[A-Za-z0-9]+')
            ->name('front.shop.order.cancel');
        Route::post('/orders/{number}/confirm', [ShopController::class, 'confirmOrder'])
            ->where('number', '[A-Za-z0-9]+')
            ->name('front.shop.order.confirm');
        Route::post('/orders/{number}/pay', [ShopController::class, 'payOrder'])
            ->where('number', '[A-Za-z0-9]+')
            ->name('front.shop.order.pay');
        Route::post('/orders/{number}/after-sale', [ShopController::class, 'applyAfterSale'])
            ->where('number', '[A-Za-z0-9]+')
            ->name('front.shop.order.after_sale');
        Route::post('/orders/{number}/after-sale/return', [ShopController::class, 'submitReturnExpress'])
            ->where('number', '[A-Za-z0-9]+')
            ->name('front.shop.order.after_sale.return');
        Route::post('/orders/{number}/after-sale/{id}/cancel', [ShopController::class, 'cancelAfterSale'])
            ->where('number', '[A-Za-z0-9]+')
            ->whereNumber('id')
            ->name('front.shop.order.after_sale.cancel');
        Route::post('/orders/{number}/review', [ShopController::class, 'review'])
            ->where('number', '[A-Za-z0-9]+')
            ->name('front.shop.order.review');
        Route::post('/favorite', [ShopController::class, 'toggleFavorite'])
            ->middleware('throttle:30,1')
            ->name('front.shop.favorite');

        Route::get('/forgot', [ShopAccountController::class, 'forgotForm'])->name('front.shop.forgot');
        Route::post('/forgot', [ShopAccountController::class, 'resetPassword'])
            ->middleware('throttle:8,1')
            ->name('front.shop.forgot.submit');
        Route::get('/reset/{token}', [ShopAccountController::class, 'resetForm'])
            ->where('token', '[A-Za-z0-9]+')
            ->name('front.shop.reset');
        Route::post('/reset/{token}', [ShopAccountController::class, 'resetWithToken'])
            ->where('token', '[A-Za-z0-9]+')
            ->middleware('throttle:8,1')
            ->name('front.shop.reset.submit');
        Route::get('/login', [ShopAccountController::class, 'loginForm'])->name('front.shop.login');
        Route::post('/login', [ShopAccountController::class, 'login'])
            ->middleware('throttle:10,1')
            ->name('front.shop.login.submit');
        Route::get('/register', [ShopAccountController::class, 'registerForm'])->name('front.shop.register');
        Route::post('/register', [ShopAccountController::class, 'register'])
            ->middleware('throttle:10,1')
            ->name('front.shop.register.submit');
        Route::post('/logout', [ShopAccountController::class, 'logout'])->name('front.shop.logout');

        Route::middleware(EnsureShopMember::class)->group(function (): void {
            Route::get('/account', [ShopAccountController::class, 'account'])->name('front.shop.account');
            Route::get('/account/profile', [ShopAccountController::class, 'profile'])->name('front.shop.profile');
            Route::post('/account/profile', [ShopAccountController::class, 'saveProfile'])->name('front.shop.profile.save');
            Route::post('/account/password', [ShopAccountController::class, 'savePassword'])->name('front.shop.password.save');
            Route::get('/account/addresses', [ShopAccountController::class, 'addresses'])->name('front.shop.addresses');
            Route::post('/account/addresses', [ShopAccountController::class, 'saveAddress'])->name('front.shop.addresses.save');
            Route::post('/account/addresses/{id}', [ShopAccountController::class, 'updateAddress'])
                ->whereNumber('id')
                ->name('front.shop.addresses.update');
            Route::post('/account/addresses/{id}/delete', [ShopAccountController::class, 'deleteAddress'])
                ->whereNumber('id')
                ->name('front.shop.addresses.delete');
            Route::get('/account/favorites', [ShopAccountController::class, 'favorites'])->name('front.shop.favorites');
            Route::get('/account/points', [ShopAccountController::class, 'points'])->name('front.shop.points');
            Route::get('/account/wallet', [ShopAccountController::class, 'wallet'])->name('front.shop.wallet');
            Route::post('/account/wallet', [ShopAccountController::class, 'rechargeWallet'])
                ->middleware('throttle:10,1')
                ->name('front.shop.wallet.recharge');
            Route::get('/account/after-sales', [ShopAccountController::class, 'afterSales'])->name('front.shop.after_sales');
            Route::get('/account/reviews', [ShopAccountController::class, 'reviews'])->name('front.shop.reviews');
            Route::get('/account/history', [ShopAccountController::class, 'history'])->name('front.shop.history');
            Route::get('/account/coupons', [ShopAccountController::class, 'coupons'])->name('front.shop.coupons');
            Route::post('/account/coupons', [ShopAccountController::class, 'claimCoupon'])->name('front.shop.coupons.claim');
        });
    });

    Route::middleware(EnsureFrontModule::class.':landing')->group(function (): void {
        Route::get('/lp/{slug}', [LandingController::class, 'show'])
            ->where('slug', '[a-z0-9\-]+')
            ->name('front.landing.show');
        Route::post('/lp/{slug}', [LandingController::class, 'submit'])
            ->where('slug', '[a-z0-9\-]+')
            ->middleware('throttle:10,1')
            ->name('front.landing.submit');
    });
};

// 无前缀 → 跳到偏好 locale（可分享 URL 统一为 /{locale}/...）
Route::get('/', static function () {
    return redirect('/'.FrontLocale::preferred());
});

foreach (['about', 'docs', 'ai', 'templates', 'news', 'cases', 'contact', 'products', 'search', 'cart', 'checkout', 'orders', 'help', 'login', 'register', 'account', 'seckills', 'coupons', 'groups', 'forgot', 'brands'] as $legacy) {
    Route::get('/'.$legacy, static function () use ($legacy) {
        return redirect('/'.FrontLocale::preferred().'/'.$legacy);
    });
}

Route::get('/templates/{slug}', static function (string $slug) {
    return redirect('/'.FrontLocale::preferred().'/templates/'.$slug);
})->where('slug', '[a-z0-9\-]+');

Route::get('/news/{slug}', static function (string $slug) {
    return redirect('/'.FrontLocale::preferred().'/news/'.$slug);
})->where('slug', '[a-z0-9\-]+');

Route::get('/products/{slug}', static function (string $slug) {
    return redirect('/'.FrontLocale::preferred().'/products/'.$slug);
})->where('slug', '[a-z0-9\-]+');

Route::get('/cases/{slug}', static function (string $slug) {
    return redirect('/'.FrontLocale::preferred().'/cases/'.$slug);
})->where('slug', '[a-z0-9\-]+');

Route::get('/pages/{slug}', static function (string $slug) {
    return redirect('/'.FrontLocale::preferred().'/pages/'.$slug);
})->where('slug', '[a-z0-9\-]+');

Route::get('/brands/{slug}', static function (string $slug) {
    return redirect('/'.FrontLocale::preferred().'/brands/'.$slug);
})->where('slug', '[a-z0-9\-]+');

Route::get('/lp/{slug}', static function (string $slug) {
    return redirect('/'.FrontLocale::preferred().'/lp/'.$slug);
})->where('slug', '[a-z0-9\-]+');

Route::get('/robots.txt', RobotsController::class)->name('front.robots');
Route::get('/sitemap.xml', SitemapController::class)->name('front.sitemap');

Route::prefix('{locale}')
    ->where(['locale' => $localePattern])
    ->middleware([SetFrontLocale::class, FrontMaintenance::class])
    ->group($front);
