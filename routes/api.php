<?php

use App\Http\Controllers\Api\StaffAuthController;
use App\Http\Controllers\Api\PatientAuthController;
use App\Http\Controllers\Api\ClinicAppConfigController;
use App\Http\Controllers\Api\UnifiedAuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// --- CLINIC APP CONFIG & FEATURE FLAGS API ---
Route::get('/v1/clinic-app/config', [ClinicAppConfigController::class, 'getConfig'])->name('api.v1.clinic-app.config');

// --- UNIFIED AUTHENTICATION (SECTION 2.0) ---
Route::prefix('v1/auth')->group(function () {
    Route::post('/check-phone', [UnifiedAuthController::class, 'checkPhone']);
    Route::post('/resend-otp', [UnifiedAuthController::class, 'resendOtp']);
    Route::post('/staff-login', [UnifiedAuthController::class, 'staffLogin']);
    Route::post('/patient-verify-otp', [UnifiedAuthController::class, 'patientVerifyOtp']);

    // Authenticated Endpoints
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/patient-complete-profile', [UnifiedAuthController::class, 'completePatientProfile']);
        Route::post('/device-token', [UnifiedAuthController::class, 'registerDeviceToken']);
        Route::post('/logout', [UnifiedAuthController::class, 'logout']);
    });
});

// --- LEGACY / BACKWARD COMPATIBLE ROUTES ---
Route::post('/staff/login', [StaffAuthController::class, 'login']);

Route::middleware('auth:staff')->group(function () {
    Route::post('/staff/logout', [StaffAuthController::class, 'logout']);
    
    Route::get('/staff/me', function (Request $request) {
        return response()->json([
            'staff' => $request->user()
        ]);
    });
});

Route::post('/patient/otp/request', [PatientAuthController::class, 'requestOtp']);
Route::post('/patient/otp/verify', [PatientAuthController::class, 'verifyOtp']);

Route::middleware('auth:patient')->group(function () {
    Route::post('/patient/logout', [PatientAuthController::class, 'logout']);

    Route::get('/patient/me', function (Request $request) {
        return response()->json([
            'patient' => $request->user()
        ]);
    });
});
