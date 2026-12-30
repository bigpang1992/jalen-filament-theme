<?php

use App\Http\Controllers\Front\AiCsController;
use App\Http\Controllers\Front\AiWorkflowController;
use App\Http\Controllers\Front\CatalogController;
use App\Http\Controllers\Front\CmsController;
use App\Http\Controllers\Front\HomeController;
use App\Http\Controllers\Front\PrivacyConsentController;
use App\Http\Controllers\Front\RobotsController;
use App\Http\Controllers\Front\SaveLandingHeroCopy;
use App\Http\Controllers\Front\SaveOfficialHomeCopy;
use App\Http\Controllers\Front\SitemapController;
use App\Http\Controllers\Front\TemplateController;
use App\Http\Controllers\Front\ViewModeController;
use App\Http\Middleware\DetectFrontDevice;
use App\Http\Middleware\EnsureStarterGuide;
use App\Http\Middleware\FrontMaintenance;
use App\Http\Middleware\SetFrontLocale;
use App\Http\Middleware\TrackFrontFormFeedback;
use App\Support\FrontLocale;
use App\Support\Mobile\FrontView;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$adminPath = trim((string) config('jalen-foundation.admin_path', 'admin'), '/');
$localePattern = implode('|', FrontLocale::codes());

$front = static function () use ($adminPath): void {
    Route::get('/', HomeController::class)->name('front.home');
    Route::get('/about', [CmsController::class, 'about'])->name('front.about');
    Route::post('/view-mode', ViewModeController::class)
        ->middleware('throttle:20,1,front-view-mode')
        ->name('front.view-mode');
    Route::post('/privacy/consent', PrivacyConsentController::class)
        ->middleware('throttle:30,1,front-privacy-consent')
        ->name('front.privacy.consent');

    Route::post('/cs/session', [AiCsController::class, 'session'])
        ->middleware('throttle:30,1,front-ai-cs-session')
        ->name('front.ai-cs.session');
    Route::get('/cs/history', [AiCsController::class, 'history'])
        ->middleware('throttle:60,1,front-ai-cs-history')
        ->name('front.ai-cs.history');
    Route::post('/cs/ask', [AiCsController::class, 'ask'])
        ->middleware('throttle:20,1,front-ai-cs-ask')
        ->name('front.ai-cs.ask');

    Route::middleware(EnsureStarterGuide::class)->group(function () use ($adminPath): void {
        Route::get('/docs', static fn () => FrontView::page('front.docs', [
            'adminPath' => $adminPath,
        ]))->name('front.docs');

        Route::get('/ai', AiWorkflowController::class)->name('front.ai');
        Route::get('/templates', [TemplateController::class, 'index'])->name('front.templates.index');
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

    require __DIR__.'/front/cms.php';
    require __DIR__.'/front/shop.php';
    require __DIR__.'/front/forum.php';
    require __DIR__.'/front/landing.php';
};

require __DIR__.'/payments.php';

Route::get('/robots.txt', RobotsController::class)->name('front.robots');
Route::get('/sitemap.xml', SitemapController::class)->name('front.sitemap');

// 命名路由保留 /{locale}，route() 才能带语言；默认语言再由 URL 格式化剥掉前缀。
Route::prefix('{locale}')
    ->where(['locale' => $localePattern])
    ->middleware([SetFrontLocale::class, DetectFrontDevice::class, FrontMaintenance::class, TrackFrontFormFeedback::class])
    ->group($front);

Route::middleware([SetFrontLocale::class, DetectFrontDevice::class, FrontMaintenance::class, TrackFrontFormFeedback::class])
    ->group($front);

Route::any('/{locale}/{path?}', static function (Request $request, string $locale, ?string $path = null) {
    $normalized = FrontLocale::normalize($locale);
    $rest = is_string($path) && $path !== '' ? '/'.$path : '/';
    $query = $request->getQueryString();

    if ($normalized === FrontLocale::defaultCode()) {
        $target = $rest === '/' ? '/' : $rest;

        return FrontLocale::redirectStrippingDefaultPrefix($query ? $target.'?'.$query : $target);
    }

    abort(404);
})->where(['locale' => $localePattern, 'path' => '.*']);
