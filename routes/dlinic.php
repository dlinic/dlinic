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
    $mobileEntry = static fn () => redirect()->route('mobile.onboarding');

    Route::get('/', $mobileEntry);
    Route::get('/home', $mobileEntry)->name('home');
    Route::get('/doctor-profile', $mobileEntry)->name('doctor-profile');
    Route::get('/ui-kit', $mobileEntry)->name('ui-kit');
});
