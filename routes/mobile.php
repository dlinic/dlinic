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

use App\Http\Controllers\Mobile\BookingController;

Route::name('mobile.')->group(function () {
    // Mobile Home Screen
    Route::view('/home', 'mobile.home')->name('home');

    // Doctor Profile, Bio & Branches Screen
    Route::view('/doctor-profile', 'mobile.doctor-profile')->name('doctor-profile');

    // Appointment Booking Flow
    Route::get('/booking', [BookingController::class, 'index'])->name('booking');
    Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');
    Route::get('/booking/slots', [BookingController::class, 'getSlots'])->name('booking.slots');

    // Unified Mobile App Preview
    Route::view('/clinic-app', 'clinic_app.unified_app')->name('clinic-app.preview');
});
