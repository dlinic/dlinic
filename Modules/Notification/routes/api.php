<?php

use Illuminate\Support\Facades\Route;
use Modules\Notification\Http\Controllers\MobileBannerController;
use Modules\Notification\Http\Controllers\MobileNotificationApiController;

Route::get('v1/mobile/banners', [MobileBannerController::class, 'index'])->name('api.v1.mobile.banners');
Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    // Canonical notification device token endpoints
    Route::post('/notifications/device-token', [MobileNotificationApiController::class, 'registerDeviceToken'])->middleware('throttle:20,1');
    Route::delete('/notifications/device-token', [MobileNotificationApiController::class, 'removeDeviceToken'])->middleware('throttle:20,1');

    // Broadcast notifications endpoints
    Route::get('/notifications/broadcast', [MobileNotificationApiController::class, 'broadcastOverview'])
        ->middleware(['ensure.clinic.token', 'staff.permission:manage_notifications']);

    Route::post('/notifications/broadcast', [MobileNotificationApiController::class, 'broadcast'])
        ->middleware(['ensure.clinic.token', 'staff.permission:manage_notifications']);
});
