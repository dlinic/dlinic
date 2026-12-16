<?php

declare(strict_types=1);

namespace Modules\Payment\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;
use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Appointment\Models\Appointment;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Notification\Services\PushNotificationService;
use Modules\Payment\Gateways\PaymobGateway;
use Modules\Payment\Models\ClinicBilling;
use Modules\Payment\Models\ClinicPaymentGateway;
use Modules\Payment\Models\Payment;
use Modules\Payment\Models\PaymentWebhookLog;
use Modules\Payment\Models\PlatformPaymentGateway;
use Modules\Payment\Services\PaymentManager;
use Modules\Payment\Services\PaymentStateMachine;

class PaymentWebhookController extends Controller
{
    use SerializesModuleApiPayload;

    public function __construct(
        protected PaymentManager $paymentManager,
        protected PushNotificationService $pushNotification
    ) {}

    /** Same checks as EnsureNativeAppRequest, minus the preview token. */
    private function isFromNativeApp(Request $request): bool
    {
        return app()->environment(['local', 'testing'])
            || (bool) config('nativephp-internal.running', false)
            || $request->header('X-Native-App') === '1'
            || $request->header('X-NativePHP') === '1'
            || $request->header('X-NativePHP-Req-Id') !== null
            || str_contains((string) $request->userAgent(), 'NativePHP');
    }

    /** Resolve the doctor's account from Paymob's signed integration ID in its POST payload. */
    public function handlePaymobClinicWebhookByClinic(Request $request, int $clinicId): JsonResponse
    {
        $this->normalizeIntentionCallback($request);

        $integrationId = data_get($request->all(), 'obj.integration_id')
            ?? $request->input('integration_id');

        if (! (is_string($integrationId) || is_int($integrationId)) || ! ctype_digit((string) $integrationId)) {
            return $this->moduleApiResponse(['message' => 'معرّف تكامل Paymob غير موجود أو غير صالح.'], 422);
        }

        $doctor = $this->doctorForPaymobIntegration($clinicId, (int) $integrationId);
        if (! $doctor) {
            return $this->moduleApiResponse(['message' => 'تكامل Paymob غير مربوط بحساب طبيب نشط.'], 404);
        }

        return $this->handlePaymobClinicWebhook($request, $clinicId, (int) $doctor->getKey());
    }

    /** Resolve the doctor's account from Paymob's response query, then run the read-only return handler. */
    public function handlePaymobClinicResponseByClinic(Request $request, int $clinicId): RedirectResponse|Response
    {
        $integrationId = $request->query('integration_id');
        abort_unless(
            (is_string($integrationId) || is_int($integrationId)) && ctype_digit((string) $integrationId),
            422
        );

        $doctor = $this->doctorForPaymobIntegration($clinicId, (int) $integrationId);
        abort_unless($doctor, 404);

        return $this->handlePaymobClinicResponse($request, $clinicId, (int) $doctor->getKey());
    }

    /**
     * Resolve Paymob's integration-specific server callback to the doctor account
     * that owns the integration, then run the regular HMAC and payment checks.
     */
    public function handlePaymobClinicWebhookByIntegration(Request $request, int $clinicId, int $integrationId): JsonResponse
    {
        $this->normalizeIntentionCallback($request);

        $payloadIntegrationId = data_get($request->all(), 'obj.integration_id')
            ?? $request->input('integration_id');

        if (! (is_string($payloadIntegrationId) || is_int($payloadIntegrationId))
            || ! ctype_digit((string) $payloadIntegrationId)
            || ! hash_equals((string) $integrationId, (string) $payloadIntegrationId)) {
            Log::warning('[PaymobWebhook] Integration in payload does not match the callback URL', [
                'clinic_id' => $clinicId,
                'url_integration_id' => $integrationId,
                'payload_integration_id' => is_scalar($payloadIntegrationId) ? (string) $payloadIntegrationId : null,
                'type' => data_get($request->all(), 'type'),
                'obj_keys' => array_slice(array_keys((array) data_get($request->all(), 'obj', [])), 0, 25),
                'success' => data_get($request->all(), 'obj.success'),
                'message' => data_get($request->all(), 'obj.data.message'),
                'content_type' => $request->header('Content-Type'),
                'body_length' => strlen((string) $request->getContent()),
                'query_keys' => array_keys($request->query()),
                'top_keys' => array_slice(array_keys($request->all()), 0, 25),
                'body' => $this->redactedPaymobBody($request->all()),
            ]);

            return $this->moduleApiResponse(['message' => 'تكامل Paymob لا يطابق عنوان الإشعار.'], 403);
        }

        $doctor = $this->doctorForPaymobIntegration($clinicId, $integrationId);
        if (! $doctor) {
            return $this->moduleApiResponse(['message' => 'تكامل Paymob غير مربوط بحساب طبيب نشط.'], 404);
        }

        return $this->handlePaymobClinicWebhook($request, $clinicId, (int) $doctor->getKey());
    }

    /** Resolve Paymob's browser return to the owning doctor; the target handler is read-only. */
    public function handlePaymobClinicResponseByIntegration(Request $request, int $clinicId, int $integrationId): RedirectResponse|Response
    {
        $queryIntegrationId = $request->query('integration_id');
        abort_unless(
            (is_string($queryIntegrationId) || is_int($queryIntegrationId))
            && ctype_digit((string) $queryIntegrationId)
            && hash_equals((string) $integrationId, (string) $queryIntegrationId),
            403
        );

        $doctor = $this->doctorForPaymobIntegration($clinicId, $integrationId);
        abort_unless($doctor, 404);

        return $this->handlePaymobClinicResponse($request, $clinicId, (int) $doctor->getKey());
    }

    /**
     * Only explicitly configured, verified sandbox Paymob integrations resolve here.
     * Clinic cash remains the separate offline payment method.
     */
    /**
     * Paymob accounts on the newer dashboard post the intention callback:
     * {"intention": {...}, "transaction": {...}, "hmac": "..."}. The transaction
     * object carries the same fields, signed with the same HMAC, as the classic
     * {"type": "TRANSACTION", "obj": {...}} callback, so present it in that shape
     * and let every existing check (signature, order, integration, amount) run.
     */
    private function normalizeIntentionCallback(Request $request): void
    {
        $payload = $request->all();
        if (isset($payload['obj']) || ! is_array($payload['transaction'] ?? null)) {
            return;
        }

        $normalized = [
            'type' => 'TRANSACTION',
            'obj' => $payload['transaction'],
        ];
        if (isset($payload['hmac'])) {
            $normalized['hmac'] = $payload['hmac'];
        }

        $request->replace($normalized);
    }

    /**
     * A diagnostic copy of a Paymob callback for the logs: keys that can carry
     * secrets, tokens or personal data are replaced, and long payloads are cut.
     */
    private function redactedPaymobBody(array $payload): string
    {
        $redact = function (array $data) use (&$redact): array {
            foreach ($data as $key => $value) {
                if (is_string($key) && preg_match('/hmac|secret|token|key|pan|email|phone|first_name|last_name|street|building|apartment|floor/i', $key)) {
                    $data[$key] = '[REDACTED]';
                } elseif (is_array($value)) {
                    $data[$key] = $redact($value);
                }
            }

            return $data;
        };

        return mb_substr((string) json_encode($redact(PaymentWebhookLog::sanitizePayload($payload)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 0, 5000);
    }

    private function doctorForPaymobIntegration(int $clinicId, int $integrationId): ?ClinicStaff
    {
        $matchingDoctorIds = [];
        $gateways = ClinicPaymentGateway::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where('gateway_name', 'paymob')
            ->where('is_active', true)
            ->whereNotNull('clinic_staff_id')
            ->get();

        foreach ($gateways as $gateway) {
            if (! $gateway->isSandboxVerified()) {
                continue;
            }

            $settings = $gateway->extra_settings ?? [];
            foreach (['card', 'wallet', 'cash'] as $method) {
                $configuredId = $settings['sandbox_integration_id_'.$method] ?? null;
                if ((is_string($configuredId) || is_int($configuredId))
                    && ctype_digit((string) $configuredId)
                    && hash_equals((string) $configuredId, (string) $integrationId)) {
                    $matchingDoctorIds[(int) $gateway->clinic_staff_id] = true;
                }
            }
        }

        if (count($matchingDoctorIds) !== 1) {
            return null;
        }

        $doctorId = (int) array_key_first($matchingDoctorIds);

        return ClinicStaff::withoutGlobalScopes()
            ->whereKey($doctorId)
            ->where('clinic_id', $clinicId)
            ->where('staff_type', 'doctor')
            ->first();
    }

    /**
     * Handle Paymob's browser redirect for one doctor without changing payment state.
     * The processed POST callback remains the only source of truth for settlement.
     * Route: GET /api/v1/payments/paymob/response/{clinic_id}/{doctor_id}
     */
    public function handlePaymobClinicResponse(Request $request, int $clinicId, int $doctorId): RedirectResponse|Response
    {
        $doctor = ClinicStaff::withoutGlobalScopes()
            ->whereKey($doctorId)
            ->where('clinic_id', $clinicId)
            ->where('staff_type', 'doctor')
            ->first();

        abort_unless($doctor, 404);

        $gateway = $this->paymentManager->forDoctor($doctor, 'paymob');
        $query = $request->query();
        $rawHmac = $query['hmac'] ?? null;
        $hmac = is_string($rawHmac) ? trim($rawHmac) : null;
        abort_unless($gateway->verifyWebhook($query, $hmac), 403);

        $orderId = $query['order'] ?? null;
        $integrationId = $query['integration_id'] ?? null;
        abort_unless(
            (is_string($orderId) || is_int($orderId))
            && ctype_digit((string) $orderId)
            && (is_string($integrationId) || is_int($integrationId))
            && ctype_digit((string) $integrationId),
            422
        );

        $payment = Payment::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where('gateway_name', 'paymob')
            ->where('paymob_order_id', (string) $orderId)
            ->first();
        abort_unless($payment, 404);

        $attempt = is_array($payment->gateway_response) ? $payment->gateway_response : [];
        abort_unless(
            isset($attempt['integration_id'])
            && hash_equals((string) $attempt['integration_id'], (string) $integrationId),
            403
        );

        $appointment = $payment->appointment_id
            ? Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->whereKey($payment->appointment_id)
                ->first()
            : null;
        abort_unless($appointment && (int) $appointment->clinic_staff_id === $doctorId, 404);

        // On Android, checkout runs in the system browser, which can't open the app-only
        // booking screens. Tell the patient to switch back; the app checks the payment itself.
        if (! $this->isFromNativeApp($request)) {
            // The system browser carries no app session, so show the page in the language
            // the patient picked in the app (Arabic when none is saved).
            $locale = \App\Models\Patient::withoutGlobalScopes()
                ->whereKey($appointment->patient_id)
                ->value('locale');
            app()->setLocale(in_array($locale, ['ar', 'en'], true) ? $locale : 'ar');

            return response()->view('payment::paymob-return', [
                'bookingCode' => $appointment->booking_code,
                // Display only: the signed POST callback is what settles the payment.
                'succeeded' => ($query['success'] ?? null) === 'true',
                // Opens the installed app (APKs built with NATIVEPHP_DEEPLINK_SCHEME) on the booking result.
                'appUrl' => sprintf(
                    '%s://mobile/booking/success?%s',
                    config('nativephp.deeplink_scheme') ?: 'dlinic',
                    http_build_query([
                        'booking_code' => $appointment->booking_code,
                        'appointment_id' => $appointment->id,
                    ])
                ),
            ]);
        }

        // Read-only return: success/failure query parameters never settle a payment.
        return redirect()->route('mobile.booking.success', [
            'booking_code' => $appointment->booking_code,
            'appointment_id' => $appointment->id,
        ]);
    }

    /**
     * Handle Paymob webhook for a specific clinic (Patient Appointment Payment).
     * Route: POST /api/v1/payments/paymob/webhook/{clinic_id}/{doctor_id}
     */
    public function handlePaymobClinicWebhook(Request $request, int $clinicId, int $doctorId): JsonResponse
    {
        $this->normalizeIntentionCallback($request);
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

            return $this->moduleApiResponse(['message' => 'العيادة غير موجودة'], 404);
        }

        $doctor = ClinicStaff::withoutGlobalScopes()
            ->whereKey($doctorId)
            ->where('clinic_id', $clinicId)
            ->where('staff_type', 'doctor')
            ->first();

        if (! $doctor) {
            return $this->moduleApiResponse(['message' => 'الطبيب غير تابع لهذه العيادة.'], 404);
        }

        $gateway = $this->paymentManager->forDoctor($doctor, 'paymob');

        // 1. Verify HMAC Signature (Edge-case 18: Forged Webhook)
        $rawHmac = $request->input('hmac') ?? $request->query('hmac') ?? $request->header('X-Paymob-HMAC');
        $hmac = is_string($rawHmac) ? trim($rawHmac) : null;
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

            return $this->moduleApiResponse(['message' => 'فشل التحقق من التوقيع الرقمي HMAC'], 403);
        }

        // 2. Parse Webhook Result
        $result = $gateway->parseWebhookPayload($rawPayload);
        if (! $result->hasValidPaymobIdentity()) {
            PaymentWebhookLog::record(
                clinicId: $clinicId,
                gatewayName: 'paymob',
                eventType: 'TRANSACTION',
                status: 'invalid_callback',
                transactionId: $result->transactionId,
                orderId: $result->gatewayOrderId,
                amount: $result->amount,
                currency: $result->currency ?: null,
                payload: $rawPayload,
                errorMessage: 'Paymob callback is missing valid transaction, order, integration, amount, or currency data.',
                ipAddress: $ip
            );

            return $this->moduleApiResponse(['message' => 'بيانات إشعار الدفع غير مكتملة أو غير صالحة.'], 422);
        }

        // Bind doctor-scoped HMAC verification to the exact local appointment before
        // idempotency or state handling, so one doctor's endpoint cannot acknowledge
        // another doctor's transaction.
        if (empty($result->gatewayOrderId)) {
            return $this->moduleApiResponse(['message' => 'تعذر ربط إشعار الدفع بطلب محلي.'], 422);
        }

        $payment = Payment::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where('gateway_name', 'paymob')
            ->where('paymob_order_id', $result->gatewayOrderId)
            ->first();

        if (! $payment) {
            return $this->moduleApiResponse(['message' => 'عملية الدفع غير مرتبطة بطلب محلي.'], 422);
        }

        $attemptMetadata = is_array($payment->gateway_response) ? $payment->gateway_response : [];
        $boundFingerprint = $attemptMetadata['doctor_checkout_fingerprint'] ?? null;
        $currentFingerprint = $gateway instanceof PaymobGateway
            ? $gateway->doctorCheckoutFingerprint((string) $payment->payment_method, requireEnabled: false)
            : null;
        if (! is_string($boundFingerprint)
            || ! preg_match('/^[a-f0-9]{64}$/', $boundFingerprint)
            || $currentFingerprint === null
            || ! hash_equals($currentFingerprint, $boundFingerprint)) {
            PaymentWebhookLog::record(
                clinicId: $clinicId,
                gatewayName: 'paymob',
                eventType: 'TRANSACTION',
                status: 'credential_mismatch',
                transactionId: $result->transactionId,
                orderId: $result->gatewayOrderId,
                errorMessage: 'The verified callback account does not match the credential generation on the payment attempt.',
                ipAddress: $ip
            );

            return $this->moduleApiResponse(['message' => 'حساب Paymob لا يطابق إعدادات جلسة الدفع المسجلة.'], 403);
        }

        $expectedIntegrationId = trim((string) ($attemptMetadata['integration_id'] ?? ''));
        if ($expectedIntegrationId === '' || ! ctype_digit($expectedIntegrationId)) {
            PaymentWebhookLog::record(
                clinicId: $clinicId,
                gatewayName: 'paymob',
                eventType: 'TRANSACTION',
                status: 'unbound_integration',
                transactionId: $result->transactionId,
                orderId: $result->gatewayOrderId,
                payload: $rawPayload,
                errorMessage: 'The local payment attempt does not record its Paymob integration ID.',
                ipAddress: $ip
            );

            return $this->moduleApiResponse(['message' => 'تعذر التحقق من ربط جلسة الدفع بتكامل Paymob.'], 409);
        }

        if (! hash_equals($expectedIntegrationId, (string) $result->integrationId)) {
            PaymentWebhookLog::record(
                clinicId: $clinicId,
                gatewayName: 'paymob',
                eventType: 'TRANSACTION',
                status: 'integration_mismatch',
                transactionId: $result->transactionId,
                orderId: $result->gatewayOrderId,
                payload: $rawPayload,
                errorMessage: 'The callback integration does not match the integration used for this local payment attempt.',
                ipAddress: $ip
            );

            return $this->moduleApiResponse(['message' => 'تكامل Paymob لا يطابق جلسة الدفع المسجلة.'], 403);
        }

        $appointment = $payment->appointment_id
            ? Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('id', $payment->appointment_id)
                ->first()
            : null;

        if (! $appointment) {
            return $this->moduleApiResponse(['message' => 'الموعد المرتبط بعملية الدفع غير موجود.'], 422);
        }

        if ((int) $appointment->clinic_staff_id !== $doctorId) {
            PaymentWebhookLog::record(
                clinicId: $clinicId,
                gatewayName: 'paymob',
                eventType: 'TRANSACTION',
                status: 'doctor_mismatch',
                transactionId: $result->transactionId,
                orderId: $result->gatewayOrderId,
                payload: $rawPayload,
                errorMessage: 'The signed Paymob account does not own the appointment doctor.',
                ipAddress: $ip
            );

            return $this->moduleApiResponse(['message' => 'حساب Paymob لا يطابق الطبيب المرتبط بهذا الموعد.'], 403);
        }

        // 3. Webhook idempotency is scoped to this exact clinic payment attempt.
        if ($payment->status === PaymentStateMachine::STATUS_PAID
            && hash_equals((string) $payment->transaction_id, (string) $result->transactionId)) {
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

            return $this->moduleApiResponse([
                'status' => 'duplicate_ignored',
                'transaction_id' => $result->transactionId,
                'message' => 'تمت معالجة هذه العملية مسبقاً بنجاح.',
            ], 200);
        }

        // If a refund is currently verifying for this payment, reconcile a verified refund/void callback.
        if ($payment->status === PaymentStateMachine::STATUS_REFUND_VERIFYING
            && $result->isRefundNotification()) {
            $refundOutcome = app(\Modules\Payment\Services\PaymobRefundService::class)->settleFromWebhook(
                $payment,
                $appointment,
                $result,
                $rawPayload,
                $payment->getConnectionName()
            );

            PaymentWebhookLog::record(
                clinicId: $clinicId,
                gatewayName: 'paymob',
                eventType: 'REFUND',
                status: $refundOutcome,
                transactionId: $result->transactionId,
                orderId: $result->gatewayOrderId,
                amount: $result->amount,
                currency: $result->currency,
                payload: $rawPayload,
                ipAddress: $ip
            );

            return $this->moduleApiResponse([
                'status' => $refundOutcome,
                'transaction_id' => $result->transactionId,
            ], $refundOutcome === 'attempt_mismatch' ? 422 : 200);
        }

        // Never turn an authorization, pending, void, refund, or incomplete callback
        // into payment settlement or failure. Only final provider results can mutate state.
        if (! $result->isSettlementEligible() && ! $result->isDefinitiveFailure()) {
            PaymentWebhookLog::record(
                clinicId: $clinicId,
                gatewayName: 'paymob',
                eventType: 'TRANSACTION',
                status: 'ignored_non_settlement',
                transactionId: $result->transactionId,
                orderId: $result->gatewayOrderId,
                amount: $result->amount,
                currency: $result->currency,
                payload: $rawPayload,
                errorMessage: 'Paymob callback is not a final captured or definitive failed transaction.',
                ipAddress: $ip
            );

            return $this->moduleApiResponse(['status' => 'ignored_non_settlement'], 202);
        }

        // Sanitized payload is used by both the definitive-failure and the
        // fulfillment branches below; define it once before either runs.
        $sanitizedPayload = PaymentWebhookLog::sanitizePayload($rawPayload);

        // 4. Handle definitive failed transaction without racing a concurrent capture.
        if ($result->isDefinitiveFailure()) {
            Log::info("Paymob Payment Transaction Failure/Cancel for Clinic [{$clinicId}]", [
                'transaction_id' => $result->transactionId,
                'error' => $result->errorMessage,
            ]);

            $failureStatus = DB::transaction(function () use ($payment, $result, $clinicId, $sanitizedPayload) {
                $lockedPayment = Payment::withoutGlobalScopes()
                    ->whereKey($payment->id)
                    ->where('clinic_id', $clinicId)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedPayment || ! PaymentStateMachine::canTransition($lockedPayment->status, PaymentStateMachine::STATUS_FAILED)) {
                    return 'out_of_order';
                }

                if (strtoupper((string) $lockedPayment->currency) !== strtoupper((string) $result->currency)) {
                    return 'currency_mismatch';
                }

                $expectedMinor = PaymentStateMachine::amountToMinorUnits($lockedPayment->amount);
                if ($expectedMinor === null || $expectedMinor !== $result->amountCents) {
                    return 'amount_mismatch';
                }

                $lockedPayment->update([
                    'status' => PaymentStateMachine::STATUS_FAILED,
                    'transaction_id' => $result->transactionId,
                    'gateway_response' => $this->appendWebhookPayload($lockedPayment->gateway_response, $sanitizedPayload),
                ]);

                return 'handled_failure';
            });

            PaymentWebhookLog::record(
                clinicId: $clinicId,
                gatewayName: 'paymob',
                eventType: 'TRANSACTION',
                status: $failureStatus,
                transactionId: $result->transactionId,
                orderId: $result->gatewayOrderId,
                amount: $result->amount,
                currency: $result->currency,
                payload: $rawPayload,
                errorMessage: $failureStatus === 'handled_failure'
                    ? $result->errorMessage
                    : ($failureStatus === 'currency_mismatch'
                        ? 'The callback currency does not match the local payment attempt.'
                        : ($failureStatus === 'amount_mismatch'
                            ? 'The callback amount does not match the local payment attempt.'
                            : 'The payment attempt state rejected this callback.')),
                ipAddress: $ip
            );

            return $this->moduleApiResponse(
                ['status' => $failureStatus],
                in_array($failureStatus, ['currency_mismatch', 'amount_mismatch'], true) ? 422 : 200
            );
        }

        // State, amount and currency checks are repeated under row locks below.
        // The pre-transaction lookup is only an inexpensive existence check;
        // never use its state for a financial decision.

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

                $lockedAppointment = Appointment::withoutGlobalScopes()
                    ->whereKey($appointment->id)
                    ->where('clinic_id', $clinicId)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedAppointment) {
                    return 'missing_appointment';
                }

                if (! $lockedPayment->isPending()) {
                    return PaymentStateMachine::recordLateCaptureForReview(
                        $lockedPayment,
                        $lockedAppointment,
                        $result,
                        $sanitizedPayload,
                        'last_webhook',
                    );
                }

                if (! PaymentStateMachine::canTransition($lockedPayment->status, PaymentStateMachine::STATUS_PAID)) {
                    return 'out_of_order';
                }

                $status = PaymentStateMachine::settleCapturedPaymob(
                    $lockedPayment, $lockedAppointment, $result, $sanitizedPayload, 'last_webhook',
                );
                if ($status === 'out_of_order'
                    && in_array($lockedAppointment->status, ['rejected', 'cancelled', 'completed', 'no_show'], true)) {
                    // The capture is valid but the booking is closed (e.g. the payment
                    // deadline cancelled it seconds earlier). Record the captured
                    // money for financial review instead of dropping it silently.
                    $reviewStatus = PaymentStateMachine::recordLateCaptureForReview(
                        $lockedPayment,
                        $lockedAppointment,
                        $result,
                        $sanitizedPayload,
                        'late_capture_webhook',
                    );
                    if ($reviewStatus === 'late_capture_review') {
                        return 'late_capture_review';
                    }
                }
                if ($status !== 'processed') {
                    return $status;
                }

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

            return $this->moduleApiResponse(['message' => 'فشل داخلي أثناء تسجيل المعاملة'], 500);
        }

        if ($fulfillmentStatus === 'duplicate_ignored') {
            return $this->moduleApiResponse([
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
                'late_capture_review' => 'تم تسجيل التحصيل المتأخر للمراجعة المالية دون تأكيد الحجز تلقائياً.',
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

            return $this->moduleApiResponse([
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
                $this->pushNotification->notifyPaidAppointment($appointment->fresh());
            } catch (\Throwable $e) {
                Log::warning('Push notification after payment failed.', [
                    'exception' => get_class($e),
                    'error' => mb_substr($e->getMessage(), 0, 300),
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

        return $this->moduleApiResponse([
            'status' => 'success',
            'transaction_id' => $result->transactionId,
        ], 200);
    }

    private function appendWebhookPayload(mixed $existingGatewayResponse, array $payload): array
    {
        $metadata = is_array($existingGatewayResponse) ? $existingGatewayResponse : [];
        $metadata['last_webhook'] = $payload;

        return $metadata;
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

        $rawHmac = $request->input('hmac') ?? $request->query('hmac') ?? $request->header('X-Paymob-HMAC');
        $hmac = is_string($rawHmac) ? trim($rawHmac) : null;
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

            return $this->moduleApiResponse(['message' => 'فشل التحقق من التوقيع الرقمي'], 403);
        }

        $result = $gateway->parseWebhookPayload($rawPayload);

        // Reconcile an in-flight platform billing refund if Paymob sends a signed refund/void event.
        $isRefund = $result->isRefundNotification();
        if ($gateway instanceof PaymobGateway && $result->hasValidPaymobIdentity()
            && ($isRefund || $result->isSettlementEligible())) {
            $location = app(\Modules\Payment\Services\PlatformBillingWebhookLocator::class)->resolve($gateway, $result);
            if ($location === null) {
                return $this->moduleApiResponse(['status' => 'billing_not_found', 'message' => 'تعذر التحقق من ربط معاملة Paymob بفاتورة واحدة.'], 422);
            }

            return app(\App\Services\Tenancy\TenantManager::class)->runForRequiredClinic(
                $location['clinic_id'],
                fn () => $this->processPlatformBillingWebhook($gateway, $result, $rawPayload, $ip, $location['billing_id'], $location['clinic_id'], $location['refund'] ?? null)
            );
        }

        return $this->processPlatformBillingWebhook($gateway, $result, $rawPayload, $ip);
    }

    /**
     * Read-only browser return handler for Paymob platform subscription payments.
     * Payment state is settled exclusively by the signed POST webhook.
     * Route: GET /api/v1/billing/paymob/response
     */
    public function handlePaymobPlatformResponse(Request $request): RedirectResponse
    {
        $gateway = $this->paymentManager->forPlatform('paymob');
        $query = $request->query();
        $rawHmac = $query['hmac'] ?? null;
        $hmac = is_string($rawHmac) ? trim($rawHmac) : null;

        if ($hmac !== null && $hmac !== '') {
            abort_unless($gateway->verifyWebhook($query, $hmac), 403);
        }

        $merchantOrderId = (string) ($query['merchant_order_id'] ?? '');
        $billingId = null;
        $clinicId = null;

        if (preg_match('/^billing:([1-9][0-9]*):([1-9][0-9]*)$/', $merchantOrderId, $match)) {
            $clinicId = (int) $match[1];
            $billingId = (int) $match[2];
        }

        $successParam = strtolower((string) ($query['success'] ?? ''));

        return redirect()->route('mobile.doctor-admin.subscription.payment-return', array_filter([
            'billing_id' => $billingId,
            'clinic_id' => $clinicId,
            'success' => in_array($successParam, ['true', '1'], true) ? '1' : '0',
            'order' => $query['order'] ?? null,
            'txn' => $query['id'] ?? null,
        ], fn ($v) => $v !== null));
    }

    private function processPlatformBillingWebhook(
        $gateway,
        \Modules\Payment\DTO\WebhookResult $result,
        array $rawPayload,
        ?string $ip,
        ?int $billingId = null,
        ?int $clinicId = null,
        ?\Modules\Payment\DTO\VerifiedPaymobRefund $verifiedRefund = null,
    ): JsonResponse {
        if ($result->isRefundNotification() && $result->hasValidPaymobIdentity() && $gateway instanceof PaymobGateway) {
            $activeCredentials = $gateway->resolveActiveCredentials();
            $expectedIntegrations = array_filter([
                (string) ($activeCredentials['integration_id_card'] ?? ''),
                (string) ($activeCredentials['integration_id_wallet'] ?? ''),
            ]);
            $platformConfig = PlatformPaymentGateway::where('gateway_name', 'paymob')->where('is_active', true)->first();

            if (! $activeCredentials['valid'] || ! $platformConfig || ! in_array((string) $result->integrationId, $expectedIntegrations, true)) {
                return $this->moduleApiResponse(['message' => 'تكامل Paymob لا يطابق حساب المنصة النشط.'], 403);
            }

            $billing = ClinicBilling::withoutGlobalScopes()->whereKey($billingId)->where('clinic_id', $clinicId)->first();
            if (! $billing) {
                return $this->moduleApiResponse(['message' => 'فاتورة الاشتراك غير موجودة.'], 422);
            }

            $refundOutcome = app(\Modules\Payment\Services\PlatformBillingRefundService::class)->settleFromPlatformWebhook(
                $billing,
                $result,
                $rawPayload,
                $billing->getConnectionName(),
                $verifiedRefund
            );

            PaymentWebhookLog::record(
                clinicId: $billing->clinic_id ? (int) $billing->clinic_id : null,
                gatewayName: 'paymob',
                eventType: 'SUBSCRIPTION_REFUND',
                status: $refundOutcome,
                transactionId: $result->transactionId,
                orderId: $result->gatewayOrderId,
                amount: $result->amount,
                currency: $result->currency,
                payload: $rawPayload,
                ipAddress: $ip
            );

            return $this->moduleApiResponse([
                'status' => $refundOutcome,
                'transaction_id' => $result->transactionId,
            ], in_array($refundOutcome, ['attempt_mismatch', 'currency_mismatch'], true) ? 422 : 200);
        }

        // Platform Idempotency check
        if (! $result->isSettlementEligible()) {
            PaymentWebhookLog::record(
                clinicId: null, gatewayName: 'paymob', eventType: 'SUBSCRIPTION_BILLING',
                status: 'ignored_non_settlement', transactionId: $result->transactionId,
                orderId: $result->gatewayOrderId, amount: $result->amount,
                currency: $result->currency, payload: $rawPayload,
                errorMessage: 'The callback is not a final captured settlement event.', ipAddress: $ip
            );

            return $this->moduleApiResponse(['status' => 'ignored_non_settlement'], 202);
        }

        if (! $result->hasValidPaymobIdentity() || ! $gateway instanceof PaymobGateway) {
            return $this->moduleApiResponse(['message' => 'بيانات إشعار الدفع غير مكتملة أو غير صالحة.'], 422);
        }

        $activeCredentials = $gateway->resolveActiveCredentials();
        $expectedIntegrations = array_filter([
            (string) ($activeCredentials['integration_id_card'] ?? ''),
            (string) ($activeCredentials['integration_id_wallet'] ?? ''),
        ]);
        $platformConfig = PlatformPaymentGateway::where('gateway_name', 'paymob')->where('is_active', true)->first();
        if (! $activeCredentials['valid'] || ! $platformConfig || ! in_array((string) $result->integrationId, $expectedIntegrations, true)) {
            PaymentWebhookLog::record(
                clinicId: null, gatewayName: 'paymob', eventType: 'SUBSCRIPTION_BILLING',
                status: 'integration_mismatch', transactionId: $result->transactionId,
                orderId: $result->gatewayOrderId, amount: $result->amount,
                currency: $result->currency, payload: $rawPayload,
                errorMessage: 'The callback integration does not match the active platform Paymob account.', ipAddress: $ip
            );

            return $this->moduleApiResponse(['message' => 'تكامل Paymob لا يطابق حساب المنصة النشط.'], 403);
        }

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

                return $this->moduleApiResponse(['status' => 'duplicate_ignored'], 200);
            }
        }

        if ($billingId === null || $clinicId === null) {
            return $this->moduleApiResponse(['message' => 'تعذر ربط إشعار الفاتورة بطلب محلي.'], 422);
        }

        $expectedCurrency = strtoupper((string) ($platformConfig->currency ?: 'EGP'));
        $processingStatus = app(\Modules\Payment\Services\PlatformBillingSettlementService::class)
            ->settle($clinicId, $billingId, $result, $expectedCurrency);

        if ($processingStatus !== 'processed') {
            $statusCode = match ($processingStatus) {
                'amount_mismatch', 'currency_mismatch', 'billing_not_found' => 422,
                'already_paid', 'billing_not_payable' => 409,
                'activation_pending' => 202,
                'duplicate_ignored' => 200,
                default => 500,
            };
            PaymentWebhookLog::record(
                clinicId: null,
                gatewayName: 'paymob',
                eventType: 'SUBSCRIPTION_BILLING',
                status: $processingStatus,
                transactionId: $result->transactionId,
                orderId: $result->gatewayOrderId,
                amount: $result->amount,
                currency: $result->currency,
                payload: $rawPayload,
                errorMessage: match ($processingStatus) {
                    'amount_mismatch' => 'The callback amount does not exactly match the platform billing amount.',
                    'currency_mismatch' => 'The callback currency does not match the platform gateway currency.',
                    'billing_not_found' => 'The platform callback is not linked to a local billing record.',
                    'already_paid' => 'The billing record was settled by a different transaction.',
                    'billing_not_payable' => 'The billing record is not in a payable state.',
                    'activation_pending' => 'Captured payment awaits central subscription activation.',
                    'duplicate_ignored' => 'The invoice was already captured by this transaction.',
                    default => 'Unable to settle the platform billing record.',
                },
                ipAddress: $ip
            );

            return $this->moduleApiResponse(['status' => $processingStatus], $statusCode);
        }

        PaymentWebhookLog::record(
            clinicId: null,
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

        return $this->moduleApiResponse(['status' => 'success'], 200);
    }
}
