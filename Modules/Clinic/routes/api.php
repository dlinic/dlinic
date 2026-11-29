<?php

use Illuminate\Support\Facades\Route;

Route::post('v1/telemetry/crash', [\Modules\Clinic\Http\Controllers\ClinicAppConfigController::class, 'reportCrash'])->name('api.v1.telemetry.crash');
Route::get('v1/app/version-check', [\Modules\Clinic\Http\Controllers\AppVersionCheckController::class, 'check'])->name('api.v1.app.version-check');
use Modules\Clinic\Http\Controllers\BranchController;
use Modules\Clinic\Http\Controllers\ClinicAppConfigController;
use Modules\Clinic\Http\Controllers\ClinicAppointmentSettingController;
use Modules\Clinic\Http\Controllers\ClinicVideoSettingController;
use Modules\Clinic\Http\Controllers\ClinicPolicyController;
use Modules\Clinic\Http\Controllers\ClinicProfileController;
use Modules\Clinic\Http\Controllers\DoctorStaffManagementController;
use Modules\Clinic\Http\Controllers\DoctorSettingsController;
use Modules\Clinic\Http\Controllers\PatientDoctorController;
use Modules\Clinic\Http\Controllers\WorkspaceController;

Route::prefix('v1/workspace')->middleware('throttle:20,1')->group(function () {
    Route::post('/resolve', [WorkspaceController::class, 'resolveQr']);
    Route::post('/staff/check-phone', [WorkspaceController::class, 'staffCheckPhone'])->middleware('throttle:auth-check-phone');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/my-clinics', [WorkspaceController::class, 'myClinics']);
        Route::get('/current', [WorkspaceController::class, 'currentClinic']);
        Route::post('/switch', [WorkspaceController::class, 'switchClinic']);
    });
});

// Public Clinic Policies (Terms & Conditions & Privacy Policy for Patients / Web / Outside App)
Route::get('/v1/public/terms', [ClinicPolicyController::class, 'getPublicTerms'])->name('api.v1.public.terms');
Route::get('/v1/terms', [ClinicPolicyController::class, 'getPublicTerms'])->name('api.v1.terms');
Route::get('/v1/clinic/terms/public', [ClinicPolicyController::class, 'getPublicTerms'])->name('api.v1.clinic.terms.public');

Route::get('/v1/public/privacy-policy', [ClinicPolicyController::class, 'getPublicPrivacyPolicy'])->name('api.v1.public.privacy-policy');
Route::get('/v1/privacy-policy', [ClinicPolicyController::class, 'getPublicPrivacyPolicy'])->name('api.v1.privacy-policy');
Route::get('/v1/clinic/privacy-policy/public', [ClinicPolicyController::class, 'getPublicPrivacyPolicy'])->name('api.v1.clinic.privacy-policy.public');

// Clinic App Config & Feature Flags
Route::get('/v1/clinic-app/config', [ClinicAppConfigController::class, 'getConfig'])->name('api.v1.clinic-app.config');
Route::post('/v1/clinic-app/telemetry', [ClinicAppConfigController::class, 'reportTelemetry'])->name('api.v1.clinic-app.telemetry');
Route::post('/v1/clinic-app/crash-report', [ClinicAppConfigController::class, 'reportCrash'])->name('api.v1.clinic-app.crash-report');

// Doctor & Staff Protected Management APIs (Doctor or Staff with permission)
Route::middleware(['auth:sanctum', 'ensure.clinic.token'])->group(function () {
    // 1. Doctor Settings & Profile Summary (Doctor or Staff with manage_clinic_settings)
    Route::middleware('staff.permission:manage_clinic_settings')->group(function () {
        Route::get('/v1/doctor/settings', [DoctorSettingsController::class, 'getSettings'])->name('api.v1.doctor.settings');
        Route::get('/v1/doctor-admin/settings', [DoctorSettingsController::class, 'getSettings'])->name('api.v1.doctor-admin.settings');
    });

    // 2. Clinic Appointment Settings - View (Doctor or Staff with manage_branch_schedule, manage_clinic_settings, manage_appointments)
    Route::middleware('staff.permission:manage_branch_schedule,manage_clinic_settings,manage_appointments')->group(function () {
        Route::get('/v1/clinic/appointment-settings', [ClinicAppointmentSettingController::class, 'show'])->name('api.v1.clinic.appointment-settings.show');
        Route::get('/v1/doctor/appointment-settings', [ClinicAppointmentSettingController::class, 'show'])->name('api.v1.doctor.appointment-settings.show');
    });

    // 3. Clinic Appointment Settings - Update (Doctor or Staff with manage_branch_schedule, manage_clinic_settings)
    Route::middleware('staff.permission:manage_branch_schedule,manage_clinic_settings')->group(function () {
        Route::match(['put', 'post'], '/v1/clinic/appointment-settings', [ClinicAppointmentSettingController::class, 'update'])->name('api.v1.clinic.appointment-settings.update');
        Route::match(['put', 'post'], '/v1/doctor/appointment-settings', [ClinicAppointmentSettingController::class, 'update'])->name('api.v1.doctor.appointment-settings.update');
    });

    // 4. Clinic Video Settings - View (Doctor or Staff with manage_branch_schedule, manage_clinic_settings, manage_appointments)
    Route::middleware('staff.permission:manage_branch_schedule,manage_clinic_settings,manage_appointments')->group(function () {
        Route::get('/v1/clinic/video-settings', [ClinicVideoSettingController::class, 'show'])->name('api.v1.clinic.video-settings.show');
        Route::get('/v1/doctor/video-settings', [ClinicVideoSettingController::class, 'show'])->name('api.v1.doctor.video-settings.show');
    });

    // 5. Clinic Video Settings - Update (Doctor or Staff with manage_branch_schedule, manage_clinic_settings)
    Route::middleware('staff.permission:manage_branch_schedule,manage_clinic_settings')->group(function () {
        Route::match(['put', 'post'], '/v1/clinic/video-settings', [ClinicVideoSettingController::class, 'update'])->name('api.v1.clinic.video-settings.update');
        Route::match(['put', 'post'], '/v1/doctor/video-settings', [ClinicVideoSettingController::class, 'update'])->name('api.v1.doctor.video-settings.update');
    });
});

// Clinic Profile
Route::middleware(['auth:sanctum', 'ensure.clinic.token'])->group(function () {
    // Read: any authenticated user can view clinic profile
    Route::get('/v1/clinic/profile', [ClinicProfileController::class, 'show'])->name('api.v1.clinic.profile.show');
    // Write: requires manage_clinic_settings permission
    Route::post('/v1/clinic/profile', [ClinicProfileController::class, 'update'])
        ->middleware('staff.permission:manage_clinic_settings')
        ->name('api.v1.clinic.profile.update');

    // Terms & Conditions (Doctor & Authorized Staff)
    Route::get('/v1/clinic/terms', [ClinicPolicyController::class, 'getTerms'])->name('api.v1.clinic.terms.show');
    Route::match(['put', 'post'], '/v1/clinic/terms', [ClinicPolicyController::class, 'updateTerms'])
        ->middleware('staff.permission:manage_terms_and_policies,manage_clinic_settings')
        ->name('api.v1.clinic.terms.update');

    // Privacy Policy (Doctor & Authorized Staff)
    Route::get('/v1/clinic/privacy-policy', [ClinicPolicyController::class, 'getPrivacyPolicy'])->name('api.v1.clinic.privacy-policy.show');
    Route::match(['put', 'post'], '/v1/clinic/privacy-policy', [ClinicPolicyController::class, 'updatePrivacyPolicy'])
        ->middleware('staff.permission:manage_terms_and_policies,manage_clinic_settings')
        ->name('api.v1.clinic.privacy-policy.update');

    // Patient Doctor Profile (acting clinic aware)
    Route::get('/v1/patient/doctor', [PatientDoctorController::class, 'show'])->name('api.v1.patient.doctor');
    Route::get('/v1/patient/doctor/branches', [PatientDoctorController::class, 'branches'])->name('api.v1.patient.doctor.branches');
    Route::get('/v1/patient/branches', [BranchController::class, 'patientIndex'])->name('api.v1.patient.branches');

    // Patient Doctor Certificates & Awards (acting clinic / X-Clinic-ID aware)
    Route::get('/v1/patient/doctor/certificates', [PatientDoctorController::class, 'certificates'])->name('api.v1.patient.doctor.certificates');
    Route::get('/v1/patient/doctor-certificates', [PatientDoctorController::class, 'certificates'])->name('api.v1.patient.doctor-certificates');
    Route::get('/v1/patient/doctor/awards', [PatientDoctorController::class, 'awards'])->name('api.v1.patient.doctor.awards');
    Route::get('/v1/patient/doctor-awards', [PatientDoctorController::class, 'awards'])->name('api.v1.patient.doctor-awards');
});

// Doctor Staff & Role Management
Route::prefix('v1/doctor')->middleware([
    'auth:sanctum',
    'ensure.clinic.token',
    'staff.permission:manage_staff,manage_clinic_settings',
])->group(function () {
    Route::get('/permissions', [DoctorStaffManagementController::class, 'listPermissions']);

    Route::get('/roles', [DoctorStaffManagementController::class, 'listRoles']);
    Route::get('/roles/{id}', [DoctorStaffManagementController::class, 'showRole']);
    Route::post('/roles', [DoctorStaffManagementController::class, 'storeRole']);
    Route::match(['put', 'patch', 'post'], '/roles/{id}', [DoctorStaffManagementController::class, 'updateRole']);
    Route::delete('/roles/{id}', [DoctorStaffManagementController::class, 'destroyRole']);

    Route::get('/staff', [DoctorStaffManagementController::class, 'listStaff']);
    Route::get('/staff/{id}', [DoctorStaffManagementController::class, 'showStaff']);
    Route::post('/staff', [DoctorStaffManagementController::class, 'storeStaff']);
    Route::match(['put', 'patch'], '/staff/{id}', [DoctorStaffManagementController::class, 'updateStaff']);
    Route::patch('/staff/{id}/toggle-status', [DoctorStaffManagementController::class, 'toggleStaffStatus']);
    Route::delete('/staff/{id}', [DoctorStaffManagementController::class, 'destroyStaff']);
    Route::match(['put', 'post'], '/staff/{id}/permissions', [DoctorStaffManagementController::class, 'updateStaffPermissions']);

    Route::get('/branches', [DoctorStaffManagementController::class, 'listBranches']);
});

// Clinic Branches & Weekly Schedules
Route::middleware(['auth:sanctum', 'ensure.clinic.token'])->group(function () {
    Route::get('/v1/branches', [BranchController::class, 'index'])->name('api.v1.branches.index');
    Route::post('/v1/branches', [BranchController::class, 'store'])
        ->middleware('staff.permission:manage_branch_schedule,manage_clinic_settings')
        ->name('api.v1.branches.store');
    Route::post('/v1/doctor/branches', [BranchController::class, 'store'])
        ->middleware('staff.permission:manage_branch_schedule,manage_clinic_settings')
        ->name('api.v1.doctor.branches.store');

    // Branches & Weekly Schedules for Tabs Screen (schedules table)
    Route::get('/v1/branches/schedules', [BranchController::class, 'schedules'])
        ->middleware('staff.permission:manage_branch_schedule,manage_clinic_settings')
        ->name('api.v1.branches.schedules');
    Route::get('/v1/doctor/branches-schedules', [BranchController::class, 'schedules'])
        ->middleware('staff.permission:manage_branch_schedule,manage_clinic_settings')
        ->name('api.v1.doctor.branches.schedules');

    // Update Weekly Schedule for a Branch
    Route::match(['put', 'post'], '/v1/branches/{branch}/schedules', [BranchController::class, 'updateSchedule'])
        ->middleware('staff.permission:manage_branch_schedule,manage_clinic_settings')
        ->name('api.v1.branches.schedules.update');
    Route::match(['put', 'post'], '/v1/doctor/branches/{branch}/schedules', [BranchController::class, 'updateSchedule'])
        ->middleware('staff.permission:manage_branch_schedule,manage_clinic_settings')
        ->name('api.v1.doctor.branches.schedules.update');
});
