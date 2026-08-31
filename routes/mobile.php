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

Route::prefix('mobile')->name('mobile.')->group(function () {
    // Default Mobile Gateway
    Route::get('/', function () {
        return redirect()->route('mobile.onboarding');
    });

    // 01_OnboardingWelcomeScreen
    Route::view('/onboarding', 'mobile.onboarding.welcome')->name('onboarding');

    // 02_ChooseDoctorGatewayScreen
    Route::view('/choose-doctor', 'mobile.gateway.choose-doctor')->name('choose-doctor');

    // 03_WorkspaceSelectorScreen
    Route::view('/workspaces', 'mobile.workspace.selector')->name('workspaces');

    // 04_ScanWorkspaceQrScreen
    Route::view('/scan-qr', 'mobile.workspace.scan-qr')->name('scan-qr');

    // 05_AuthWelcomeScreen (Patient Entry & Auth Gateway)
    Route::view('/auth-welcome', 'mobile.auth.welcome')->name('auth-welcome');

    // 06_LoginScreen (Direct Login)
    Route::view('/login', 'mobile.auth.login')->name('login');

    // 07_LoginOtpScreen (OTP Verification)
    Route::view('/login-otp', 'mobile.auth.otp')->name('login-otp');

    // 08_RegisterScreen (New Patient Registration)
    Route::view('/register', 'mobile.auth.register')->name('register');

    // 09_ForgotPasswordScreen (Password Recovery)
    Route::view('/forgot-password', 'mobile.auth.forgot-password')->name('forgot-password');

    // 10_NewPasswordScreen (Set New Password)
    Route::view('/new-password', 'mobile.auth.new-password')->name('new-password');

    // 11_CompleteMedicalProfileScreen (Medical Profile Setup)
    Route::view('/complete-profile', 'mobile.auth.complete-profile')->name('complete-profile');

    // Mobile Home Screen
    Route::view('/home', 'mobile.home')->name('home');

    // Doctor Profile, Bio & Branches Screen
    Route::view('/doctor-profile', 'mobile.doctor-profile')->name('doctor-profile');

    // 02_ClinicServicesScreen (Services & Pricing Guide)
    Route::view('/services', 'mobile.services.index')->name('services');

    // Appointment Booking Flow
    Route::get('/booking', [BookingController::class, 'index'])->name('booking');
    Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');
    Route::get('/booking/slots', [BookingController::class, 'getSlots'])->name('booking.slots');

    // 01_PatientProfileMedicalHistory (Patient Profile & Records)
    Route::get('/profile', [\App\Http\Controllers\Mobile\PatientProfileController::class, 'index'])->name('profile');
    
    // Profile Sub-Screens & Flow Routes
    Route::get('/profile/edit', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'editProfile'])->name('profile.edit');
    Route::get('/profile/medical-history', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'medicalHistory'])->name('profile.medical-history');
    Route::get('/profile/prescriptions', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'prescriptions'])->name('profile.prescriptions');
    Route::get('/profile/lab-reports', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'labReports'])->name('profile.lab-reports');
    Route::get('/profile/diet-instructions', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'dietInstructions'])->name('profile.diet-instructions');
    Route::get('/profile/family-members', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'familyMembers'])->name('profile.family-members');
    Route::get('/profile/refill-request', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'refillRequest'])->name('profile.refill-request');
    Route::get('/profile/payment-methods', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'paymentMethods'])->name('profile.payment-methods');
    Route::get('/profile/insurance', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'insurance'])->name('profile.insurance');
    Route::get('/profile/referral', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'referral'])->name('profile.referral');

    // Phase 0: Design System & Foundation Showcase
    Route::view('/foundation', 'mobile.foundation')->name('foundation');

    // Unified Mobile App Preview
    Route::view('/clinic-app', 'clinic_app.unified_app')->name('clinic-app.preview');
});
