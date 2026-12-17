<?php

use Illuminate\Support\Facades\Route;

Route::post('v1/telemetry/crash', [\Modules\Clinic\Http\Controllers\ClinicAppConfigController::class, 'reportCrash'])->middleware('throttle:30,1')->name('api.v1.telemetry.crash');
Route::get('v1/app/version-check', [\Modules\Clinic\Http\Controllers\AppVersionCheckController::class, 'check'])->name('api.v1.app.version-check');
use Modules\Clinic\Http\Controllers\BranchController;
use Modules\Clinic\Http\Controllers\ClinicAppConfigController;
use Modules\Clinic\Http\Controllers\ClinicAppointmentSettingController;
use Modules\Clinic\Http\Controllers\ClinicPolicyController;
use Modules\Clinic\Http\Controllers\ClinicProfileController;
use Modules\Clinic\Http\Controllers\ClinicVideoSettingController;
use Modules\Clinic\Http\Controllers\DoctorSettingsController;
use Modules\Clinic\Http\Controllers\DoctorStaffManagementController;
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

// Public Clinic Policies & Info Pages (Read-only for Patients / Web / Outside App)
// Public read-only clinic policy & info endpoints (Paymob-facing pages).
// Throttled: these routes resolve tenants and may seed default rows, so
// anonymous flooding must not hammer tenant databases.
Route::prefix('v1/public')->middleware('throttle:60,1')->group(function () {
    Route::get('/terms', [ClinicPolicyController::class, 'getPublicTerms'])->name('api.v1.public.terms');
    Route::get('/refund-policy', [ClinicPolicyController::class, 'getPublicRefundPolicy'])->name('api.v1.public.refund-policy');
    Route::get('/privacy-policy', [ClinicPolicyController::class, 'getPublicPrivacyPolicy'])->name('api.v1.public.privacy-policy');
    Route::get('/contact-us', [ClinicPolicyController::class, 'getPublicContactUs'])->name('api.v1.public.contact-us');
    Route::get('/about-us', [ClinicPolicyController::class, 'getPublicAboutUs'])->name('api.v1.public.about-us');
});

// Alias endpoints (unprefixed) share the same public throttling.
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/v1/terms', [ClinicPolicyController::class, 'getPublicTerms'])->name('api.v1.terms');
    Route::get('/v1/refund-policy', [ClinicPolicyController::class, 'getPublicRefundPolicy'])->name('api.v1.refund-policy');
    Route::get('/v1/privacy-policy', [ClinicPolicyController::class, 'getPublicPrivacyPolicy'])->name('api.v1.privacy-policy');
    Route::get('/v1/contact-us', [ClinicPolicyController::class, 'getPublicContactUs'])->name('api.v1.contact-us');
    Route::get('/v1/about-us', [ClinicPolicyController::class, 'getPublicAboutUs'])->name('api.v1.about-us');
    Route::get('/v1/clinic/terms/public', [ClinicPolicyController::class, 'getPublicTerms'])->name('api.v1.clinic.terms.public');
    Route::get('/v1/clinic/refund-policy/public', [ClinicPolicyController::class, 'getPublicRefundPolicy'])->name('api.v1.clinic.refund-policy.public');
    Route::get('/v1/clinic/privacy-policy/public', [ClinicPolicyController::class, 'getPublicPrivacyPolicy'])->name('api.v1.clinic.privacy-policy.public');
    Route::get('/v1/clinic/contact-us/public', [ClinicPolicyController::class, 'getPublicContactUs'])->name('api.v1.clinic.contact-us.public');
    Route::get('/v1/clinic/about-us/public', [ClinicPolicyController::class, 'getPublicAboutUs'])->name('api.v1.clinic.about-us.public');
});

// Clinic App Config & Feature Flags
Route::get('/v1/clinic-app/config', [ClinicAppConfigController::class, 'getConfig'])->name('api.v1.clinic-app.config');
Route::post('/v1/clinic-app/telemetry', [ClinicAppConfigController::class, 'reportTelemetry'])->middleware('throttle:60,1')->name('api.v1.clinic-app.telemetry');
Route::post('/v1/clinic-app/crash-report', [ClinicAppConfigController::class, 'reportCrash'])->middleware('throttle:30,1')->name('api.v1.clinic-app.crash-report');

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
    // Turning online consultations on needs the feature in the clinic's plan.
    Route::middleware(['staff.permission:manage_branch_schedule,manage_clinic_settings', 'clinic.feature:video-consultations'])->group(function () {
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

    // Clinic Policies & Info Pages (Doctor & Authorized Staff - Single Record View/Update Only)
    Route::middleware('staff.permission:manage_terms_and_policies,manage_clinic_settings')->group(function () {
        Route::get('/v1/clinic/terms', [ClinicPolicyController::class, 'getTerms'])->name('api.v1.clinic.terms.show');
        Route::match(['put', 'post'], '/v1/clinic/terms', [ClinicPolicyController::class, 'updateTerms'])->name('api.v1.clinic.terms.update');

        Route::get('/v1/clinic/refund-policy', [ClinicPolicyController::class, 'getRefundPolicy'])->name('api.v1.clinic.refund-policy.show');
        Route::match(['put', 'post'], '/v1/clinic/refund-policy', [ClinicPolicyController::class, 'updateRefundPolicy'])->name('api.v1.clinic.refund-policy.update');

        Route::get('/v1/clinic/privacy-policy', [ClinicPolicyController::class, 'getPrivacyPolicy'])->name('api.v1.clinic.privacy-policy.show');
        Route::match(['put', 'post'], '/v1/clinic/privacy-policy', [ClinicPolicyController::class, 'updatePrivacyPolicy'])->name('api.v1.clinic.privacy-policy.update');

        Route::get('/v1/clinic/contact-us', [ClinicPolicyController::class, 'getContactUs'])->name('api.v1.clinic.contact-us.show');
        Route::match(['put', 'post'], '/v1/clinic/contact-us', [ClinicPolicyController::class, 'updateContactUs'])->name('api.v1.clinic.contact-us.update');

        Route::get('/v1/clinic/about-us', [ClinicPolicyController::class, 'getAboutUs'])->name('api.v1.clinic.about-us.show');
        Route::match(['put', 'post'], '/v1/clinic/about-us', [ClinicPolicyController::class, 'updateAboutUs'])->name('api.v1.clinic.about-us.update');
    });

    // Patient Read-Only Endpoints (acting clinic / X-Clinic-ID aware)
    Route::get('/v1/patient/terms', [ClinicPolicyController::class, 'getPublicTerms'])->name('api.v1.patient.terms');
    Route::get('/v1/patient/refund-policy', [ClinicPolicyController::class, 'getPublicRefundPolicy'])->name('api.v1.patient.refund-policy');
    Route::get('/v1/patient/privacy-policy', [ClinicPolicyController::class, 'getPublicPrivacyPolicy'])->name('api.v1.patient.privacy-policy');
    Route::get('/v1/patient/contact-us', [ClinicPolicyController::class, 'getPublicContactUs'])->name('api.v1.patient.contact-us');
    Route::get('/v1/patient/about-us', [ClinicPolicyController::class, 'getPublicAboutUs'])->name('api.v1.patient.about-us');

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
