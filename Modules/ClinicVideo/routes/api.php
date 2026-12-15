<?php

use Illuminate\Support\Facades\Route;
use Modules\ClinicVideo\Http\Controllers\ClinicVideoController;
use Modules\ClinicVideo\Http\Controllers\DoctorStoryController;
use Modules\ClinicVideo\Http\Controllers\PatientClinicVideoController;
use Modules\ClinicVideo\Http\Controllers\PatientStoryController;
use Modules\ClinicVideo\Http\Controllers\VideoCategoryController;

Route::middleware(['auth:sanctum', 'ensure.clinic.token', 'clinic.feature:clinic-stories-video'])->group(function () {
    // -------------------------------------------------------------
    // Patient Clinic Videos APIs (الفيديوهات التعريفية المقسمة بتصنيفات)
    // -------------------------------------------------------------
    Route::prefix('v1/patient/clinic-videos')->group(function () {
        Route::get('/',           [PatientClinicVideoController::class, 'index']);
        Route::get('/categories', [PatientClinicVideoController::class, 'categories']);
        Route::get('/saved',      [PatientClinicVideoController::class, 'saved']);
        Route::get('/{id}',       [PatientClinicVideoController::class, 'show']);
        Route::post('/{id}/like', [PatientClinicVideoController::class, 'toggleLike']);
        Route::post('/{id}/save', [PatientClinicVideoController::class, 'toggleSave']);
        Route::post('/{id}/view', [PatientClinicVideoController::class, 'recordView']);
    });

    // -------------------------------------------------------------
    // Patient Stories APIs (ستوريز العيادة اليومية - 24 ساعة - كلاسيكي كشريط الواتساب)
    // -------------------------------------------------------------
    Route::prefix('v1/patient/stories')->group(function () {
        Route::get('/',           [PatientStoryController::class, 'index']);
        Route::get('/{id}',       [PatientStoryController::class, 'show']);
        Route::post('/{id}/like', [PatientStoryController::class, 'toggleLike']);
        Route::post('/{id}/view', [PatientStoryController::class, 'recordView']);
    });

    // -------------------------------------------------------------
    // General / Shared Video & Story APIs (Direct Aliases)
    // -------------------------------------------------------------
    Route::get('/v1/clinic-videos',            [ClinicVideoController::class, 'index']);
    Route::get('/v1/clinic-videos/categories', [PatientClinicVideoController::class, 'categories']);
    Route::get('/v1/clinic-videos/{id}',       [ClinicVideoController::class, 'show']);
    Route::post('/v1/clinic-videos/{id}/like', [PatientClinicVideoController::class, 'toggleLike']);
    Route::post('/v1/clinic-videos/{id}/save', [PatientClinicVideoController::class, 'toggleSave']);
    Route::post('/v1/clinic-videos/{id}/view', [PatientClinicVideoController::class, 'recordView']);

    Route::get('/v1/stories',                  [PatientStoryController::class, 'index']);
    Route::get('/v1/stories/{id}',             [PatientStoryController::class, 'show']);
    Route::post('/v1/stories/{id}/like',       [PatientStoryController::class, 'toggleLike']);
    Route::post('/v1/stories/{id}/view',       [PatientStoryController::class, 'recordView']);

    // -------------------------------------------------------------
    // Video Categories Management (إدارة تصنيفات الفيديوهات للعيادة)
    // -------------------------------------------------------------
    Route::prefix('v1/clinic-video-categories')->group(function () {
        // Read: accessible to all authenticated users
        Route::get('/',     [VideoCategoryController::class, 'index']);
        Route::get('/{id}', [VideoCategoryController::class, 'show']);
        // Write: staff with manage_media only
        Route::middleware('staff.permission:manage_media')->group(function () {
            Route::post('/',         [VideoCategoryController::class, 'store']);
            Route::match(['put', 'patch', 'post'], '/{id}', [VideoCategoryController::class, 'update']);
            Route::delete('/{id}',   [VideoCategoryController::class, 'destroy']);
        });
    });

    Route::prefix('v1/doctor/video-categories')->group(function () {
        // Read: accessible to all authenticated users
        Route::get('/',     [VideoCategoryController::class, 'index']);
        Route::get('/{id}', [VideoCategoryController::class, 'show']);
        // Write: staff with manage_media only
        Route::middleware('staff.permission:manage_media')->group(function () {
            Route::post('/',         [VideoCategoryController::class, 'store']);
            Route::match(['put', 'patch', 'post'], '/{id}', [VideoCategoryController::class, 'update']);
            Route::delete('/{id}',   [VideoCategoryController::class, 'destroy']);
        });
    });

    // -------------------------------------------------------------
    // Staff Video Management: Doctor or Staff with 'manage_media'
    // -------------------------------------------------------------
    Route::middleware('staff.permission:manage_media')->group(function () {
        Route::post('/v1/clinic-videos',        [ClinicVideoController::class, 'store']);
        Route::delete('/v1/clinic-videos/{id}',  [ClinicVideoController::class, 'destroy']);

        Route::prefix('v1/doctor/clinic-videos')->group(function () {
            Route::get('/',          [ClinicVideoController::class, 'index']);
            Route::post('/',         [ClinicVideoController::class, 'store']);
            Route::get('/{id}',      [ClinicVideoController::class, 'show']);
            Route::delete('/{id}',   [ClinicVideoController::class, 'destroy']);
        });

        // -------------------------------------------------------------
        // Doctor Stories Management (الحالات والقصص اليومية - 24 ساعة)
        // -------------------------------------------------------------
        Route::prefix('v1/doctor/stories')->group(function () {
            Route::get('/',          [DoctorStoryController::class, 'index']);
            Route::post('/',         [DoctorStoryController::class, 'store']);
            Route::get('/{id}',      [DoctorStoryController::class, 'show']);
            Route::delete('/{id}',   [DoctorStoryController::class, 'destroy']);
        });

        Route::post('/v1/stories',        [DoctorStoryController::class, 'store']);
        Route::delete('/v1/stories/{id}', [DoctorStoryController::class, 'destroy']);
    });
});
