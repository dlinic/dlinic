<?php

declare(strict_types=1);

namespace Modules\Payment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\ClinicBilling;
use App\Models\Payment;
use App\Models\PaymentWebhookLog;
use App\Services\PushNotificationService;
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
        $ip = $request->ip();

        Log::info("Paymob Clinic Webhook Received for Clinic [{$clinicId}]", [
            'payload' => PaymentWebhookLog::sanitizePayload($rawPayload),
            'ip'      => $ip,
        ]);

        $clinic = Clinic::find($clinicId);
        if (!$clinic) {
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
        if (!$gateway->verifyWebhook($rawPayload, $hmac)) {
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
        if (!empty($result->transactionId)) {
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
                    'status'         => 'duplicate_ignored',
                    'transaction_id' => $result->transactionId,
                    'message'        => 'تمت معالجة هذه العملية مسبقاً بنجاح.',
                ], 200);
            }
        }

        // 4. Handle Failed / Cancelled Transaction (Edge-cases 10 & 11)
        if (!$result->isSuccess) {
            Log::info("Paymob Payment Transaction Failure/Cancel for Clinic [{$clinicId}]", [
                'transaction_id' => $result->transactionId,
                'error'          => $result->errorMessage,
            ]);

            if (!empty($result->gatewayOrderId)) {
                $payment = Payment::withoutGlobalScopes()
                    ->where('clinic_id', $clinicId)
                    ->where('paymob_order_id', $result->gatewayOrderId)
                    ->first();

                if ($payment) {
                    // State machine guard: Do not overwrite settled payments
                    if (PaymentStateMachine::canTransition($payment->status, PaymentStateMachine::STATUS_FAILED)) {
                        $payment->update([
                            'status'           => PaymentStateMachine::STATUS_FAILED,
                            'transaction_id'   => $result->transactionId,
                            'gateway_response' => $rawPayload,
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

        // 5. Locate Associated Payment and Appointment Records
        $payment = Payment::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where(function ($q) use ($result) {
                if (!empty($result->gatewayOrderId)) {
                    $q->where('paymob_order_id', $result->gatewayOrderId)
                      ->orWhere('id', $result->gatewayOrderId);
                }
            })
            ->first();

        $appointment = null;
        if ($payment && $payment->appointment_id) {
            $appointment = Appointment::withoutGlobalScopes()->find($payment->appointment_id);
        }

        if (!$appointment && !empty($result->gatewayOrderId)) {
            $appointment = Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('id', $result->gatewayOrderId)
                ->first();
        }

        // 6. State Machine Transition Verification (Edge-case 7: Out-of-order Webhook)
        if ($payment && !PaymentStateMachine::canTransition($payment->status, PaymentStateMachine::STATUS_PAID)) {
            Log::warning("Illegal payment state transition attempted: [{$payment->status}] -> [paid] for Payment [{$payment->id}]");

            PaymentWebhookLog::record(
                clinicId: $clinicId,
                gatewayName: 'paymob',
                eventType: 'TRANSACTION',
                status: 'out_of_order_ignored',
                transactionId: $result->transactionId,
                orderId: $result->gatewayOrderId,
                amount: $result->amount,
                currency: $result->currency,
                payload: $rawPayload,
                errorMessage: "Illegal transition from current status [{$payment->status}] to [paid]",
                ipAddress: $ip
            );

            return response()->json([
                'status'  => 'out_of_order_ignored',
                'message' => 'تم تجاهل الطلب لعدم توافقه مع الحالة الحالية للمعاملة.',
            ], 200);
        }

        // 7. Currency & Amount Verification (Edge-cases 19 & 20: Tampering / Mismatch)
        if ($payment) {
            if (strtoupper((string) $payment->currency) !== strtoupper((string) $result->currency)) {
                $payment->update([
                    'status'           => PaymentStateMachine::STATUS_CURRENCY_MISMATCH,
                    'gateway_response' => $rawPayload,
                ]);

                PaymentWebhookLog::record(
                    clinicId: $clinicId,
                    gatewayName: 'paymob',
                    eventType: 'TRANSACTION',
                    status: 'currency_mismatch',
                    transactionId: $result->transactionId,
                    orderId: $result->gatewayOrderId,
                    amount: $result->amount,
                    currency: $result->currency,
                    payload: $rawPayload,
                    errorMessage: "Currency mismatch: expected [{$payment->currency}], received [{$result->currency}]",
                    ipAddress: $ip
                );

                return response()->json(['message' => 'تعارض في عملة العملية المالية.'], 422);
            }

            if (abs((float) $payment->amount - (float) $result->amount) > 0.01) {
                $payment->update([
                    'status'           => PaymentStateMachine::STATUS_AMOUNT_MISMATCH,
                    'gateway_response' => $rawPayload,
                ]);

                PaymentWebhookLog::record(
                    clinicId: $clinicId,
                    gatewayName: 'paymob',
                    eventType: 'TRANSACTION',
                    status: 'amount_mismatch',
                    transactionId: $result->transactionId,
                    orderId: $result->gatewayOrderId,
                    amount: $result->amount,
                    currency: $result->currency,
                    payload: $rawPayload,
                    errorMessage: "Amount mismatch: expected [{$payment->amount}], received [{$result->amount}]",
                    ipAddress: $ip
                );

                return response()->json(['message' => 'تعارض في قيمة المبلغ المسدد.'], 422);
            }
        }

        // 8. Atomic Database Transaction for Fulfillment (Edge-cases 24, 25 & 26)
        try {
            DB::transaction(function () use (&$payment, $appointment, $result, $rawPayload, $clinicId) {
                if (!$payment && $appointment) {
                    $payment = Payment::create([
                        'clinic_id'        => $clinicId,
                        'appointment_id'   => $appointment->id,
                        'patient_id'       => $appointment->patient_id,
                        'amount'           => $result->amount,
                        'currency'         => $result->currency,
                        'payment_method'   => $result->paymentMethod,
                        'gateway_name'     => 'paymob',
                        'paymob_order_id'  => $result->gatewayOrderId,
                        'transaction_id'   => $result->transactionId,
                        'status'           => PaymentStateMachine::STATUS_PAID,
                        'paid_at'          => now(),
                        'gateway_response' => $rawPayload,
                    ]);
                } elseif ($payment) {
                    $payment->update([
                        'transaction_id'   => $result->transactionId,
                        'status'           => PaymentStateMachine::STATUS_PAID,
                        'paid_at'          => now(),
                        'payment_method'   => $result->paymentMethod,
                        'gateway_response' => $rawPayload,
                    ]);
                }

                if ($appointment) {
                    $remaining = (float) ($appointment->remaining_amount ?? 0.0);
                    $paymentStatus = ($remaining > 0) ? 'partial_paid' : 'paid';

                    $appointment->update([
                        'status'         => 'confirmed',
                        'payment_status' => $paymentStatus,
                        'paid_amount'    => $result->amount,
                        'payment_method' => 'online_paymob',
                    ]);
                    $appointment->videoCall()?->update(['call_status' => 'confirmed', 'status' => 'scheduled']);
                }
            });
        } catch (\Throwable $e) {
            Log::error("Database transaction failed during webhook fulfillment: " . $e->getMessage());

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
                errorMessage: $e->getMessage(),
                ipAddress: $ip
            );

            return response()->json(['message' => 'فشل داخلي أثناء تسجيل المعاملة'], 500);
        }

        // 9. Decoupled Fulfillment & Notifications (Edge-cases 25 & 30: Isolated failure & Idempotent Jobs)
        if ($payment) {
            try {
                \App\Jobs\FulfillAppointmentPaymentJob::dispatch((int) $payment->id);
            } catch (\Throwable $e) {
                Log::warning('FulfillAppointmentPaymentJob dispatch failed, falling back: ' . $e->getMessage());
            }
        }

        if ($appointment) {
            try {
                $this->pushNotification->notifyNewAppointment($appointment->fresh());
            } catch (\Throwable $e) {
                Log::warning('Push notification after payment failed: ' . $e->getMessage());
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
            'status'         => 'success',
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

        Log::info("Paymob Platform Billing Webhook Received", [
            'payload' => PaymentWebhookLog::sanitizePayload($rawPayload),
            'ip'      => $ip,
        ]);

        $gateway = $this->paymentManager->forPlatform('paymob');

        $hmac = $request->input('hmac') ?? $request->query('hmac') ?? (string) $request->header('X-Paymob-HMAC');
        if (!$gateway->verifyWebhook($rawPayload, $hmac)) {
            Log::warning("Paymob Platform Billing Webhook HMAC Verification Failed");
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
        if (!empty($result->transactionId)) {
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

        if ($result->isSuccess && !empty($result->gatewayOrderId)) {
            $billing = ClinicBilling::where('id', $result->gatewayOrderId)
                ->orWhere('clinic_id', $result->gatewayOrderId)
                ->latest()
                ->first();

            if ($billing) {
                DB::transaction(function () use ($billing, $result) {
                    $billing->update([
                        'payment_status' => 'paid',
                    ]);

                    $clinic = $billing->clinic;
                    if ($clinic && $billing->ends_at) {
                        $clinic->update([
                            'ends_at' => $billing->ends_at,
                            'status'  => 'active',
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
        $ip = $request->ip();

        Log::info("Moyasar Clinic Webhook Received for Clinic [{$clinicId}], Doctor [{$doctorId}]", [
            'payload' => PaymentWebhookLog::sanitizePayload($rawPayload),
            'ip'      => $ip,
        ]);

        $clinic = Clinic::find($clinicId);
        if (!$clinic) {
            return response()->json(['message' => 'العيادة غير موجودة'], 404);
        }

        $doctor = $doctorId ? \App\Models\ClinicStaff::find($doctorId) : null;
        $gateway = $doctor 
            ? $this->paymentManager->forDoctor($doctor, 'moyasar')
            : $this->paymentManager->forClinic($clinic, 'moyasar');

        // 1. Verify Webhook
        $signature = $request->header('X-Moyasar-Signature') ?? $request->header('Authorization');
        if (!$gateway->verifyWebhook($rawPayload, $signature)) {
            Log::warning("Moyasar Webhook Verification Failed for Clinic [{$clinicId}]");
            return response()->json(['message' => 'فشل التحقق من Webhook'], 403);
        }

        // 2. Parse Webhook Result
        $result = $gateway->parseWebhookPayload($rawPayload);

        // 3. Idempotency Check
        if (!empty($result->transactionId)) {
            $alreadyProcessed = Payment::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('transaction_id', $result->transactionId)
                ->where('status', PaymentStateMachine::STATUS_PAID)
                ->exists();

            if ($alreadyProcessed) {
                return response()->json([
                    'status'         => 'duplicate_ignored',
                    'transaction_id' => $result->transactionId,
                    'message'        => 'تمت معالجة هذه العملية مسبقاً بنجاح.',
                ], 200);
            }
        }

        // 4. Handle Failed / Cancelled Transaction
        if (!$result->isSuccess) {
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

        // 5. Locate Associated Payment and Appointment Records
        $payment = Payment::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where(function ($q) use ($result) {
                if (!empty($result->gatewayOrderId)) {
                    $q->where('transaction_id', $result->transactionId)
                      ->orWhere('id', $result->gatewayOrderId);
                }
            })
            ->first();

        $appointmentId = $rawPayload['metadata']['appointment_id'] ?? null;
        $appointment = $appointmentId ? Appointment::find($appointmentId) : null;

        DB::transaction(function () use ($payment, $appointment, $result, $clinicId, $rawPayload) {
            if ($payment) {
                $payment->update([
                    'status'           => PaymentStateMachine::STATUS_PAID,
                    'transaction_id'   => $result->transactionId,
                    'payment_method'   => $result->paymentMethod,
                    'gateway_name'     => 'moyasar',
                    'gateway_response' => $rawPayload,
                    'paid_at'          => now(),
                ]);
            }

            if ($appointment) {
                $appointment->update([
                    'payment_status' => 'paid',
                    'payment_method' => 'moyasar_' . $result->paymentMethod,
                    'paid_amount'    => $result->amount,
                ]);
            }
        });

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
