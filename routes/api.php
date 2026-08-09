<?php

use App\Http\Controllers\Api\StaffAuthController;
use App\Http\Controllers\Api\PatientAuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// --- STAFF AUTHENTICATION ---
Route::post('/staff/login', [StaffAuthController::class, 'login']);

Route::middleware('auth:staff')->group(function () {
    Route::post('/staff/logout', [StaffAuthController::class, 'logout']);
    
    // Testing Endpoint
    Route::get('/staff/me', function (Request $request) {
        return response()->json([
            'staff' => $request->user()
        ]);
    });
});

// --- PATIENT AUTHENTICATION ---
Route::post('/patient/otp/request', [PatientAuthController::class, 'requestOtp']);
Route::post('/patient/otp/verify', [PatientAuthController::class, 'verifyOtp']);

Route::middleware('auth:patient')->group(function () {
    Route::post('/patient/logout', [PatientAuthController::class, 'logout']);

    // Testing Endpoint
    Route::get('/patient/me', function (Request $request) {
        return response()->json([
            'patient' => $request->user()
        ]);
    });
});
