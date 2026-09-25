<?php

use Illuminate\Support\Facades\Route;
use Modules\Payment\Http\Controllers\PaymentReportController;
use Modules\Payment\Http\Controllers\PaymentWebhookController;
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

// Discovery: Get available payment methods for a clinic (Cash default + Card/Wallet if active)
Route::get('/v1/clinics/{clinic}/payment-methods', function ($clinicIdentifier, PaymentManager $paymentManager) {
    $clinic = is_numeric($clinicIdentifier)
        ? Clinic::find($clinicIdentifier)
        : Clinic::where('slug', $clinicIdentifier)->first();

    if (!$clinic) {
        return response()->json(['message' => 'العيادة غير موجودة'], 404);
    }

    return response()->json([
        'success' => true,
        'data'    => $paymentManager->getAvailablePaymentMethods($clinic),
    ]);
})->name('clinics.payment-methods');

// Authenticated staff & doctor payment reports & cash collection
Route::middleware(['auth:sanctum', 'ensure.clinic.token'])->group(function () {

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
