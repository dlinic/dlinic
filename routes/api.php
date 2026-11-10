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

Route::middleware(['web', \App\Http\Middleware\EnsureDoctorAdminAccess::class])
    ->prefix('v1/doctor-admin/coupons')
    ->name('api.v1.doctor-admin.coupons.')
    ->controller(\App\Http\Controllers\Api\DoctorAdminCouponController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{id}', 'update')->whereNumber('id')->name('update');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
        Route::patch('/{id}/toggle-status', 'toggleStatus')->whereNumber('id')->name('toggle-status');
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

/*
|--------------------------------------------------------------------------
| Crash Telemetry API Ingestion (Mobile & Web Exception Reports)
|--------------------------------------------------------------------------
*/
Route::post('v1/telemetry/crash', [\Modules\Clinic\Http\Controllers\ClinicAppConfigController::class, 'reportCrash'])->name('api.v1.telemetry.crash');

/*
|--------------------------------------------------------------------------
| Mobile In-App Hero Banners API
|--------------------------------------------------------------------------
*/
Route::get('v1/mobile/banners', function (\Illuminate\Http\Request $request) {
    $clinicId = $request->query('clinic_id');
    $banners = \App\Models\InAppBanner::active()
        ->forClinic($clinicId ? (int) $clinicId : null)
        ->ordered()
        ->get();

    return response()->json([
        'success' => true,
        'data'    => $banners,
    ]);
})->name('api.v1.mobile.banners');

/*
|--------------------------------------------------------------------------
| Mobile App Versioning & Force Update Endpoint
|--------------------------------------------------------------------------
*/
Route::get('v1/app/version-check', [\App\Http\Controllers\Api\AppVersionCheckController::class, 'check'])->name('api.v1.app.version-check');

