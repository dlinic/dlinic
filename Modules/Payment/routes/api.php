<?php

use Illuminate\Support\Facades\Route;
use Modules\Payment\Http\Controllers\PaymentReportController;

Route::middleware(['auth:sanctum', 'ensure.clinic.token', 'staff.permission:view_payments'])->group(function () {
    Route::get('/v1/payments', [PaymentReportController::class, 'index']);
    Route::get('/v1/payments/{id}', [PaymentReportController::class, 'show']);
    Route::get('/v1/revenue/report', [PaymentReportController::class, 'revenueReport']);
});
