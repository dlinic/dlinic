<?php

use Illuminate\Support\Facades\Route;
use Modules\VideoCall\Http\Controllers\VideoCallController;

Route::middleware(['auth:sanctum', 'ensure.clinic.token'])->prefix('v1/video-calls')->group(function () {
    // Settings & Schedules
    Route::get('/settings',                 [VideoCallController::class, 'getSettings']);
    Route::post('/settings',                [VideoCallController::class, 'updateSettings']);
    Route::get('/schedules',                [VideoCallController::class, 'getSchedules']);
    Route::post('/schedules',               [VideoCallController::class, 'saveSchedules']);
    Route::get('/slots',                    [VideoCallController::class, 'getAvailableSlots']);

    // WebRTC Signaling & ICE Config
    Route::get('/bootstrap',              [VideoCallController::class, 'bootstrapByRoom']);
    Route::get('/ice-servers',              [VideoCallController::class, 'getIceServers']);
    Route::post('/{id}/signal',             [VideoCallController::class, 'signal']);
    Route::get('/{id}/signals',              [VideoCallController::class, 'pollSignals']);
    Route::post('/{id}/start',              [VideoCallController::class, 'startCall']);
    Route::post('/{id}/end',                [VideoCallController::class, 'endCall']);

    // Bookings & Lifecycle
    Route::get('/',                         [VideoCallController::class, 'index']);
    Route::post('/request',                 [VideoCallController::class, 'requestBooking']);
    Route::post('/staff-book',              [VideoCallController::class, 'bookByStaff']);
    Route::get('/{id}',                     [VideoCallController::class, 'show']);
    Route::post('/{id}/approve',            [VideoCallController::class, 'approve']);
    Route::post('/{id}/reject',             [VideoCallController::class, 'reject']);
    Route::post('/{id}/reschedule',         [VideoCallController::class, 'reschedule']);
    Route::post('/{id}/respond-reschedule', [VideoCallController::class, 'respondReschedule']);
    Route::post('/{id}/cancel',             [VideoCallController::class, 'cancel']);
});
