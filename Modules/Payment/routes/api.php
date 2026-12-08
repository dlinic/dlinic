<?php

use App\Models\Clinic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\Payment\Http\Controllers\PatientPaymentMethodController;
use Modules\Payment\Http\Controllers\PaymentReportController;
use Modules\Payment\Http\Controllers\PaymentWebhookController;

// Public Webhooks from Paymob (Stateless, HMAC verified)
Route::post('/v1/payments/paymob/webhook/clinic/{clinic_id}', [PaymentWebhookController::class, 'handlePaymobClinicWebhookByClinic'])
    ->whereNumber('clinic_id')
    ->name('payments.paymob.clinic-webhook-by-clinic');

Route::post('/v1/payments/paymob/webhook/{clinic_id}/{doctor_id}', [PaymentWebhookController::class, 'handlePaymobClinicWebhook'])
    ->whereNumber(['clinic_id', 'doctor_id'])
    ->name('payments.paymob.clinic-webhook');

// Integration-ID URLs are suitable for Paymob's per-integration callback settings.
Route::post('/v1/payments/paymob/webhook/{clinic_id}/integration/{integration_id}', [PaymentWebhookController::class, 'handlePaymobClinicWebhookByIntegration'])
    ->whereNumber('clinic_id')
    ->whereNumber('integration_id')
    ->name('payments.paymob.clinic-webhook-by-integration');

// Customer-facing GET return; HMAC is checked and the local payment state is read-only.
Route::get('/v1/payments/paymob/response/clinic/{clinic_id}', [PaymentWebhookController::class, 'handlePaymobClinicResponseByClinic'])
    ->whereNumber('clinic_id')
    ->name('payments.paymob.clinic-response-by-clinic');

Route::get('/v1/payments/paymob/response/{clinic_id}/{doctor_id}', [PaymentWebhookController::class, 'handlePaymobClinicResponse'])
    ->whereNumber(['clinic_id', 'doctor_id'])
    ->name('payments.paymob.clinic-response');

Route::get('/v1/payments/paymob/response/{clinic_id}/integration/{integration_id}', [PaymentWebhookController::class, 'handlePaymobClinicResponseByIntegration'])
    ->whereNumber('clinic_id')
    ->whereNumber('integration_id')
    ->name('payments.paymob.clinic-response-by-integration');

Route::post('/v1/billing/paymob/webhook', [PaymentWebhookController::class, 'handlePaymobPlatformWebhook'])
    ->name('payments.paymob.platform-webhook');

Route::get('/v1/billing/paymob/response', [PaymentWebhookController::class, 'handlePaymobPlatformResponse'])
    ->name('payments.paymob.platform-response');

// Discovery: Get available payment methods for a clinic (by ID, slug, or query params)
Route::get('/v1/clinics/{clinic}/payment-methods', [PatientPaymentMethodController::class, 'index'])
    ->name('clinics.payment-methods');

Route::get('/v1/payment-methods', [PatientPaymentMethodController::class, 'index'])
    ->name('payments.methods');

// Authenticated staff & doctor payment reports & cash collection
Route::middleware(['auth:sanctum', 'ensure.clinic.token'])->group(function () {

    // Patient: Get available payment methods & deposit/followup policies for active clinic
    Route::get('/v1/patient/payment-methods', [PatientPaymentMethodController::class, 'index'])
        ->name('patient.payment-methods');

    // Doctor: manage the doctor's own Paymob account and card/wallet channels.
    Route::middleware('ensure.doctor')->group(function () {
        Route::get('/v1/doctor/payment-gateways', [\Modules\Payment\Http\Controllers\ClinicPaymentGatewayController::class, 'getDoctorGateways']);
        Route::post('/v1/doctor/payment-gateways', [\Modules\Payment\Http\Controllers\ClinicPaymentGatewayController::class, 'updateDoctorGateway']);
        Route::post('/v1/doctor/payment-gateways/toggle-method', [\Modules\Payment\Http\Controllers\ClinicPaymentGatewayController::class, 'toggleDoctorMethod']);
    });

    Route::middleware('staff.permission:view_payments')->group(function () {
        Route::get('/v1/payments', [PaymentReportController::class, 'index']);
        Route::get('/v1/payments/{id}', [PaymentReportController::class, 'show']);
        Route::get('/v1/revenue/report', [PaymentReportController::class, 'revenueReport']);
    });

    // Staff: Mark an appointment as Paid Cash at clinic reception
    Route::middleware('staff.permission:manage_appointments')->group(function () {
        Route::post('/v1/appointments/{id}/mark-paid-cash', [PaymentReportController::class, 'markPaidCash']);
    });
});
