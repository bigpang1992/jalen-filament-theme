<?php

use App\Http\Controllers\Front\AiWorkflowController;
use App\Http\Controllers\Front\CmsController;
use App\Http\Controllers\Front\HomeController;
use App\Http\Controllers\Front\LandingController;
use App\Http\Controllers\Front\SitemapController;
use App\Http\Controllers\Front\TemplateController;
use App\Http\Middleware\EnsureFrontModule;
use App\Http\Middleware\FrontMaintenance;
use App\Http\Middleware\SetFrontLocale;
use App\Support\FrontLocale;
use Illuminate\Support\Facades\Route;

$adminPath = trim((string) config('jalen-foundation.admin_path', 'admin'), '/');
$localePattern = implode('|', FrontLocale::codes());

$front = static function () use ($adminPath): void {
    Route::get('/', HomeController::class)->name('front.home');

    Route::get('/about', [CmsController::class, 'about'])->name('front.about');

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

    Route::post('/templates/{slug}/apply', [TemplateController::class, 'apply'])
        ->where('slug', '[a-z0-9\-]+')
        ->middleware('throttle:20,1')
        ->name('front.templates.apply');

    Route::middleware(EnsureFrontModule::class.':cms')->group(function (): void {
        Route::get('/news', [CmsController::class, 'news'])->name('front.cms.news');
        Route::get('/news/{slug}', [CmsController::class, 'newsShow'])
            ->where('slug', '[a-z0-9\-]+')
            ->name('front.cms.news.show');
        Route::get('/products', [CmsController::class, 'products'])->name('front.cms.products');
        Route::get('/products/{slug}', [CmsController::class, 'productShow'])
            ->where('slug', '[a-z0-9\-]+')
            ->name('front.cms.products.show');
        Route::get('/search', [CmsController::class, 'search'])->name('front.cms.search');
        Route::get('/cases', [CmsController::class, 'cases'])->name('front.cms.cases');
        Route::get('/cases/{slug}', [CmsController::class, 'caseShow'])
            ->where('slug', '[a-z0-9\-]+')
            ->name('front.cms.cases.show');
        Route::get('/contact', [CmsController::class, 'contact'])->name('front.cms.contact');
        Route::post('/contact', [CmsController::class, 'submitContact'])
            ->middleware('throttle:10,1')
            ->name('front.cms.contact.submit');
        Route::get('/pages/{slug}', [CmsController::class, 'page'])
            ->where('slug', '[a-z0-9\-]+')
            ->name('front.cms.page');
        Route::get('/c/{slug}', [CmsController::class, 'channel'])
            ->where('slug', '[a-z0-9\-]+')
            ->name('front.cms.channel');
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

foreach (['about', 'docs', 'ai', 'templates', 'news', 'cases', 'contact', 'products', 'search'] as $legacy) {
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

Route::get('/lp/{slug}', static function (string $slug) {
    return redirect('/'.FrontLocale::preferred().'/lp/'.$slug);
})->where('slug', '[a-z0-9\-]+');

Route::get('/sitemap.xml', SitemapController::class)->name('front.sitemap');

Route::prefix('{locale}')
    ->where(['locale' => $localePattern])
    ->middleware([SetFrontLocale::class, FrontMaintenance::class])
    ->group($front);
