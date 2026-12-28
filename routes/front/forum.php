<?php

use App\Http\Controllers\Front\Forum\ForumAccountController;
use App\Http\Controllers\Front\Forum\ForumComposeController;
use App\Http\Controllers\Front\Forum\ForumEngageController;
use App\Http\Controllers\Front\Forum\ForumHomeController;
use App\Http\Controllers\Front\Forum\ForumImageController;
use App\Http\Controllers\Front\Forum\ForumModerationController;
use App\Http\Controllers\Front\Forum\ForumThreadController;
use App\Http\Controllers\Front\ShopCatalogController;
use App\Http\Middleware\EnsureForumFront;
use App\Http\Middleware\EnsureShopMember;
use App\Support\Forum\ForumImages;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureForumFront::class)->group(function (): void {
    Route::get('/shop', [ShopCatalogController::class, 'home'])->name('front.forum.shop');

    Route::prefix('forum')->name('front.forum.')->group(function (): void {
        Route::get('/', [ForumHomeController::class, 'index'])->name('index');
        Route::get('/b/{slug}', [ForumHomeController::class, 'board'])->where('slug', '[a-z0-9\-]+')->name('board');
        Route::get('/t/{id}', [ForumThreadController::class, 'show'])->whereNumber('id')->name('thread');
        Route::get('/u/{id}', [ForumAccountController::class, 'user'])->whereNumber('id')->name('user');
        Route::get('/membership', [ForumAccountController::class, 'membership'])->name('membership');
        Route::get('/img/{file}', [ForumImageController::class, 'show'])->where('file', ForumImages::FILE_PATTERN)->name('image');

        foreach (['social', 'content', 'play', 'commerce'] as $extension) {
            require __DIR__.'/forum/'.$extension.'.php';
        }

        Route::middleware(EnsureShopMember::class)->group(function (): void {
            Route::get('/new', [ForumComposeController::class, 'create'])->name('create');
            Route::post('/new', [ForumComposeController::class, 'store'])->middleware('throttle:10,1,forum-post')->name('store');
            Route::get('/edit/{id}', [ForumComposeController::class, 'edit'])->whereNumber('id')->name('edit');
            Route::post('/edit/{id}', [ForumComposeController::class, 'update'])->whereNumber('id')->middleware('throttle:20,1,forum-edit')->name('update');
            Route::get('/edit/post/{id}', [ForumComposeController::class, 'editPost'])->whereNumber('id')->name('post.edit');
            Route::post('/edit/post/{id}', [ForumComposeController::class, 'updatePost'])->whereNumber('id')->middleware('throttle:20,1,forum-edit')->name('post.update');
            Route::post('/t/{id}/reply', [ForumComposeController::class, 'reply'])->whereNumber('id')->middleware('throttle:20,1,forum-reply')->name('reply');
            Route::post('/p/{id}/delete', [ForumComposeController::class, 'destroy'])->whereNumber('id')->middleware('throttle:20,1,forum-delete')->name('post.delete');

            Route::middleware('throttle:60,1,forum-engage')->group(function (): void {
                Route::post('/p/{id}/like', [ForumEngageController::class, 'like'])->whereNumber('id')->name('like');
                Route::post('/t/{id}/favorite', [ForumEngageController::class, 'favorite'])->whereNumber('id')->name('favorite');
                Route::post('/t/{id}/vote', [ForumEngageController::class, 'vote'])->whereNumber('id')->name('vote');
                Route::post('/checkin', [ForumEngageController::class, 'checkin'])->name('checkin');
                Route::post('/my/notifications/read', [ForumAccountController::class, 'readNotifications'])->name('my.notifications.read');
            });
            Route::post('/p/{id}/report', [ForumEngageController::class, 'report'])->whereNumber('id')->middleware('throttle:5,1,forum-report')->name('report');
            Route::post('/t/{id}/buy', [ForumEngageController::class, 'buy'])->whereNumber('id')->middleware('throttle:10,1,forum-buy')->name('buy');

            Route::get('/moderate', [ForumModerationController::class, 'index'])->name('moderate');
            Route::post('/moderate/t/{id}', [ForumModerationController::class, 'thread'])->whereNumber('id')->middleware('throttle:60,1,forum-mod')->name('moderate.thread');
            Route::post('/moderate/p/{id}', [ForumModerationController::class, 'post'])->whereNumber('id')->middleware('throttle:60,1,forum-mod')->name('moderate.post');

            Route::get('/my/posts', [ForumAccountController::class, 'posts'])->name('my.posts');
            Route::get('/my/favorites', [ForumAccountController::class, 'favorites'])->name('my.favorites');
            Route::get('/my/notifications', [ForumAccountController::class, 'notifications'])->name('my.notifications');
            Route::get('/my/purchases', [ForumAccountController::class, 'purchases'])->name('my.purchases');
            Route::get('/my/credits', [ForumAccountController::class, 'credits'])->name('my.credits');
        });
    });
});
