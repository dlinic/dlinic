<?php

use Illuminate\Support\Facades\Route;
use Modules\Clinic\Http\Controllers\WorkspaceController;
use Modules\Clinic\Http\Controllers\ClinicAppConfigController;
use Modules\Clinic\Http\Controllers\ClinicProfileController;
use Modules\Clinic\Http\Controllers\DoctorStaffManagementController;
use Modules\Clinic\Http\Controllers\BranchController;

Route::prefix('v1/workspace')->middleware('throttle:20,1')->group(function () {
    Route::post('/resolve', [WorkspaceController::class, 'resolveQr']);
    Route::post('/staff/check-phone', [WorkspaceController::class, 'staffCheckPhone']);
});

// Clinic App Config & Feature Flags
Route::get('/v1/clinic-app/config', [ClinicAppConfigController::class, 'getConfig'])->name('api.v1.clinic-app.config');

// Clinic Profile
Route::middleware(['auth:sanctum', 'ensure.clinic.token'])->group(function () {
    Route::get('/v1/clinic/profile', [ClinicProfileController::class, 'show'])->name('api.v1.clinic.profile.show');
    Route::post('/v1/clinic/profile', [ClinicProfileController::class, 'update'])->name('api.v1.clinic.profile.update');
});

// Doctor Staff & Role Management
Route::prefix('v1/doctor')->middleware([
    'auth:sanctum',
    'ensure.clinic.token',
    'ensure.doctor'
])->group(function () {
    Route::get('/permissions', [DoctorStaffManagementController::class, 'listPermissions']);

    Route::get('/roles', [DoctorStaffManagementController::class, 'listRoles']);
    Route::get('/roles/{id}', [DoctorStaffManagementController::class, 'showRole']);
    Route::post('/roles', [DoctorStaffManagementController::class, 'storeRole']);
    Route::put('/roles/{id}', [DoctorStaffManagementController::class, 'updateRole']);

    Route::get('/staff', [DoctorStaffManagementController::class, 'listStaff']);
    Route::get('/staff/{id}', [DoctorStaffManagementController::class, 'showStaff']);
    Route::post('/staff', [DoctorStaffManagementController::class, 'storeStaff']);
    Route::match(['put', 'patch'], '/staff/{id}', [DoctorStaffManagementController::class, 'updateStaff']);
    Route::patch('/staff/{id}/toggle-status', [DoctorStaffManagementController::class, 'toggleStaffStatus']);

    Route::get('/branches', [DoctorStaffManagementController::class, 'listBranches']);
});

// Clinic Branches
Route::middleware(['auth:sanctum', 'ensure.clinic.token'])->group(function () {
    Route::get('/v1/branches', [BranchController::class, 'index']);
});
