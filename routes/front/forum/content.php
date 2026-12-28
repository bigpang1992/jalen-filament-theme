<?php

use App\Http\Controllers\Front\Forum\Content\ForumAttachmentController;
use App\Http\Controllers\Front\Forum\Content\ForumDraftController;
use App\Http\Controllers\Front\Forum\Content\ForumRevisionController;
use App\Http\Controllers\Front\Forum\Content\ForumTagController;
use App\Http\Middleware\EnsureShopMember;
use Illuminate\Support\Facades\Route;

Route::get('/tags', [ForumTagController::class, 'index'])->name('tags');
Route::get('/tags/{id}', [ForumTagController::class, 'show'])->whereNumber('id')->name('tag');

Route::middleware(EnsureShopMember::class)->group(function (): void {
    Route::post('/attachments/{id}', [ForumAttachmentController::class, 'download'])->whereNumber('id')->middleware('throttle:30,1,forum-attachment')->name('attachments.download');
    Route::post('/attachments/{id}/settings', [ForumAttachmentController::class, 'update'])->whereNumber('id')->middleware('throttle:20,1,forum-attachment-edit')->name('attachments.update');
    Route::get('/p/{id}/revisions', [ForumRevisionController::class, 'index'])->whereNumber('id')->name('revisions');

    Route::get('/my/drafts', [ForumDraftController::class, 'index'])->name('my.drafts');
    Route::post('/drafts', [ForumDraftController::class, 'store'])->middleware('throttle:20,1,forum-draft')->name('drafts.store');
    Route::post('/drafts/{id}/delete', [ForumDraftController::class, 'destroy'])->whereNumber('id')->middleware('throttle:20,1,forum-draft-delete')->name('drafts.delete');
});
