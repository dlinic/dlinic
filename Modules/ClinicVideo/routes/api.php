<?php

use Illuminate\Support\Facades\Route;
use Modules\ClinicVideo\Http\Controllers\ClinicVideoController;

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
