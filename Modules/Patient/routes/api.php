<?php

use Illuminate\Support\Facades\Route;

// Public reads, but rate limited (views and likes are counters anyone could inflate);
// asking, liking and "my questions" check the signed-in patient in the controller.
Route::prefix('v1/telehealth/qa')->middleware('throttle:60,1')->group(function () {
    Route::get('/overview', [\Modules\Patient\Http\Controllers\PatientQaController::class, 'overview'])->name('api.v1.telehealth.qa.overview');
    Route::get('/categories', [\Modules\Patient\Http\Controllers\PatientQaController::class, 'categories'])->name('api.v1.telehealth.qa.categories');
    Route::get('/faqs', [\Modules\Patient\Http\Controllers\PatientQaController::class, 'faqs'])->name('api.v1.telehealth.qa.faqs');
    Route::post('/questions', [\Modules\Patient\Http\Controllers\PatientQaController::class, 'submitQuestion'])->middleware('throttle:10,1')->name('api.v1.telehealth.qa.questions.submit');
    Route::post('/faqs/{id}/like', [\Modules\Patient\Http\Controllers\PatientQaController::class, 'toggleLike'])->name('api.v1.telehealth.qa.faqs.like');
    Route::post('/faqs/{id}/view', [\Modules\Patient\Http\Controllers\PatientQaController::class, 'incrementView'])->name('api.v1.telehealth.qa.faqs.view');
    Route::get('/my-questions', [\Modules\Patient\Http\Controllers\PatientQaController::class, 'myQuestions'])->name('api.v1.telehealth.qa.my-questions');
});
use Modules\Patient\Http\Controllers\ClinicPatientController;
use Modules\Patient\Http\Controllers\PatientLabReportController;
use Modules\Patient\Http\Controllers\PatientMedicalHistoryController;
use Modules\Patient\Http\Controllers\PatientPrescriptionController;

Route::middleware([
    'auth:sanctum',
    \App\Http\Middleware\EnsureClinicIsActive::class,
    'ensure.clinic.token',
])->group(function () {
    // Patient Management (Staff)
    Route::middleware('staff.permission:view_patients,manage_patients')->group(function () {
        Route::get('/v1/staff/patients', [ClinicPatientController::class, 'index']);
        Route::get('/v1/staff/patients/{id}', [ClinicPatientController::class, 'show'])->middleware('medical.access:view,emr');
    });

    Route::middleware('staff.permission:manage_patients')->group(function () {
        Route::match(['put', 'patch'], '/v1/staff/patients/{id}', [ClinicPatientController::class, 'update']);
    });

    // Patient Lab Reports & Medical Tests (التقارير والتحاليل الطبية)
    Route::prefix('v1/patient/lab-reports')->name('patient.lab-reports.')->group(function () {
        Route::get('/', [PatientLabReportController::class, 'index'])->name('index');
        Route::post('/', [PatientLabReportController::class, 'upload'])->name('upload');
        Route::post('/upload', [PatientLabReportController::class, 'upload'])->name('upload.alias');
        Route::get('/{id}', [PatientLabReportController::class, 'show'])->middleware('medical.access:view,lab_report')->name('show');
        Route::get('/{id}/download', [PatientLabReportController::class, 'download'])->middleware('medical.access:download,lab_report')->name('download');
    });

    // Short-hand alias routes for lab-reports
    Route::prefix('v1/lab-reports')->name('lab-reports.')->group(function () {
        Route::get('/', [PatientLabReportController::class, 'index'])->name('index');
        Route::post('/', [PatientLabReportController::class, 'upload'])->name('upload');
        Route::post('/upload', [PatientLabReportController::class, 'upload'])->name('upload.alias');
        Route::get('/{id}', [PatientLabReportController::class, 'show'])->middleware('medical.access:view,lab_report')->name('show');
        Route::get('/{id}/download', [PatientLabReportController::class, 'download'])->middleware('medical.access:download,lab_report')->name('download');
    });

    // Patient Prescriptions (الروشتات الطبية)
    Route::prefix('v1/patient/prescriptions')->name('patient.prescriptions.')->group(function () {
        Route::get('/', [PatientPrescriptionController::class, 'index'])->name('index');
        Route::post('/', [PatientPrescriptionController::class, 'upload'])->name('upload');
        Route::post('/upload', [PatientPrescriptionController::class, 'upload'])->name('upload.alias');
        Route::get('/{id}', [PatientPrescriptionController::class, 'show'])->middleware('medical.access:view,prescription')->name('show');
        Route::get('/{id}/download', [PatientPrescriptionController::class, 'download'])->middleware('medical.access:download,prescription')->name('download');
        Route::delete('/{id}', [PatientPrescriptionController::class, 'destroy'])->name('destroy');
    });

    // Short-hand alias routes for prescriptions
    Route::prefix('v1/prescriptions')->name('prescriptions.')->group(function () {
        Route::get('/', [PatientPrescriptionController::class, 'index'])->name('index');
        Route::post('/', [PatientPrescriptionController::class, 'upload'])->name('upload');
        Route::post('/upload', [PatientPrescriptionController::class, 'upload'])->name('upload.alias');
        Route::get('/{id}', [PatientPrescriptionController::class, 'show'])->middleware('medical.access:view,prescription')->name('show');
        Route::get('/{id}/download', [PatientPrescriptionController::class, 'download'])->middleware('medical.access:download,prescription')->name('download');
        Route::delete('/{id}', [PatientPrescriptionController::class, 'destroy'])->name('destroy');
    });

    // Patient Medical History (السجل المرضي والتاريخ الصحي)
    Route::prefix('v1/patient/medical-history')->name('patient.medical-history.')->group(function () {
        Route::get('/', [PatientMedicalHistoryController::class, 'index'])->middleware('medical.access:view,medical_history')->name('index');
        Route::post('/', [PatientMedicalHistoryController::class, 'update'])->name('update');
        Route::put('/', [PatientMedicalHistoryController::class, 'update'])->name('put.update');
        Route::post('/records', [PatientMedicalHistoryController::class, 'storeRecord'])->name('records.store');
        Route::delete('/records', [PatientMedicalHistoryController::class, 'destroyRecord'])->name('records.destroy');
    });

    // Short-hand alias routes for medical-history
    Route::prefix('v1/medical-history')->name('medical-history.')->group(function () {
        Route::get('/', [PatientMedicalHistoryController::class, 'index'])->middleware('medical.access:view,medical_history')->name('index');
        Route::post('/', [PatientMedicalHistoryController::class, 'update'])->name('update');
        Route::put('/', [PatientMedicalHistoryController::class, 'update'])->name('put.update');
        Route::post('/records', [PatientMedicalHistoryController::class, 'storeRecord'])->name('records.store');
        Route::delete('/records', [PatientMedicalHistoryController::class, 'destroyRecord'])->name('records.destroy');
    });
});

/*
|--------------------------------------------------------------------------
| Patient Telehealth Q&A APIs (بنك الأسئلة واستشر الطبيب)
|--------------------------------------------------------------------------
*/
use Modules\Patient\Http\Controllers\PatientQaController;
use Modules\Patient\Http\Controllers\StaffQaController;

Route::middleware(['auth:sanctum', 'ensure.clinic.token'])
    ->prefix('v1/patient/qa')->name('patient.qa.')->group(function () {
        Route::get('/overview', [PatientQaController::class, 'overview'])->name('overview');
        Route::get('/categories', [PatientQaController::class, 'categories'])->name('categories');
        Route::get('/faqs', [PatientQaController::class, 'faqs'])->name('faqs');
        Route::post('/faqs/{id}/view', [PatientQaController::class, 'incrementView'])->name('faqs.view');
        Route::post('/questions', [PatientQaController::class, 'submitQuestion'])->name('questions.submit');
        Route::post('/faqs/{id}/like', [PatientQaController::class, 'toggleLike'])->name('faqs.like');
        Route::get('/my-questions', [PatientQaController::class, 'myQuestions'])->name('my-questions');
    });

/*
|--------------------------------------------------------------------------
| Doctor & Staff Telehealth Q&A Management APIs
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'ensure.clinic.token', 'staff.permission:manage_chat,manage_clinic_settings'])
    ->prefix('v1/staff/qa')->name('staff.qa.')->group(function () {
        Route::get('/pending', [StaffQaController::class, 'pending'])->name('pending');
        Route::get('/faqs', [StaffQaController::class, 'faqs'])->name('faqs');
        Route::post('/{id}/reply', [StaffQaController::class, 'reply'])->name('reply');
        Route::post('/faqs', [StaffQaController::class, 'storeFaq'])->name('faqs.store');
        Route::patch('/{id}/publish', [StaffQaController::class, 'togglePublish'])->name('publish.toggle');
        Route::patch('/{id}/answer', [StaffQaController::class, 'updateAnswer'])->name('answer.update');
    });
