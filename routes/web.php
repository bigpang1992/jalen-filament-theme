<?php

use Illuminate\Support\Facades\Route;

$adminPath = trim((string) config('jalen-foundation.admin_path', 'admin'), '/');

Route::view('/', 'front.home', [
    'adminPath' => $adminPath,
])->name('front.home');

Route::view('/about', 'front.about', [
    'adminPath' => $adminPath,
])->name('front.about');

Route::view('/docs', 'front.docs', [
    'adminPath' => $adminPath,
])->name('front.docs');
