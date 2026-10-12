<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (Root Platform)
|--------------------------------------------------------------------------
|
| Business domain APIs are modularized and registered automatically via:
| - Modules/Clinic/routes/api.php
| - Modules/Auth/routes/api.php
| - Modules/Appointment/routes/api.php
| - Modules/Payment/routes/api.php
| - Modules/Chat/routes/api.php
| - Modules/VideoCall/routes/api.php
| - Modules/ClinicVideo/routes/api.php
| - Modules/Patient/routes/api.php
| - Modules/Notification/routes/api.php
|
*/

Route::get('/health', function () {
    return response()->json(['status' => 'healthy', 'timestamp' => now()->toIso8601String()]);
});

/*
|--------------------------------------------------------------------------
| Telehealth Q&A APIs (Patient & Consultation Portal)
|--------------------------------------------------------------------------
*/
Route::prefix('v1/telehealth/qa')->group(function () {
    Route::get('/overview', [\Modules\Patient\Http\Controllers\PatientQaController::class, 'overview'])->name('api.v1.telehealth.qa.overview');
    Route::get('/categories', [\Modules\Patient\Http\Controllers\PatientQaController::class, 'categories'])->name('api.v1.telehealth.qa.categories');
    Route::get('/faqs', [\Modules\Patient\Http\Controllers\PatientQaController::class, 'faqs'])->name('api.v1.telehealth.qa.faqs');
    Route::post('/questions', [\Modules\Patient\Http\Controllers\PatientQaController::class, 'submitQuestion'])->name('api.v1.telehealth.qa.questions.submit');
    Route::post('/faqs/{id}/like', [\Modules\Patient\Http\Controllers\PatientQaController::class, 'toggleLike'])->name('api.v1.telehealth.qa.faqs.like');
    Route::post('/faqs/{id}/view', [\Modules\Patient\Http\Controllers\PatientQaController::class, 'incrementView'])->name('api.v1.telehealth.qa.faqs.view');
    Route::get('/my-questions', [\Modules\Patient\Http\Controllers\PatientQaController::class, 'myQuestions'])->name('api.v1.telehealth.qa.my-questions');
});
