<?php

use Illuminate\Support\Facades\Route;
use Modules\Payment\Http\Controllers\PaymentReportController;
use Modules\Payment\Http\Controllers\PaymentWebhookController;
use Modules\Payment\Http\Controllers\PatientPaymentMethodController;
use Modules\Payment\Services\PaymentManager;
use App\Models\Clinic;
use App\Models\Appointment;
use App\Models\Payment;
use Illuminate\Http\Request;

// Public Webhooks from Paymob (Stateless, HMAC verified)
Route::post('/v1/payments/paymob/webhook/{clinic_id}', [PaymentWebhookController::class, 'handlePaymobClinicWebhook'])
    ->name('payments.paymob.clinic-webhook');

Route::post('/v1/billing/paymob/webhook', [PaymentWebhookController::class, 'handlePaymobPlatformWebhook'])
    ->name('payments.paymob.platform-webhook');

// Public Webhooks from Moyasar
Route::post('/v1/payments/moyasar/webhook/{clinic_id}/{doctor_id?}', [PaymentWebhookController::class, 'handleMoyasarClinicWebhook'])
    ->name('payments.moyasar.clinic-webhook');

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

    // Doctor: Manage own payment gateways & toggle payment channels (Moyasar, Paymob, etc.)
    Route::get('/v1/doctor/payment-gateways', [\Modules\Payment\Http\Controllers\ClinicPaymentGatewayController::class, 'getDoctorGateways']);
    Route::post('/v1/doctor/payment-gateways', [\Modules\Payment\Http\Controllers\ClinicPaymentGatewayController::class, 'updateDoctorGateway']);
    Route::post('/v1/doctor/payment-gateways/toggle-method', [\Modules\Payment\Http\Controllers\ClinicPaymentGatewayController::class, 'toggleDoctorMethod']);

    Route::middleware('staff.permission:view_payments')->group(function () {
        Route::get('/v1/payments', [PaymentReportController::class, 'index']);
        Route::get('/v1/payments/{id}', [PaymentReportController::class, 'show']);
        Route::get('/v1/revenue/report', [PaymentReportController::class, 'revenueReport']);
    });

    // Staff: Mark an appointment as Paid Cash at clinic reception
    Route::middleware('staff.permission:manage_appointments')->group(function () {
        Route::post('/v1/appointments/{id}/mark-paid-cash', function (Request $request, int $id) {
            $appointment = Appointment::where('id', $id)
                ->where('clinic_id', $request->user()->clinic_id)
                ->firstOrFail();

            $fee = $appointment->service ? $appointment->service->price : ($request->input('amount') ?? $appointment->paid_amount ?? 0);

            $appointment->update([
                'payment_status' => 'paid',
                'payment_method' => 'cash',
                'paid_amount'    => $fee,
            ]);

            Payment::create([
                'clinic_id'      => $appointment->clinic_id,
                'appointment_id' => $appointment->id,
                'patient_id'     => $appointment->patient_id,
                'amount'         => $fee,
                'currency'       => 'EGP',
                'payment_method' => 'cash',
                'gateway_name'   => 'cash',
                'status'         => 'paid',
                'paid_at'        => now(),
                'collected_by'   => $request->user()->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'تم تسجيل التحصيل نقداً بنجاح.',
                'data'    => $appointment->fresh(),
            ]);
        });
    });
});
