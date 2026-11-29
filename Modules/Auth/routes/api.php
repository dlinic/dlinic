<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\Auth\Http\Controllers\PatientAuthController;
use Modules\Auth\Http\Controllers\StaffAuthController;
use Modules\Auth\Http\Controllers\UnifiedAuthController;
use Modules\Auth\Http\Resources\AuthApiPayloadResource;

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
        Route::post('/workspace/join', [UnifiedAuthController::class, 'joinWorkspaceClinic']);
        Route::post('/logout', [UnifiedAuthController::class, 'logout']);
        Route::post('/account-deletion-request', [\App\Http\Controllers\Admin\AccountDeletionRequestController::class, 'store'])->name('api.v1.auth.account-deletion-request');
    });

    // Authenticated Endpoints (Sanctum + Workspace checking)
    Route::middleware(['auth:sanctum', 'ensure.clinic.token'])->group(function () {
        Route::post('/patient-complete-profile', [UnifiedAuthController::class, 'completePatientProfile']);
        Route::post('/device-token', [UnifiedAuthController::class, 'registerDeviceToken']);
        Route::delete('/device-token', [UnifiedAuthController::class, 'removeDeviceToken']);
    });
});

// --- LEGACY / BACKWARD COMPATIBLE ROUTES ---
Route::post('/staff/login', [StaffAuthController::class, 'login'])
    ->middleware('throttle:auth-login');

Route::middleware('auth:staff')->group(function () {
    Route::post('/staff/logout', [StaffAuthController::class, 'logout']);

    Route::get('/staff/me', function (Request $request) {
        return AuthApiPayloadResource::make([
            'staff' => $request->user(),
        ]);
    });
});

Route::post('/patient/otp/request', [PatientAuthController::class, 'requestOtp'])
    ->middleware('throttle:auth-otp');
Route::post('/patient/otp/verify', [PatientAuthController::class, 'verifyOtp'])
    ->middleware('throttle:auth-otp');

Route::middleware('auth:patient')->group(function () {
    Route::post('/patient/logout', [PatientAuthController::class, 'logout']);

    Route::get('/patient/me', function (Request $request) {
        return AuthApiPayloadResource::make([
            'patient' => $request->user(),
        ]);
    });
});
