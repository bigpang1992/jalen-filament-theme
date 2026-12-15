<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/'.trim((string) config('jalen-foundation.admin_path', 'admin'), '/'));