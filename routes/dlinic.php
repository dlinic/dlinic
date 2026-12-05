<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Legacy Dlinic prototype routes
|--------------------------------------------------------------------------
| These routes previously exposed static preview screens. Keep the route names
| available for old links, but send users into the authenticated mobile app.
*/

Route::prefix('dlinic')->name('dlinic.')->middleware([\App\Http\Middleware\EnsureClinicIsActive::class])->group(function () {
    Route::get('/', \App\Http\Controllers\Mobile\LegacyDlinicRedirectController::class);
    Route::get('/home', \App\Http\Controllers\Mobile\LegacyDlinicRedirectController::class)->name('home');
    Route::get('/doctor-profile', \App\Http\Controllers\Mobile\LegacyDlinicRedirectController::class)->name('doctor-profile');
    Route::get('/ui-kit', \App\Http\Controllers\Mobile\LegacyDlinicRedirectController::class)->name('ui-kit');
});
