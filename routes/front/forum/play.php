<?php

use App\Http\Controllers\Front\Forum\ForumModerationController;
use App\Http\Controllers\Front\Forum\Play\ForumBountyController;
use App\Http\Controllers\Front\Forum\Play\ForumGuideController;
use App\Http\Controllers\Front\Forum\Play\ForumMedalController;
use App\Http\Controllers\Front\Forum\Play\ForumPropController;
use App\Http\Controllers\Front\Forum\Play\ForumRatingController;
use App\Http\Controllers\Front\Forum\Play\ForumTrashController;
use App\Http\Middleware\EnsureShopMember;
use Illuminate\Support\Facades\Route;

Route::get('/guide', [ForumGuideController::class, 'index'])->name('guide');
Route::get('/medals', [ForumMedalController::class, 'index'])->name('medals');
Route::get('/props', [ForumPropController::class, 'index'])->name('props');

Route::middleware(EnsureShopMember::class)->group(function (): void {
    Route::get('/my/props', [ForumPropController::class, 'mine'])->name('my.props');
    Route::post('/props/{id}/buy', [ForumPropController::class, 'buy'])->whereNumber('id')->middleware('throttle:20,1,forum-prop-buy')->name('props.buy');
    Route::post('/props/{id}/use', [ForumPropController::class, 'use'])->whereNumber('id')->middleware('throttle:20,1,forum-prop-use')->name('props.use');

    Route::post('/p/{id}/rate', [ForumRatingController::class, 'store'])->whereNumber('id')->middleware('throttle:20,1,forum-rate')->name('rate');
    Route::post('/p/{id}/bounty', [ForumBountyController::class, 'accept'])->whereNumber('id')->middleware('throttle:10,1,forum-bounty')->name('bounty.accept');
    Route::post('/t/{id}/bounty/cancel', [ForumBountyController::class, 'cancel'])->whereNumber('id')->middleware('throttle:10,1,forum-bounty-cancel')->name('bounty.cancel');

    Route::get('/moderate/trash', [ForumTrashController::class, 'index'])->name('moderate.trash');
    Route::post('/moderate/trash/{id}', [ForumTrashController::class, 'act'])->whereNumber('id')->middleware('throttle:30,1,forum-trash')->name('moderate.trash.act');
    Route::post('/moderate/bulk', [ForumModerationController::class, 'bulk'])->middleware('throttle:10,1,forum-bulk')->name('moderate.bulk');
    Route::post('/moderate/review', [ForumModerationController::class, 'review'])->middleware('throttle:10,1,forum-review')->name('moderate.review');
});
