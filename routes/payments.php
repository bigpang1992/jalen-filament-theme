<?php

use App\Http\Controllers\PaymentCallbackController;
use Illuminate\Support\Facades\Route;

Route::post('/payments/callback/{channel}', PaymentCallbackController::class)
    ->where('channel', '[a-z0-9_]+')
    ->middleware('throttle:120,1,payment-callback')
    ->name('payments.callback');
