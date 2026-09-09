<?php

use App\Http\Controllers\Api\StaffAuthController;
use App\Http\Controllers\Api\PatientAuthController;
use App\Http\Controllers\Api\ClinicAppConfigController;
use App\Http\Controllers\Api\UnifiedAuthController;
use App\Http\Controllers\Api\DoctorStaffManagementController;
use App\Http\Controllers\Api\WorkspaceController;
use App\Http\Controllers\Api\ScheduleController;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\WaitlistController;
use App\Http\Controllers\Api\BranchController;
use App\Http\Controllers\Api\ClinicPatientController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\ClinicVideoController;
use App\Http\Controllers\Api\ClinicProfileController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\PaymentReportController;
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
Route::prefix('v1/workspace')->middleware('throttle:20,1')->group(function () {
    Route::post('/resolve', [WorkspaceController::class, 'resolveQr']);
    Route::post('/staff/check-phone', [WorkspaceController::class, 'staffCheckPhone']);
});


// --- CLINIC APP CONFIG & FEATURE FLAGS API ---
Route::get('/v1/clinic-app/config', [ClinicAppConfigController::class, 'getConfig'])->name('api.v1.clinic-app.config');

// --- CLINIC PROFILE (الملف الشخصي للعيادة) ---
Route::middleware(['auth:sanctum', 'ensure.clinic.token'])->group(function () {
    Route::get('/v1/clinic/profile', [ClinicProfileController::class, 'show'])->name('api.v1.clinic.profile.show');
    Route::post('/v1/clinic/profile', [ClinicProfileController::class, 'update'])->name('api.v1.clinic.profile.update');
});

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

// --- DOCTOR STAFF & ROLE MANAGEMENT (SECTION 2.1) ---
Route::prefix('v1/doctor')->middleware([
    'auth:sanctum',
    'ensure.clinic.token',
    'ensure.doctor'
])->group(function () {
    // Permissions Catalog
    Route::get('/permissions', [DoctorStaffManagementController::class, 'listPermissions']);

    // Roles Management
    Route::get('/roles', [DoctorStaffManagementController::class, 'listRoles']);
    Route::get('/roles/{id}', [DoctorStaffManagementController::class, 'showRole']);
    Route::post('/roles', [DoctorStaffManagementController::class, 'storeRole']);
    Route::put('/roles/{id}', [DoctorStaffManagementController::class, 'updateRole']);

    // Staff Management
    Route::get('/staff', [DoctorStaffManagementController::class, 'listStaff']);
    Route::get('/staff/{id}', [DoctorStaffManagementController::class, 'showStaff']);
    Route::post('/staff', [DoctorStaffManagementController::class, 'storeStaff']);
    Route::match(['put', 'patch'], '/staff/{id}', [DoctorStaffManagementController::class, 'updateStaff']);
    Route::patch('/staff/{id}/toggle-status', [DoctorStaffManagementController::class, 'toggleStaffStatus']);

    // Branches (Doctor view)
    Route::get('/branches', [DoctorStaffManagementController::class, 'listBranches']);
});

// --- SCHEDULES, APPOINTMENTS & BRANCHES (SECTIONS 2.2, 2.3 & 2.5) ---
Route::middleware(['auth:sanctum', 'ensure.clinic.token'])->group(function () {
    // Clinic Branches
    Route::get('/v1/branches', [BranchController::class, 'index']);

    // Schedules & Exceptions — staff only (manage_branch_schedule)
    Route::middleware('staff.permission:manage_branch_schedule')->group(function () {
        Route::post('/v1/schedules', [ScheduleController::class, 'storeSchedule']);
        Route::post('/v1/schedules/exceptions', [ScheduleController::class, 'storeException']);
    });

    Route::get('/v1/schedules',            [ScheduleController::class, 'getSchedule']);
    Route::get('/v1/schedules/exceptions', [ScheduleController::class, 'listExceptions']);
    Route::get('/v1/schedules/slots',      [ScheduleController::class, 'generateSlots']);

    // -----------------------------------------------------------------------
    // SECTION 2.5 — Appointment Lifecycle
    // -----------------------------------------------------------------------

    // Staff: book on behalf of a patient (manage_appointments)
    Route::middleware('staff.permission:manage_appointments')->group(function () {
        Route::post('/v1/staff/appointments', [AppointmentController::class, 'store']);
        Route::get('/v1/staff/appointments',  [AppointmentController::class, 'index']);
    });

    // Staff: confirm / reject (confirm_appointments)
    Route::middleware('staff.permission:confirm_appointments')->group(function () {
        Route::post('/v1/appointments/{id}/confirm', [AppointmentController::class, 'confirm']);
        Route::post('/v1/appointments/{id}/reject',  [AppointmentController::class, 'reject']);
        Route::post('/v1/appointments/cancel-day',   [AppointmentController::class, 'cancelDay']);
    });

    // Staff: complete visit / no-show (manage_appointments)
    Route::middleware('staff.permission:manage_appointments')->group(function () {
        Route::post('/v1/appointments/{id}/complete', [AppointmentController::class, 'complete']);
        Route::post('/v1/appointments/{id}/no-show',  [AppointmentController::class, 'noShow']);
    });

    // Patient & Staff shared: book, list, cancel, reschedule
    Route::post('/v1/appointments',                    [AppointmentController::class, 'store']);
    Route::get('/v1/appointments',                     [AppointmentController::class, 'index']);
    Route::get('/v1/patient/appointments',             [AppointmentController::class, 'patientAppointments']);
    Route::post('/v1/appointments/{id}/cancel',        [AppointmentController::class, 'cancel']);
    Route::post('/v1/appointments/{id}/reschedule',    [AppointmentController::class, 'reschedule']);

    // -----------------------------------------------------------------------
    // SECTION 2.5 — Waitlist
    // -----------------------------------------------------------------------
    Route::get('/v1/waitlist',                  [WaitlistController::class, 'index']);
    Route::post('/v1/waitlist',                 [WaitlistController::class, 'store']);
    Route::post('/v1/waitlist/{id}/promote',    [WaitlistController::class, 'promote']);

    // -----------------------------------------------------------------------
    // SECTION 2.4 — Patient Management (Staff)
    // -----------------------------------------------------------------------
    Route::middleware('staff.permission:view_patients,manage_patients')->group(function () {
        Route::get('/v1/staff/patients',      [ClinicPatientController::class, 'index']);
        Route::get('/v1/staff/patients/{id}', [ClinicPatientController::class, 'show']);
    });

    Route::middleware('staff.permission:manage_patients')->group(function () {
        Route::match(['put', 'patch'], '/v1/staff/patients/{id}', [ClinicPatientController::class, 'update']);
    });
});

// -----------------------------------------------------------------------
// SECTION 2.6 — Chat (Real-Time Messaging)
// -----------------------------------------------------------------------
Route::middleware(['auth:sanctum', 'ensure.clinic.token'])->group(function () {

    // Patient: start or retrieve their conversation with the clinic
    // Staff: start or retrieve a conversation with a specific patient (requires patient_id)
    Route::post('/v1/chat/conversations', [ChatController::class, 'start']);

    // Patient: see their own conversations
    // Staff (manage_chat): see all clinic conversations
    Route::get('/v1/chat/conversations', [ChatController::class, 'conversations']);

    // Both: open a conversation and read its messages (also marks incoming as read)
    Route::get('/v1/chat/conversations/{id}/messages', [ChatController::class, 'messages']);

    // Both: send a message in a conversation
    Route::post('/v1/chat/conversations/{id}/messages', [ChatController::class, 'send']);

    // Both: explicitly mark all messages as read (e.g. when app comes to foreground)
    Route::post('/v1/chat/conversations/{id}/read', [ChatController::class, 'markRead']);
});

// -----------------------------------------------------------------------
// SECTION 2.9 — Clinic Short Videos (فيديوهات العيادة التعريفية القصيرة)
// -----------------------------------------------------------------------
Route::middleware(['auth:sanctum', 'ensure.clinic.token'])->group(function () {
    // Read & Preview: Accessible by both Staff and Patients within the clinic
    Route::get('/v1/clinic-videos', [ClinicVideoController::class, 'index']);
    Route::get('/v1/clinic-videos/{id}', [ClinicVideoController::class, 'show']);

    // Upload & Delete: Doctor or Staff with 'manage_media' permission
    Route::middleware('staff.permission:manage_media')->group(function () {
        Route::post('/v1/clinic-videos', [ClinicVideoController::class, 'store']);
        Route::delete('/v1/clinic-videos/{id}', [ClinicVideoController::class, 'destroy']);
    });
});

// -----------------------------------------------------------------------
// SERVICES MANAGEMENT (إدارة الخدمات الطبية والأسعار)
// -----------------------------------------------------------------------
Route::middleware(['auth:sanctum', 'ensure.clinic.token', 'staff.permission:manage_services'])->group(function () {
    Route::get('/v1/services', [ServiceController::class, 'index']);
    Route::post('/v1/services', [ServiceController::class, 'store']);
    Route::get('/v1/services/{id}', [ServiceController::class, 'show']);
    Route::match(['put', 'patch'], '/v1/services/{id}', [ServiceController::class, 'update']);
    Route::delete('/v1/services/{id}', [ServiceController::class, 'destroy']);
    Route::patch('/v1/services/{id}/toggle-status', [ServiceController::class, 'toggleStatus']);
});

// -----------------------------------------------------------------------
// SECTION 2.8 — Revenue & Payments (المدفوعات وتقرير الدخل)
// -----------------------------------------------------------------------
Route::middleware(['auth:sanctum', 'ensure.clinic.token', 'staff.permission:view_payments'])->group(function () {
    Route::get('/v1/payments', [PaymentReportController::class, 'index']);
    Route::get('/v1/payments/{id}', [PaymentReportController::class, 'show']);
    Route::get('/v1/revenue/report', [PaymentReportController::class, 'revenueReport']);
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
