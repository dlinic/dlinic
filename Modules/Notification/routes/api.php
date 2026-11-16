<?php

use Illuminate\Support\Facades\Route;
use Modules\Notification\Http\Controllers\MobileBannerController;

Route::get('v1/mobile/banners', [MobileBannerController::class, 'index'])->name('api.v1.mobile.banners');
use Modules\Notification\Http\Controllers\NotificationController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    // Canonical notification device token endpoints
    Route::post('/notifications/device-token', [NotificationController::class, 'registerDeviceToken']);
    Route::delete('/notifications/device-token', [NotificationController::class, 'removeDeviceToken']);

    // Broadcast notifications endpoints
    Route::get('/notifications/broadcast', [NotificationController::class, 'broadcastOverview'])
        ->middleware(['ensure.clinic.token', 'staff.permission:manage_notifications']);

    Route::post('/notifications/broadcast', [NotificationController::class, 'broadcast'])
        ->middleware(['ensure.clinic.token', 'staff.permission:manage_notifications']);
});
