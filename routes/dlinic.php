<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 💎 Dlinic Mobile v2 Routes (Doctor + Clinic)
|--------------------------------------------------------------------------
| Isolated preview & application routes using the new Dlinic Design System.
| Keeps the legacy /mobile/* routes intact while rendering the new system.
|
*/

Route::prefix('dlinic')->name('dlinic.')->middleware([\App\Http\Middleware\EnsureClinicIsActive::class])->group(function () {
    // Default Gateway redirects to Dlinic Home
    Route::get('/', function () {
        return redirect()->route('dlinic.home');
    });

    // 01. Dlinic Home Screen (Matched to official v1.0 specifications)
    Route::view('/home', 'dlinic.home')->name('home');

    // 02. Dlinic Doctor Profile Screen (Matched to Screen 3 in official mockup)
    Route::view('/doctor-profile', 'dlinic.doctor-profile')->name('doctor-profile');

    // 03. Dlinic UI Kit Showcase (Design Tokens, Components & Clinical Blocks)
    Route::view('/ui-kit', 'dlinic.ui-kit')->name('ui-kit');
});
