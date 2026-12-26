<?php

use App\Http\Controllers\Front\CmsController;
use App\Http\Middleware\EnsureFrontModule;
use Illuminate\Support\Facades\Route;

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
