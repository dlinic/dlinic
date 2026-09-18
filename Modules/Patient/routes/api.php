<?php

use Illuminate\Support\Facades\Route;
use Modules\Patient\Http\Controllers\ClinicPatientController;

Route::middleware(['auth:sanctum', 'ensure.clinic.token'])->group(function () {
    // Patient Management (Staff)
    Route::middleware('staff.permission:view_patients,manage_patients')->group(function () {
        Route::get('/v1/staff/patients',      [ClinicPatientController::class, 'index']);
        Route::get('/v1/staff/patients/{id}', [ClinicPatientController::class, 'show']);
    });

    Route::middleware('staff.permission:manage_patients')->group(function () {
        Route::match(['put', 'patch'], '/v1/staff/patients/{id}', [ClinicPatientController::class, 'update']);
    });
});
