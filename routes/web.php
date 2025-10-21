<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Nawasara\GooglePeople\Controllers\GoogleAuthController;

// bungkus route dengan middleware web dan auth agar terlindungi otentikasi
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/google/login', [GoogleAuthController::class, 'redirectToGoogle'])
        ->name('google.login');

    Route::get('/google/callback', [GoogleAuthController::class, 'callback'])
        ->name('google.callback');
});
