<?php

use App\Http\Controllers\Front\Forum\Commerce\ForumDeliveryController;
use App\Http\Controllers\Front\Forum\Commerce\ForumPaidThreadController;
use App\Http\Middleware\EnsureShopMember;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureShopMember::class)->group(function (): void {
    Route::get('/my/earnings', [ForumPaidThreadController::class, 'earnings'])->name('my.earnings');
    Route::post('/commerce/deliveries/{id}/reveal', [ForumDeliveryController::class, 'reveal'])
        ->whereNumber('id')->middleware('throttle:20,1,forum-commerce-reveal')->name('commerce.reveal');
    Route::post('/commerce/threads/{id}/listing', [ForumPaidThreadController::class, 'listing'])
        ->whereNumber('id')->middleware('throttle:10,1,forum-commerce-listing')->name('commerce.listing');
    Route::post('/commerce/threads/{id}/price', [ForumPaidThreadController::class, 'reprice'])
        ->whereNumber('id')->middleware('throttle:10,1,forum-commerce-price')->name('commerce.reprice');
});
