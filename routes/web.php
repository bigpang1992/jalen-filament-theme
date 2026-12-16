<?php

use App\Http\Controllers\Front\AiWorkflowController;
use App\Http\Controllers\Front\SitemapController;
use App\Http\Controllers\Front\TemplateController;
use App\Http\Middleware\FrontMaintenance;
use App\Http\Middleware\SetFrontLocale;
use App\Support\FrontLocale;
use Illuminate\Support\Facades\Route;

$adminPath = trim((string) config('jalen-foundation.admin_path', 'admin'), '/');
$localePattern = implode('|', FrontLocale::codes());

$front = static function () use ($adminPath): void {
    Route::view('/', 'front.home', [
        'adminPath' => $adminPath,
    ])->name('front.home');

    Route::view('/about', 'front.about', [
        'adminPath' => $adminPath,
    ])->name('front.about');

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
};

// 无前缀 → 跳到偏好 locale（可分享 URL 统一为 /{locale}/...）
Route::get('/', static function () {
    return redirect('/'.FrontLocale::preferred());
});

foreach (['about', 'docs', 'ai', 'templates'] as $legacy) {
    Route::get('/'.$legacy, static function () use ($legacy) {
        return redirect('/'.FrontLocale::preferred().'/'.$legacy);
    });
}

Route::get('/templates/{slug}', static function (string $slug) {
    return redirect('/'.FrontLocale::preferred().'/templates/'.$slug);
})->where('slug', '[a-z0-9\-]+');

Route::get('/sitemap.xml', SitemapController::class)->name('front.sitemap');

Route::prefix('{locale}')
    ->where(['locale' => $localePattern])
    ->middleware([SetFrontLocale::class, FrontMaintenance::class])
    ->group($front);
