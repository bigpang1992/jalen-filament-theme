<?php

use App\Http\Controllers\Front\CustomerEmailVerificationController;
use App\Http\Controllers\Front\ShopAccountController;
use App\Http\Controllers\Front\ShopCartController;
use App\Http\Controllers\Front\ShopCatalogController;
use App\Http\Controllers\Front\ShopContentController;
use App\Http\Controllers\Front\ShopDistributionController;
use App\Http\Controllers\Front\ShopOrderController;
use App\Http\Controllers\Front\SocialAuthController;
use App\Http\Middleware\EnsureShopFront;
use App\Http\Middleware\EnsureShopMember;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureShopFront::class)->group(function (): void {
    Route::get('/cart', [ShopCartController::class, 'cart'])->name('front.shop.cart');
    Route::post('/cart', [ShopCartController::class, 'addToCart'])
        ->middleware('throttle:30,1')
        ->name('front.shop.cart.add');
    Route::post('/cart/update', [ShopCartController::class, 'updateCart'])
        ->middleware('throttle:30,1')
        ->name('front.shop.cart.update');
    Route::post('/cart/select', [ShopCartController::class, 'selectCart'])
        ->middleware('throttle:30,1')
        ->name('front.shop.cart.select');
    Route::post('/favorite', [ShopCartController::class, 'toggleFavorite'])
        ->middleware('throttle:30,1')
        ->name('front.shop.favorite');

    Route::get('/checkout', [ShopOrderController::class, 'checkout'])->name('front.shop.checkout');
    Route::post('/checkout', [ShopOrderController::class, 'placeOrder'])
        ->middleware('throttle:10,1')
        ->name('front.shop.checkout.place');
    Route::get('/checkout/success/{number}', [ShopOrderController::class, 'checkoutSuccess'])
        ->where('number', '[A-Za-z0-9]+')
        ->name('front.shop.checkout.success');
    Route::get('/orders', [ShopOrderController::class, 'orders'])
        ->middleware('throttle:20,1')
        ->name('front.shop.orders');
    Route::get('/orders/{number}', [ShopOrderController::class, 'orderShow'])
        ->where('number', '[A-Za-z0-9]+')
        ->middleware('throttle:20,1')
        ->name('front.shop.order');
    Route::post('/orders/{number}/cancel', [ShopOrderController::class, 'cancelOrder'])
        ->where('number', '[A-Za-z0-9]+')
        ->middleware('throttle:20,1,shop-order-cancel')
        ->name('front.shop.order.cancel');
    Route::post('/orders/{number}/confirm', [ShopOrderController::class, 'confirmOrder'])
        ->where('number', '[A-Za-z0-9]+')
        ->middleware('throttle:20,1,shop-order-confirm')
        ->name('front.shop.order.confirm');
    Route::post('/orders/{number}/pay', [ShopOrderController::class, 'payOrder'])
        ->where('number', '[A-Za-z0-9]+')
        ->middleware('throttle:20,1,shop-order-pay')
        ->name('front.shop.order.pay');
    Route::post('/orders/{number}/after-sale', [ShopOrderController::class, 'applyAfterSale'])
        ->where('number', '[A-Za-z0-9]+')
        ->middleware('throttle:10,1,shop-after-sale')
        ->name('front.shop.order.after_sale');
    Route::post('/orders/{number}/after-sale/return', [ShopOrderController::class, 'submitReturnExpress'])
        ->where('number', '[A-Za-z0-9]+')
        ->middleware('throttle:10,1,shop-after-sale-return')
        ->name('front.shop.order.after_sale.return');
    Route::post('/orders/{number}/after-sale/{id}/cancel', [ShopOrderController::class, 'cancelAfterSale'])
        ->where('number', '[A-Za-z0-9]+')
        ->whereNumber('id')
        ->middleware('throttle:10,1,shop-after-sale-cancel')
        ->name('front.shop.order.after_sale.cancel');
    Route::post('/orders/{number}/review', [ShopOrderController::class, 'review'])
        ->where('number', '[A-Za-z0-9]+')
        ->middleware('throttle:10,1,shop-review')
        ->name('front.shop.order.review');

    Route::get('/help', [ShopContentController::class, 'help'])->name('front.shop.help');
    Route::get('/help/{slug}', [ShopContentController::class, 'helpShow'])
        ->where('slug', '[a-z0-9\-]+')
        ->name('front.shop.help.show');
    Route::get('/coupons', [ShopContentController::class, 'couponCenter'])->name('front.shop.coupon_center');
    Route::get('/groups', [ShopContentController::class, 'groups'])->name('front.shop.groups');
    Route::get('/seckills', [ShopContentController::class, 'seckills'])->name('front.shop.seckills');
    Route::get('/groups/{number}', [ShopContentController::class, 'groupShow'])
        ->where('number', '[A-Za-z0-9]+')
        ->name('front.shop.group');

    Route::get('/brands', [ShopCatalogController::class, 'brands'])->name('front.shop.brands');
    Route::get('/brands/{slug}', [ShopCatalogController::class, 'brandShow'])
        ->where('slug', '[a-z0-9\-]+')
        ->name('front.shop.brand');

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
    Route::post('/logout', [ShopAccountController::class, 'logout'])->middleware('throttle:30,1,shop-logout')->name('front.shop.logout');

    Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])
        ->where('provider', '[a-z0-9\-]+')
        ->middleware('throttle:20,1,shop-social-redirect')
        ->name('front.shop.social.redirect');
    Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])
        ->where('provider', '[a-z0-9\-]+')
        ->middleware('throttle:20,1,shop-social-callback')
        ->name('front.shop.social.callback');
    Route::get('/account/email/verify/{id}/{hash}', [CustomerEmailVerificationController::class, 'verify'])
        ->whereNumber('id')
        ->where('hash', '[A-Fa-f0-9]{40}')
        ->middleware(['signed', 'throttle:12,1,shop-email-verify'])
        ->name('front.shop.email.verify');

    Route::middleware(EnsureShopMember::class)->group(function (): void {
        Route::get('/account', [ShopAccountController::class, 'account'])->name('front.shop.account');
        Route::get('/account/profile', [ShopAccountController::class, 'profile'])->name('front.shop.profile');
        Route::post('/account/profile', [ShopAccountController::class, 'saveProfile'])->middleware('throttle:10,1,shop-profile')->name('front.shop.profile.save');
        Route::post('/account/password', [ShopAccountController::class, 'savePassword'])->middleware('throttle:5,1,shop-password')->name('front.shop.password.save');
        Route::post('/account/social/{provider}/unlink', [SocialAuthController::class, 'unlink'])
            ->where('provider', '[a-z0-9\-]+')
            ->middleware('throttle:10,1,shop-social-unlink')
            ->name('front.shop.social.unlink');
        Route::post('/account/email/verify/resend', [CustomerEmailVerificationController::class, 'resend'])
            ->middleware('throttle:3,1,shop-email-resend')
            ->name('front.shop.email.resend');
        Route::get('/account/addresses', [ShopAccountController::class, 'addresses'])->name('front.shop.addresses');
        Route::post('/account/addresses', [ShopAccountController::class, 'saveAddress'])->middleware('throttle:10,1,shop-address-save')->name('front.shop.addresses.save');
        Route::post('/account/addresses/{id}', [ShopAccountController::class, 'updateAddress'])
            ->whereNumber('id')
            ->middleware('throttle:20,1,shop-address-update')
            ->name('front.shop.addresses.update');
        Route::post('/account/addresses/{id}/delete', [ShopAccountController::class, 'deleteAddress'])
            ->whereNumber('id')
            ->middleware('throttle:20,1,shop-address-delete')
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
        Route::post('/account/coupons', [ShopAccountController::class, 'claimCoupon'])->middleware('throttle:10,1,shop-coupon-claim')->name('front.shop.coupons.claim');
        Route::get('/account/distribution', [ShopDistributionController::class, 'index'])->name('front.shop.distribution');
        Route::post('/account/distribution/withdraw', [ShopDistributionController::class, 'withdraw'])
            ->middleware('throttle:10,1,dist-withdraw')
            ->name('front.shop.distribution.withdraw');
        Route::post('/account/distribution/tax', [ShopDistributionController::class, 'saveTax'])
            ->middleware('throttle:10,1,dist-tax')
            ->name('front.shop.distribution.tax');
        Route::post('/account/distribution/agree', [ShopDistributionController::class, 'agree'])
            ->middleware('throttle:10,1,dist-agree')
            ->name('front.shop.distribution.agree');
        Route::post('/account/distribution/apply', [ShopDistributionController::class, 'apply'])
            ->middleware('throttle:10,1,dist-apply')
            ->name('front.shop.distribution.apply');
    });
});
