<?php

use Illuminate\Support\Facades\Route;
use Modules\Auth\Http\Controllers\UnifiedAuthController;
use Modules\Auth\Http\Controllers\StaffAuthController;
use Modules\Auth\Http\Controllers\PatientAuthController;
use Illuminate\Http\Request;

// --- UNIFIED AUTHENTICATION (SECTION 2.0) ---
Route::prefix('v1/auth')->group(function () {
    Route::post('/check-phone', [UnifiedAuthController::class, 'checkPhone']);
    Route::post('/resend-otp', [UnifiedAuthController::class, 'resendOtp']);
    Route::post('/staff-login', [UnifiedAuthController::class, 'staffLogin']);
    Route::post('/patient-login', [UnifiedAuthController::class, 'patientLogin']);
    Route::post('/patient-register-step1', [UnifiedAuthController::class, 'patientRegisterStep1']);
    Route::post('/patient-register-step2', [UnifiedAuthController::class, 'patientRegisterStep2']);
    Route::post('/patient-verify-otp', [UnifiedAuthController::class, 'patientVerifyOtp']);
    Route::post('/forgot-password', [UnifiedAuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [UnifiedAuthController::class, 'resetPassword']);

    // Authenticated Endpoints (Sanctum only)
    Route::middleware(['auth:sanctum'])->group(function () {
        Route::post('/workspace/join', [UnifiedAuthController::class, 'joinWorkspaceClinic']);
    });

    // Authenticated Endpoints (Sanctum + Workspace checking)
    Route::middleware(['auth:sanctum', 'ensure.clinic.token'])->group(function () {
        Route::post('/patient-complete-profile', [UnifiedAuthController::class, 'completePatientProfile']);
        Route::post('/device-token', [UnifiedAuthController::class, 'registerDeviceToken']);
        Route::delete('/device-token', [UnifiedAuthController::class, 'removeDeviceToken']);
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
