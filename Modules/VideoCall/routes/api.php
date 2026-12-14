<?php

use Illuminate\Support\Facades\Route;
use Modules\VideoCall\Http\Controllers\VideoCallController;

Route::middleware(['auth:sanctum', 'ensure.clinic.token', 'clinic.feature:video-consultations'])->prefix('v1/video-calls')->where(['id' => '[0-9]+'])->group(function () {
    // Public read & patient-facing endpoints (no staff.permission required)
    Route::get('/slots',                    [VideoCallController::class, 'getAvailableSlots']);
    Route::get('/bootstrap',                [VideoCallController::class, 'bootstrapByRoom']);
    Route::get('/ice-servers',              [VideoCallController::class, 'getIceServers']);
    Route::post('/{id}/signal',             [VideoCallController::class, 'signal']);
    Route::get('/{id}/signals',             [VideoCallController::class, 'pollSignals']);
    Route::get('/{id}',                     [VideoCallController::class, 'show']);
    Route::post('/request',                 [VideoCallController::class, 'requestBooking']);
    Route::post('/{id}/respond-reschedule', [VideoCallController::class, 'respondReschedule']);
    Route::post('/{id}/cancel',             [VideoCallController::class, 'cancel']);

    // Staff/Doctor only: requires join_video_calls permission
    Route::middleware('staff.permission:join_video_calls')->group(function () {
        // Settings & Schedules management
        Route::get('/settings',             [VideoCallController::class, 'getSettings']);
        Route::post('/settings',            [VideoCallController::class, 'updateSettings']);
        Route::get('/schedules',            [VideoCallController::class, 'getSchedules']);
        Route::post('/schedules',           [VideoCallController::class, 'saveSchedules']);

        // Booking & session management (staff actions)
        Route::get('/',                     [VideoCallController::class, 'index']);
        Route::post('/staff-book',          [VideoCallController::class, 'bookByStaff']);
        Route::post('/{id}/approve',        [VideoCallController::class, 'approve']);
        Route::post('/{id}/reject',         [VideoCallController::class, 'reject']);
        Route::post('/{id}/reschedule',     [VideoCallController::class, 'reschedule']);
        Route::post('/{id}/start',          [VideoCallController::class, 'startCall']);
        Route::post('/{id}/end',            [VideoCallController::class, 'endCall']);
    });
});
