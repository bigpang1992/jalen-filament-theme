<?php

use App\Http\Controllers\Front\LandingController;
use App\Http\Middleware\EnsureFrontModule;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureFrontModule::class.':landing')->group(function (): void {
    Route::get('/lp/{slug}', [LandingController::class, 'show'])
        ->where('slug', '[a-z0-9\-]+')
        ->name('front.landing.show');
    Route::post('/lp/{slug}', [LandingController::class, 'submit'])
        ->where('slug', '[a-z0-9\-]+')
        ->middleware('throttle:10,1')
        ->name('front.landing.submit');
});
