<?php

declare(strict_types=1);

namespace Modules\Payment\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Appointment\Models\Appointment;
use App\Models\Clinic;
use Modules\Payment\Models\ClinicBilling;
use Modules\Payment\Models\Payment;
use Modules\Payment\Models\PaymentWebhookLog;
use Modules\Notification\Services\PushNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Payment\Services\PaymentManager;
use Modules\Payment\Services\PaymentStateMachine;

class PaymentWebhookController extends Controller
{
    public function __construct(
        protected PaymentManager $paymentManager,
        protected PushNotificationService $pushNotification
    ) {}

    /**
     * Handle Paymob webhook for a specific clinic (Patient Appointment Payment).
     * Route: POST /api/v1/payments/paymob/webhook/{clinic_id}
     */
    public function handlePaymobClinicWebhook(Request $request, int $clinicId): JsonResponse
    {
        $rawPayload = $request->all();
        $sanitizedPayload = PaymentWebhookLog::sanitizePayload($rawPayload);
        $ip = $request->ip();

        Log::info("Paymob Clinic Webhook Received for Clinic [{$clinicId}]", [
            'payload' => PaymentWebhookLog::sanitizePayload($rawPayload),
            'ip' => $ip,
        ]);

        $clinic = Clinic::find($clinicId);
        if (! $clinic) {
            Log::warning("Paymob Webhook Error: Clinic [{$clinicId}] not found.");
            PaymentWebhookLog::record(
                clinicId: $clinicId,
                gatewayName: 'paymob',
                eventType: 'TRANSACTION',
                status: 'clinic_not_found',
                payload: $rawPayload,
                errorMessage: "Clinic ID [{$clinicId}] not found",
                ipAddress: $ip
            );

            return response()->json(['message' => 'العيادة غير موجودة'], 404);
        }

        $gateway = $this->paymentManager->forClinic($clinic, 'paymob');

        // 1. Verify HMAC Signature (Edge-case 18: Forged Webhook)
        $hmac = $request->input('hmac') ?? $request->query('hmac') ?? (string) $request->header('X-Paymob-HMAC');
        if (! $gateway->verifyWebhook($rawPayload, $hmac)) {
            Log::warning("Paymob Webhook HMAC Verification Failed for Clinic [{$clinicId}]");
            PaymentWebhookLog::record(
                clinicId: $clinicId,
                gatewayName: 'paymob',
                eventType: 'TRANSACTION',
                status: 'invalid_signature',
                payload: $rawPayload,
                errorMessage: 'فشل التحقق من التوقيع الرقمي HMAC',
                ipAddress: $ip
            );

            return response()->json(['message' => 'فشل التحقق من التوقيع الرقمي HMAC'], 403);
        }

        // 2. Parse Webhook Result
        $result = $gateway->parseWebhookPayload($rawPayload);

        // 3. Webhook Idempotency Check (Edge-case 6: Webhook arrives twice)
        if (! empty($result->transactionId)) {
            $alreadyProcessed = Payment::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('transaction_id', $result->transactionId)
                ->where('status', PaymentStateMachine::STATUS_PAID)
                ->exists();

            if ($alreadyProcessed) {
                PaymentWebhookLog::record(
                    clinicId: $clinicId,
                    gatewayName: 'paymob',
                    eventType: 'TRANSACTION',
                    status: 'duplicate_ignored',
                    transactionId: $result->transactionId,
                    orderId: $result->gatewayOrderId,
                    amount: $result->amount,
                    currency: $result->currency,
                    payload: $rawPayload,
                    errorMessage: 'Duplicate webhook transaction received and safely ignored',
                    ipAddress: $ip
                );

                return response()->json([
                    'status' => 'duplicate_ignored',
                    'transaction_id' => $result->transactionId,
                    'message' => 'تمت معالجة هذه العملية مسبقاً بنجاح.',
                ], 200);
            }
        }

        // 4. Handle Failed / Cancelled Transaction (Edge-cases 10 & 11)
        if (! $result->isSuccess) {
            Log::info("Paymob Payment Transaction Failure/Cancel for Clinic [{$clinicId}]", [
                'transaction_id' => $result->transactionId,
                'error' => $result->errorMessage,
            ]);

            if (! empty($result->gatewayOrderId)) {
                $payment = Payment::withoutGlobalScopes()
                    ->where('clinic_id', $clinicId)
                    ->where('paymob_order_id', $result->gatewayOrderId)
                    ->first();

                if ($payment) {
                    // State machine guard: Do not overwrite settled payments
                    if (PaymentStateMachine::canTransition($payment->status, PaymentStateMachine::STATUS_FAILED)) {
                        $payment->update([
                            'status' => PaymentStateMachine::STATUS_FAILED,
                            'transaction_id' => $result->transactionId,
                            'gateway_response' => $sanitizedPayload,
                        ]);
                    }
                }
            }

            PaymentWebhookLog::record(
                clinicId: $clinicId,
                gatewayName: 'paymob',
                eventType: 'TRANSACTION',
                status: 'handled_failure',
                transactionId: $result->transactionId,
                orderId: $result->gatewayOrderId,
                amount: $result->amount,
                currency: $result->currency,
                payload: $rawPayload,
                errorMessage: $result->errorMessage,
                ipAddress: $ip
            );

            return response()->json(['status' => 'handled_failure'], 200);
        }

        // 5. Locate the exact local payment record. Never fall back to an
        // arbitrary payment or appointment ID supplied by the provider.
        if (empty($result->gatewayOrderId)) {
            return response()->json(['message' => 'تعذر ربط إشعار الدفع بطلب محلي.'], 422);
        }

        $payment = Payment::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where('paymob_order_id', $result->gatewayOrderId)
            ->first();

        if (! $payment) {
            return response()->json(['message' => 'عملية الدفع غير مرتبطة بطلب محلي.'], 422);
        }

        $appointment = $payment->appointment_id
            ? Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('id', $payment->appointment_id)
                ->first()
            : null;

        if (! $appointment) {
            return response()->json(['message' => 'الموعد المرتبط بعملية الدفع غير موجود.'], 422);
        }

        // State, amount and currency checks are repeated under row locks below.
        // The pre-transaction lookup is only an inexpensive existence check;
        // never use its state for a financial decision.
        $sanitizedPayload = PaymentWebhookLog::sanitizePayload($rawPayload);

        // 8. Atomic Database Transaction for Fulfillment (Edge-cases 24, 25 & 26)
        try {
            $fulfillmentStatus = DB::transaction(function () use (&$payment, &$appointment, $result, $sanitizedPayload, $clinicId) {
                $lockedPayment = Payment::withoutGlobalScopes()
                    ->whereKey($payment->id)
                    ->where('clinic_id', $clinicId)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedPayment) {
                    return 'missing_payment';
                }

                if ($lockedPayment->status === PaymentStateMachine::STATUS_PAID) {
                    return $lockedPayment->transaction_id === $result->transactionId
                        ? 'duplicate_ignored'
                        : 'out_of_order';
                }

                if (! PaymentStateMachine::canTransition($lockedPayment->status, PaymentStateMachine::STATUS_PAID)) {
                    return 'out_of_order';
                }

                $lockedAppointment = Appointment::withoutGlobalScopes()
                    ->whereKey($appointment->id)
                    ->where('clinic_id', $clinicId)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedAppointment) {
                    return 'missing_appointment';
                }

                if (strtoupper((string) $lockedPayment->currency) !== strtoupper((string) $result->currency)) {
                    $lockedPayment->update([
                        'status' => PaymentStateMachine::STATUS_CURRENCY_MISMATCH,
                        'gateway_response' => $sanitizedPayload,
                    ]);

                    return 'currency_mismatch';
                }

                $expectedMinor = (int) round((float) $lockedPayment->amount * 100);
                $receivedMinor = (int) round((float) $result->amount * 100);
                if ($expectedMinor !== $receivedMinor) {
                    $lockedPayment->update([
                        'status' => PaymentStateMachine::STATUS_AMOUNT_MISMATCH,
                        'gateway_response' => $sanitizedPayload,
                    ]);

                    return 'amount_mismatch';
                }

                $lockedPayment->update([
                    'transaction_id' => $result->transactionId,
                    'status' => PaymentStateMachine::STATUS_PAID,
                    'paid_at' => now(),
                    'payment_method' => $result->paymentMethod,
                    'gateway_response' => $sanitizedPayload,
                ]);

                $remaining = max(0.0, (float) ($lockedAppointment->remaining_amount ?? 0.0));
                $paidAmount = round((float) ($lockedAppointment->paid_amount ?? 0.0) + $result->amount, 2);
                $paymentStatus = ($remaining > 0) ? 'partial_paid' : 'paid';

                $lockedAppointment->update([
                    'status' => 'confirmed',
                    'payment_status' => $paymentStatus,
                    'paid_amount' => $paidAmount,
                    'payment_method' => 'online_paymob',
                ]);
                $lockedAppointment->videoCall()?->update(['call_status' => 'confirmed', 'status' => 'scheduled']);
                $payment = $lockedPayment;
                $appointment = $lockedAppointment;

                return 'processed';
            });
        } catch (\Throwable $e) {
            Log::error('Database transaction failed during webhook fulfillment.', [
                'exception' => get_class($e),
            ]);

            PaymentWebhookLog::record(
                clinicId: $clinicId,
                gatewayName: 'paymob',
                eventType: 'TRANSACTION',
                status: 'fulfillment_db_error',
                transactionId: $result->transactionId,
                orderId: $result->gatewayOrderId,
                amount: $result->amount,
                currency: $result->currency,
                payload: $rawPayload,
                errorMessage: 'Local payment fulfillment failed.',
                ipAddress: $ip
            );

            return response()->json(['message' => 'فشل داخلي أثناء تسجيل المعاملة'], 500);
        }

        if ($fulfillmentStatus === 'duplicate_ignored') {
            return response()->json([
                'status' => 'duplicate_ignored',
                'transaction_id' => $result->transactionId,
                'message' => 'تمت معالجة هذه العملية مسبقاً بنجاح.',
            ], 200);
        }

        if ($fulfillmentStatus !== 'processed') {
            $messages = [
                'currency_mismatch' => 'تعارض في عملة العملية المالية.',
                'amount_mismatch' => 'تعارض في قيمة المبلغ المسدد.',
                'out_of_order' => 'تم تجاهل الطلب لعدم توافقه مع الحالة الحالية للمعاملة.',
            ];

            PaymentWebhookLog::record(
                clinicId: $clinicId,
                gatewayName: 'paymob',
                eventType: 'TRANSACTION',
                status: $fulfillmentStatus,
                transactionId: $result->transactionId,
                orderId: $result->gatewayOrderId,
                amount: $result->amount,
                currency: $result->currency,
                payload: $rawPayload,
                errorMessage: $messages[$fulfillmentStatus] ?? 'تعذر ربط إشعار الدفع بالسجلات المحلية.',
                ipAddress: $ip
            );

            return response()->json([
                'status' => $fulfillmentStatus,
                'message' => $messages[$fulfillmentStatus] ?? 'تعذر ربط إشعار الدفع بالسجلات المحلية.',
            ], in_array($fulfillmentStatus, ['currency_mismatch', 'amount_mismatch'], true) ? 422 : 200);
        }

        // 9. Decoupled Fulfillment & Notifications (Edge-cases 25 & 30: Isolated failure & Idempotent Jobs)
        if ($payment) {
            try {
                \App\Jobs\FulfillAppointmentPaymentJob::dispatch((int) $payment->id, (int) $payment->clinic_id);
            } catch (\Throwable $e) {
                Log::warning('FulfillAppointmentPaymentJob dispatch failed, falling back.', [
                    'exception' => get_class($e),
                    'payment_id' => $payment->id,
                ]);
            }
        }

        if ($appointment) {
            try {
                $this->pushNotification->notifyNewAppointment($appointment->fresh());
            } catch (\Throwable $e) {
                Log::warning('Push notification after payment failed.', [
                    'exception' => get_class($e),
                    'appointment_id' => $appointment->id,
                ]);
            }
        }

        // 10. Audit Log Success
        PaymentWebhookLog::record(
            clinicId: $clinicId,
            gatewayName: 'paymob',
            eventType: 'TRANSACTION',
            status: 'processed',
            transactionId: $result->transactionId,
            orderId: $result->gatewayOrderId,
            amount: $result->amount,
            currency: $result->currency,
            payload: $rawPayload,
            ipAddress: $ip
        );

        Log::info("Paymob Payment Successfully Processed for Clinic [{$clinicId}], Transaction: [{$result->transactionId}]");

        return response()->json([
            'status' => 'success',
            'transaction_id' => $result->transactionId,
        ], 200);
    }

    /**
     * Handle Paymob webhook for Platform Subscription renewals (Doctor -> Platform).
     * Route: POST /api/v1/billing/paymob/webhook
     */
    public function handlePaymobPlatformWebhook(Request $request): JsonResponse
    {
        $rawPayload = $request->all();
        $ip = $request->ip();

        Log::info('Paymob Platform Billing Webhook Received', [
            'payload' => PaymentWebhookLog::sanitizePayload($rawPayload),
            'ip' => $ip,
        ]);

        $gateway = $this->paymentManager->forPlatform('paymob');

        $hmac = $request->input('hmac') ?? $request->query('hmac') ?? (string) $request->header('X-Paymob-HMAC');
        if (! $gateway->verifyWebhook($rawPayload, $hmac)) {
            Log::warning('Paymob Platform Billing Webhook HMAC Verification Failed');
            PaymentWebhookLog::record(
                clinicId: null,
                gatewayName: 'paymob',
                eventType: 'SUBSCRIPTION_BILLING',
                status: 'invalid_signature',
                payload: $rawPayload,
                errorMessage: 'فشل التحقق من التوقيع الرقمي للمنصة',
                ipAddress: $ip
            );

            return response()->json(['message' => 'فشل التحقق من التوقيع الرقمي'], 403);
        }

        $result = $gateway->parseWebhookPayload($rawPayload);

        // Platform Idempotency check
        if (! empty($result->transactionId)) {
            $alreadyProcessed = PaymentWebhookLog::where('gateway_name', 'paymob')
                ->where('transaction_id', $result->transactionId)
                ->where('status', 'processed')
                ->exists();

            if ($alreadyProcessed) {
                PaymentWebhookLog::record(
                    clinicId: null,
                    gatewayName: 'paymob',
                    eventType: 'SUBSCRIPTION_BILLING',
                    status: 'duplicate_ignored',
                    transactionId: $result->transactionId,
                    orderId: $result->gatewayOrderId,
                    amount: $result->amount,
                    currency: $result->currency,
                    payload: $rawPayload,
                    ipAddress: $ip
                );

                return response()->json(['status' => 'duplicate_ignored'], 200);
            }
        }

        if ($result->isSuccess) {
            if (empty($result->gatewayOrderId)) {
                return response()->json(['message' => 'تعذر ربط إشعار الفاتورة بطلب محلي.'], 422);
            }
            $billing = ClinicBilling::where('id', $result->gatewayOrderId)->first();

            if (! $billing) {
                return response()->json(['message' => 'الفاتورة غير مرتبطة بطلب محلي.'], 422);
            }

            $expectedAmount = (float) ($billing->net_amount ?? $billing->gross_amount ?? $billing->amount ?? 0);
            if ($expectedAmount > 0 && abs($expectedAmount - (float) $result->amount) > 0.01) {
                return response()->json(['message' => 'تعارض في قيمة فاتورة الاشتراك.'], 422);
            }

            if ($billing) {
                DB::transaction(function () use ($billing) {
                    $billing->update([
                        'payment_status' => 'paid',
                    ]);

                    $clinic = $billing->clinic;
                    if ($clinic && $billing->ends_at) {
                        $clinic->update([
                            'ends_at' => $billing->ends_at,
                            'status' => 'active',
                        ]);
                    }
                });

                PaymentWebhookLog::record(
                    clinicId: (int) $billing->clinic_id,
                    gatewayName: 'paymob',
                    eventType: 'SUBSCRIPTION_BILLING',
                    status: 'processed',
                    transactionId: $result->transactionId,
                    orderId: $result->gatewayOrderId,
                    amount: $result->amount,
                    currency: $result->currency,
                    payload: $rawPayload,
                    ipAddress: $ip
                );

                Log::info("Platform Subscription Payment Processed for Clinic [{$billing->clinic_id}]");
            }
        }

        return response()->json(['status' => 'success'], 200);
    }

    /**
     * Handle Moyasar webhook for a specific clinic and optional doctor (Patient Appointment Payment).
     * Route: POST /api/v1/payments/moyasar/webhook/{clinic_id}/{doctor_id?}
     */
    public function handleMoyasarClinicWebhook(Request $request, int $clinicId, ?int $doctorId = null): JsonResponse
    {
        $rawPayload = $request->all();
        $sanitizedPayload = PaymentWebhookLog::sanitizePayload($rawPayload);
        $ip = $request->ip();

        Log::info("Moyasar Clinic Webhook Received for Clinic [{$clinicId}], Doctor [{$doctorId}]", [
            'payload' => PaymentWebhookLog::sanitizePayload($rawPayload),
            'ip' => $ip,
        ]);

        $clinic = Clinic::find($clinicId);
        if (! $clinic) {
            return response()->json(['message' => 'العيادة غير موجودة'], 404);
        }

        $doctor = $doctorId
            ? \Modules\Clinic\Models\ClinicStaff::where('id', $doctorId)
                ->where('clinic_id', $clinicId)
                ->where('is_active', true)
                ->first()
            : null;

        if ($doctorId && ! $doctor) {
            return response()->json(['message' => 'الطبيب لا يتبع لهذه العيادة.'], 403);
        }

        $gateway = $doctor
            ? $this->paymentManager->forDoctor($doctor, 'moyasar')
            : $this->paymentManager->forClinic($clinic, 'moyasar');

        // 1. Verify Webhook
        $signature = $request->header('X-Moyasar-Signature') ?? $request->header('Authorization');
        if (! $gateway->verifyWebhook($rawPayload, $signature)) {
            Log::warning("Moyasar Webhook Verification Failed for Clinic [{$clinicId}]");

            return response()->json(['message' => 'فشل التحقق من Webhook'], 403);
        }

        // 2. Parse Webhook Result
        $result = $gateway->parseWebhookPayload($rawPayload);

        // 3. Idempotency Check
        if (! empty($result->transactionId)) {
            $alreadyProcessed = Payment::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('transaction_id', $result->transactionId)
                ->where('status', PaymentStateMachine::STATUS_PAID)
                ->exists();

            if ($alreadyProcessed) {
                return response()->json([
                    'status' => 'duplicate_ignored',
                    'transaction_id' => $result->transactionId,
                    'message' => 'تمت معالجة هذه العملية مسبقاً بنجاح.',
                ], 200);
            }
        }

        // 4. Handle Failed / Cancelled Transaction
        if (! $result->isSuccess) {
            PaymentWebhookLog::record(
                clinicId: $clinicId,
                gatewayName: 'moyasar',
                eventType: 'TRANSACTION',
                status: 'handled_failure',
                transactionId: $result->transactionId,
                orderId: $result->gatewayOrderId,
                amount: $result->amount,
                currency: $result->currency,
                payload: $rawPayload,
                errorMessage: $result->errorMessage,
                ipAddress: $ip
            );

            return response()->json(['status' => 'handled_failure'], 200);
        }

        // 5. Locate the exact local payment and appointment records.
        if (empty($result->gatewayOrderId) && empty($result->transactionId)) {
            return response()->json(['message' => 'تعذر ربط إشعار الدفع بطلب محلي.'], 422);
        }

        $payment = Payment::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where(function ($query) use ($result) {
                if (! empty($result->gatewayOrderId)) {
                    $query->where('paymob_order_id', $result->gatewayOrderId);
                }
                if (! empty($result->transactionId)) {
                    $query->orWhere('transaction_id', $result->transactionId);
                }
            })
            ->first();

        if (! $payment) {
            return response()->json(['message' => 'عملية الدفع غير مرتبطة بطلب محلي.'], 422);
        }

        $appointmentId = $rawPayload['metadata']['appointment_id'] ?? null;
        $appointment = Appointment::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where('id', $payment->appointment_id)
            ->first();

        if ($appointmentId && (int) $appointmentId !== (int) $payment->appointment_id) {
            return response()->json(['message' => 'بيانات الموعد لا تطابق عملية الدفع.'], 422);
        }

        if (! $appointment) {
            return response()->json(['message' => 'الموعد المرتبط بعملية الدفع غير موجود.'], 422);
        }

        if (strtoupper((string) $payment->currency) !== strtoupper((string) $result->currency) || abs((float) $payment->amount - (float) $result->amount) > 0.01) {
            return response()->json(['message' => 'تعارض في قيمة أو عملة عملية الدفع.'], 422);
        }

        $fulfillmentStatus = DB::transaction(function () use ($payment, $appointment, $result, $sanitizedPayload, $clinicId) {
            $lockedPayment = Payment::withoutGlobalScopes()
                ->whereKey($payment->id)
                ->where('clinic_id', $clinicId)
                ->lockForUpdate()
                ->first();

            if (! $lockedPayment) {
                return 'missing_payment';
            }

            // A valid but delayed webhook must not resurrect a refunded,
            // failed, or otherwise terminal payment.
            if (! PaymentStateMachine::canTransition($lockedPayment->status, PaymentStateMachine::STATUS_PAID)) {
                return 'out_of_order';
            }

            $lockedAppointment = Appointment::withoutGlobalScopes()
                ->whereKey($appointment->id)
                ->where('clinic_id', $clinicId)
                ->lockForUpdate()
                ->first();

            if (! $lockedAppointment) {
                return 'missing_appointment';
            }

            $lockedPayment->update([
                'status' => PaymentStateMachine::STATUS_PAID,
                'transaction_id' => $result->transactionId,
                'payment_method' => $result->paymentMethod,
                'gateway_name' => 'moyasar',
                'gateway_response' => $sanitizedPayload,
                'paid_at' => now(),
            ]);

            $remaining = max(0.0, (float) ($lockedAppointment->remaining_amount ?? 0.0));
            $lockedAppointment->update([
                'status' => 'confirmed',
                'payment_status' => $remaining > 0 ? 'partial_paid' : 'paid',
                'payment_method' => 'moyasar_'.$result->paymentMethod,
                'paid_amount' => round((float) ($lockedAppointment->paid_amount ?? 0.0) + $result->amount, 2),
            ]);

            return 'processed';
        });

        if ($fulfillmentStatus !== 'processed') {
            if ($fulfillmentStatus === 'out_of_order') {
                Log::warning('Moyasar webhook ignored because payment state is terminal.', [
                    'payment_id' => $payment->id,
                    'appointment_id' => $appointment->id,
                    'clinic_id' => $clinicId,
                ]);

                return response()->json([
                    'status' => 'out_of_order_ignored',
                    'message' => 'تم تجاهل الطلب لعدم توافقه مع الحالة الحالية للمعاملة.',
                ], 200);
            }

            return response()->json(['message' => 'تعذر ربط إشعار الدفع بالسجلات المحلية.'], 422);
        }

        PaymentWebhookLog::record(
            clinicId: $clinicId,
            gatewayName: 'moyasar',
            eventType: 'TRANSACTION',
            status: 'processed',
            transactionId: $result->transactionId,
            orderId: $result->gatewayOrderId,
            amount: $result->amount,
            currency: $result->currency,
            payload: $rawPayload,
            ipAddress: $ip
        );

        return response()->json(['status' => 'success'], 200);
    }
}
