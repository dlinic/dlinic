<?php

use Illuminate\Support\Facades\Route;
use Modules\Auth\Http\Controllers\PatientAuthController;
use Modules\Auth\Http\Controllers\PatientMeController;
use Modules\Auth\Http\Controllers\StaffAuthController;
use Modules\Auth\Http\Controllers\StaffMeController;
use Modules\Auth\Http\Controllers\UnifiedAuthController;

// --- UNIFIED AUTHENTICATION (SECTION 2.0) ---
Route::prefix('v1/auth')->group(function () {
    Route::post('/check-phone', [UnifiedAuthController::class, 'checkPhone'])
        ->middleware('throttle:auth-check-phone');
    Route::post('/resend-otp', [UnifiedAuthController::class, 'resendOtp'])
        ->middleware('throttle:auth-otp');
    Route::post('/staff-login', [UnifiedAuthController::class, 'staffLogin'])
        ->middleware('throttle:auth-login');
    Route::post('/patient-login', [UnifiedAuthController::class, 'patientLogin'])
        ->middleware('throttle:auth-login');
    Route::post('/patient-register-step1', [UnifiedAuthController::class, 'patientRegisterStep1'])
        ->middleware('throttle:auth-register');
    Route::post('/patient-register-step2', [UnifiedAuthController::class, 'patientRegisterStep2'])
        ->middleware('throttle:auth-otp');
    Route::post('/patient-verify-otp', [UnifiedAuthController::class, 'patientVerifyOtp'])
        ->middleware('throttle:auth-otp');
    Route::post('/forgot-password', [UnifiedAuthController::class, 'forgotPassword'])
        ->middleware('throttle:auth-otp');
    Route::post('/verify-reset-otp', [UnifiedAuthController::class, 'verifyResetOtp'])
        ->middleware('throttle:auth-otp');
    Route::post('/reset-password', [UnifiedAuthController::class, 'resetPassword'])
        ->middleware('throttle:auth-otp');

    // Authenticated Endpoints (Sanctum only)
    Route::middleware(['auth:sanctum'])->group(function () {
        Route::post('/change-password', [UnifiedAuthController::class, 'changePassword'])
            ->middleware('throttle:auth-login');
        Route::match(['post', 'patch', 'put'], '/user-preferences', [UnifiedAuthController::class, 'updatePreferences']);
        // Rate limited: clinic codes are short and must not be guessable by trying many.
        Route::post('/workspace/join', [UnifiedAuthController::class, 'joinWorkspaceClinic'])->middleware('throttle:10,1');
        Route::post('/logout', [UnifiedAuthController::class, 'logout']);
        Route::post('/account-deletion-request', [\App\Http\Controllers\Admin\AccountDeletionRequestController::class, 'store'])->name('api.v1.auth.account-deletion-request');
    });

    // Authenticated Endpoints (Sanctum + Workspace checking)
    Route::middleware(['auth:sanctum', 'ensure.clinic.token'])->group(function () {
        Route::post('/patient-complete-profile', [UnifiedAuthController::class, 'completePatientProfile']);
        Route::post('/device-token', [UnifiedAuthController::class, 'registerDeviceToken'])->middleware('throttle:20,1');
        Route::delete('/device-token', [UnifiedAuthController::class, 'removeDeviceToken'])->middleware('throttle:20,1');
    });
});

// --- LEGACY / BACKWARD COMPATIBLE ROUTES ---
// Old clients only: answers carry Deprecation / Sunset headers that name the new route.
Route::post('/staff/login', [StaffAuthController::class, 'login'])
    ->middleware(['throttle:auth-login', 'deprecated:/api/v1/auth/staff-login']);

Route::middleware('auth:staff')->group(function () {
    Route::post('/staff/logout', [StaffAuthController::class, 'logout'])->middleware('deprecated:/api/v1/auth/logout');

    Route::get('/staff/me', StaffMeController::class)->middleware('deprecated');
});

Route::middleware('auth:patient')->group(function () {
    Route::post('/patient/logout', [PatientAuthController::class, 'logout'])->middleware('deprecated:/api/v1/auth/logout');

    Route::get('/patient/me', PatientMeController::class)->middleware('deprecated');
});
