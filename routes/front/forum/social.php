<?php

use App\Http\Controllers\Front\Forum\Social\ForumMemberDirectoryController;
use App\Http\Controllers\Front\Forum\Social\ForumMessageController;
use App\Http\Controllers\Front\Forum\Social\ForumRelationController;
use App\Http\Controllers\Front\Forum\Social\ForumSocialSettingsController;
use App\Http\Middleware\EnsureForumMessages;
use App\Http\Middleware\EnsureShopMember;
use Illuminate\Support\Facades\Route;

Route::get('/online', [ForumMemberDirectoryController::class, 'online'])->name('online');
Route::get('/ranking', [ForumMemberDirectoryController::class, 'ranking'])->name('ranking');

Route::middleware(EnsureShopMember::class)->group(function (): void {
    Route::middleware(EnsureForumMessages::class)->group(function (): void {
        Route::get('/my/messages', [ForumMessageController::class, 'index'])->name('my.messages');
        Route::post('/my/messages/report/{message}', [ForumMessageController::class, 'report'])
            ->whereNumber('message')->middleware('throttle:5,1,forum-pm-report')->name('my.messages.report');
        Route::get('/my/messages/{id}', [ForumMessageController::class, 'show'])->whereNumber('id')->name('my.messages.show');
        Route::post('/my/messages/{id}', [ForumMessageController::class, 'send'])
            ->whereNumber('id')->middleware('throttle:20,1,forum-pm')->name('my.messages.send');
        Route::middleware('throttle:30,1,forum-pm-manage')->group(function (): void {
            Route::post('/my/messages/{id}/hide', [ForumMessageController::class, 'hide'])->whereNumber('id')->name('my.messages.hide');
            Route::post('/my/messages/{id}/clear', [ForumMessageController::class, 'clear'])->whereNumber('id')->name('my.messages.clear');
        });
    });

    Route::get('/my/relations', [ForumRelationController::class, 'index'])->name('my.relations');
    Route::middleware('throttle:40,1,forum-social')->group(function (): void {
        foreach (['follow', 'unfollow', 'block', 'unblock'] as $action) {
            Route::post('/social/'.$action.'/{id}', [ForumRelationController::class, $action])->whereNumber('id')->name('social.'.$action);
        }
    });

    Route::get('/my/settings', [ForumSocialSettingsController::class, 'edit'])->name('my.settings');
    Route::post('/my/settings', [ForumSocialSettingsController::class, 'update'])
        ->middleware('throttle:20,1,forum-my-settings')->name('my.settings.update');
});
