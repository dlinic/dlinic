<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Mobile Client & NativePHP Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web/preview routes for the mobile application.
| These routes are assigned to the "web" middleware group.
|
*/

Route::name('mobile.')->group(function () {
    // Mobile Home Screen
    Route::view('/home', 'mobile.home')->name('home');

    // Unified Mobile App Preview
    Route::view('/clinic-app', 'clinic_app.unified_app')->name('clinic-app.preview');
});
