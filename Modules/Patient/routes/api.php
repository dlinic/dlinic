<?php

use Illuminate\Support\Facades\Route;
use Modules\Patient\Http\Controllers\ClinicPatientController;
use Modules\Patient\Http\Controllers\PatientLabReportController;
use Modules\Patient\Http\Controllers\PatientPrescriptionController;

Route::middleware(['auth:sanctum', 'ensure.clinic.token'])->group(function () {
    // Patient Management (Staff)
    Route::middleware('staff.permission:view_patients,manage_patients')->group(function () {
        Route::get('/v1/staff/patients',      [ClinicPatientController::class, 'index']);
        Route::get('/v1/staff/patients/{id}', [ClinicPatientController::class, 'show']);
    });

    Route::middleware('staff.permission:manage_patients')->group(function () {
        Route::match(['put', 'patch'], '/v1/staff/patients/{id}', [ClinicPatientController::class, 'update']);
    });

    // Patient Lab Reports & Medical Tests (التقارير والتحاليل الطبية)
    Route::prefix('v1/patient/lab-reports')->name('patient.lab-reports.')->group(function () {
        Route::get('/',              [PatientLabReportController::class, 'index'])->name('index');
        Route::post('/',             [PatientLabReportController::class, 'upload'])->name('upload');
        Route::post('/upload',       [PatientLabReportController::class, 'upload'])->name('upload.alias');
        Route::get('/{id}',          [PatientLabReportController::class, 'show'])->name('show');
        Route::get('/{id}/download', [PatientLabReportController::class, 'download'])->name('download');
    });

    // Short-hand alias routes for lab-reports
    Route::prefix('v1/lab-reports')->name('lab-reports.')->group(function () {
        Route::get('/',              [PatientLabReportController::class, 'index'])->name('index');
        Route::post('/',             [PatientLabReportController::class, 'upload'])->name('upload');
        Route::post('/upload',       [PatientLabReportController::class, 'upload'])->name('upload.alias');
        Route::get('/{id}',          [PatientLabReportController::class, 'show'])->name('show');
        Route::get('/{id}/download', [PatientLabReportController::class, 'download'])->name('download');
    });

    // Patient Prescriptions (الروشتات الطبية)
    Route::prefix('v1/patient/prescriptions')->name('patient.prescriptions.')->group(function () {
        Route::get('/',              [PatientPrescriptionController::class, 'index'])->name('index');
        Route::post('/',             [PatientPrescriptionController::class, 'upload'])->name('upload');
        Route::post('/upload',       [PatientPrescriptionController::class, 'upload'])->name('upload.alias');
        Route::get('/{id}',          [PatientPrescriptionController::class, 'show'])->name('show');
        Route::get('/{id}/download', [PatientPrescriptionController::class, 'download'])->name('download');
        Route::delete('/{id}',       [PatientPrescriptionController::class, 'destroy'])->name('destroy');
    });

    // Short-hand alias routes for prescriptions
    Route::prefix('v1/prescriptions')->name('prescriptions.')->group(function () {
        Route::get('/',              [PatientPrescriptionController::class, 'index'])->name('index');
        Route::post('/',             [PatientPrescriptionController::class, 'upload'])->name('upload');
        Route::post('/upload',       [PatientPrescriptionController::class, 'upload'])->name('upload.alias');
        Route::get('/{id}',          [PatientPrescriptionController::class, 'show'])->name('show');
        Route::get('/{id}/download', [PatientPrescriptionController::class, 'download'])->name('download');
        Route::delete('/{id}',       [PatientPrescriptionController::class, 'destroy'])->name('destroy');
    });
});

