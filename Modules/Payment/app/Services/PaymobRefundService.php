<?php

declare(strict_types=1);

namespace Modules\Payment\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Appointment\Models\Appointment;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Payment\Contracts\PaymentGatewayInterface;
use Modules\Payment\DTO\WebhookResult;
use Modules\Payment\Models\Payment;
use Modules\Payment\Models\PaymentRefundAttempt;
use Modules\Payment\Models\PaymentWebhookLog;

class PaymobRefundService
{
    public function __construct(
        protected PaymentManager $paymentManager
    ) {}

    /**
     * Execute a Paymob refund using a two-phase persistent attempt pattern:
     * 1) Lock and record a persistent attempt + transition payment to refund_verifying before calling Paymob.
     * 2) Call Paymob outside the database transaction.
     * 3) Settle confirmed success, restore on definitive failure, or keep verifying on unknown outcome.
     *
     * @return array{
     *   success: bool,
     *   status_code: int,
     *   outcome?: string,
     *   outcome_unknown?: bool,
     *   error_code?: string,
     *   message: string,
     *   attempt?: PaymentRefundAttempt,
     *   payment?: Payment,
     *   appointment?: Appointment|null,
     *   is_fully_refunded?: bool,
     *   refunded_amount?: float,
     *   refund_amount?: float,
     *   provider_refund_id?: string|null
     * }
     */
    public function executeRefund(
        int $paymentId,
        int $clinicId,
        ?float $amount,
        string $reason,
        string $contextType,
        ?Model $initiatedBy = null,
        ?string $collectedBy = null,
        ?string $connectionName = null,
        bool $requireAppointment = true,
        bool $allowDoctorFallback = false,
        ?\Closure $paymentQueryScope = null
    ): array {
        return app(\App\Services\Tenancy\TenantManager::class)->runForRequiredClinic($clinicId,
            fn () => $this->executeRefundInClinic($paymentId, $clinicId, $amount, $reason, $contextType, $initiatedBy,
                $collectedBy, $connectionName, $requireAppointment, $allowDoctorFallback, $paymentQueryScope)
        );
    }

    private function executeRefundInClinic(
        int $paymentId,
        int $clinicId,
        ?float $amount,
        string $reason,
        string $contextType,
        ?Model $initiatedBy,
        ?string $collectedBy,
        ?string $connectionName,
        bool $requireAppointment,
        bool $allowDoctorFallback,
        ?\Closure $paymentQueryScope
    ): array {
        $conn = $connectionName ?? (new Payment)->getConnectionName();

        $claim = DB::connection($conn)->transaction(function () use (
            $paymentId,
            $clinicId,
            $amount,
            $reason,
            $contextType,
            $initiatedBy,
            $collectedBy,
            $requireAppointment,
            $allowDoctorFallback,
            $paymentQueryScope
        ) {
            $query = Payment::withoutGlobalScopes()
                ->where('id', $paymentId)
                ->where(function ($q) use ($clinicId): void {
                    $q->where('clinic_id', $clinicId)
                        ->orWhere(function ($sub) use ($clinicId): void {
                            $sub->whereNull('clinic_id')
                                ->where(function ($sub2) use ($clinicId): void {
                                    $sub2->whereHas('appointment', fn ($aq) => $aq->where('clinic_id', $clinicId))
                                        ->orWhereHas('patient', fn ($pq) => $pq->where('clinic_id', $clinicId));
                                });
                        });
                });

            if ($paymentQueryScope !== null) {
                $paymentQueryScope($query);
            }

            /** @var Payment|null $payment */
            $payment = $query->lockForUpdate()->first();

            if (! $payment) {
                return [
                    'claimed' => false,
                    'result' => [
                        'success' => false,
                        'status_code' => 404,
                        'error_code' => 'not_found',
                        'message' => __('معاملة الدفع غير موجودة أو لا تخص هذه العيادة.'),
                    ],
                ];
            }

            if ($payment->status === PaymentStateMachine::STATUS_REFUNDED) {
                return [
                    'claimed' => false,
                    'result' => [
                        'success' => false,
                        'status_code' => 422,
                        'error_code' => 'already_refunded',
                        'message' => __('هذه المعاملة تم استردادها بالكامل مسبقاً.'),
                    ],
                ];
            }

            $hasUnsettledAttempt = PaymentRefundAttempt::withoutGlobalScopes()
                ->where('payment_id', $payment->id)
                ->whereIn('status', [
                    PaymentRefundAttempt::STATUS_PROCESSING,
                    PaymentRefundAttempt::STATUS_VERIFYING,
                ])
                ->exists();

            if ($payment->status === PaymentStateMachine::STATUS_REFUND_VERIFYING || $hasUnsettledAttempt) {
                return [
                    'claimed' => false,
                    'result' => [
                        'success' => false,
                        'status_code' => 409,
                        'outcome' => 'unknown',
                        'outcome_unknown' => true,
                        'error_code' => 'refund_verifying',
                        'message' => __('يوجد طلب استرداد قيد التحقق بالفعل لهذه المعاملة؛ لا يمكن إعادة الإرسال حتى حسم النتيجة.'),
                    ],
                ];
            }

            if (! in_array($payment->status, ['paid', 'completed', 'success', 'partially_refunded'], true)) {
                return [
                    'claimed' => false,
                    'result' => [
                        'success' => false,
                        'status_code' => 422,
                        'error_code' => 'invalid_status',
                        'message' => 'لا يمكن استرداد معاملة غير مكتملة الدفع (حالتها الحالية: '.$payment->status.').',
                        'current_status' => $payment->status,
                    ],
                ];
            }

            $currentRefunded = (float) ($payment->refunded_amount ?? 0);
            $maxRefundable = max(0.0, round((float) $payment->amount - $currentRefunded, 2));
            $refundAmount = $amount !== null ? round($amount, 2) : $maxRefundable;

            if ($refundAmount <= 0.0 || $refundAmount > $maxRefundable) {
                return [
                    'claimed' => false,
                    'result' => [
                        'success' => false,
                        'status_code' => 422,
                        'error_code' => 'exceeds_balance',
                        'message' => "المبلغ المطلوب ({$refundAmount}) يتجاوز المبلغ المتبقي القابل للاسترداد ({$maxRefundable}).",
                    ],
                ];
            }

            $gatewayName = strtolower((string) ($payment->gateway_name ?: 'paymob'));
            if ($gatewayName === 'cash') {
                return [
                    'claimed' => false,
                    'result' => [
                        'success' => false,
                        'status_code' => 422,
                        'error_code' => 'cash_gateway',
                        'message' => __('معاملة الدفع النقدي لا تُسترد عبر بوابة إلكترونية.'),
                    ],
                ];
            }

            if ($gatewayName !== 'paymob' || empty($payment->transaction_id)) {
                return [
                    'claimed' => false,
                    'result' => [
                        'success' => false,
                        'status_code' => 422,
                        'error_code' => 'no_verified_paymob_tx',
                        'message' => __('لا توجد معاملة Paymob صالحة للاسترداد.'),
                    ],
                ];
            }

            if ($payment->payment_method === 'paymob_cash') {
                return [
                    'claimed' => false,
                    'result' => [
                        'success' => false,
                        'status_code' => 422,
                        'error_code' => 'paymob_cash_manual',
                        'message' => __('قناة Paymob Cash/Kiosk لا تدعم الاسترداد الآلي.'),
                    ],
                ];
            }

            /** @var Appointment|null $appointment */
            $appointment = $payment->appointment_id
                ? Appointment::withoutGlobalScopes()
                    ->where('id', $payment->appointment_id)
                    ->where('clinic_id', $clinicId)
                    ->lockForUpdate()
                    ->first()
                : null;

            if ($requireAppointment && ! $appointment) {
                return [
                    'claimed' => false,
                    'result' => [
                        'success' => false,
                        'status_code' => 422,
                        'error_code' => 'missing_appointment',
                        'message' => __('تعذر مطابقة الموعد المرتبط بمعاملة الدفع.'),
                    ],
                ];
            }

            try {
                $gateway = $this->resolveGatewayForRefund($payment, $appointment, $clinicId, $allowDoctorFallback);
            } catch (\InvalidArgumentException $exception) {
                return [
                    'claimed' => false,
                    'result' => [
                        'success' => false,
                        'status_code' => 422,
                        'error_code' => 'doctor_credentials_mismatch',
                        'message' => $exception->getMessage(),
                    ],
                ];
            }

            $attempt = PaymentRefundAttempt::withoutGlobalScopes()->create([
                'clinic_id' => $payment->clinic_id ?? $clinicId,
                'payment_id' => $payment->id,
                'appointment_id' => $appointment?->id ?? $payment->appointment_id,
                'gateway_name' => 'paymob',
                'original_transaction_id' => (string) $payment->transaction_id,
                'idempotency_key' => (string) Str::uuid(),
                'amount' => $refundAmount,
                'currency' => strtoupper((string) ($payment->currency ?: 'EGP')),
                'reason' => mb_substr($reason, 0, 500),
                'prior_payment_status' => $payment->status,
                'prior_refunded_amount' => $currentRefunded,
                'status' => PaymentRefundAttempt::STATUS_PROCESSING,
                'doctor_gateway_id' => $payment->doctor_gateway_id,
                'credential_generation' => $payment->credential_generation,
                'attempt_integration_id' => $payment->attempt_integration_id,
                'context_type' => $contextType,
                'initiated_by_type' => $initiatedBy ? get_class($initiatedBy) : null,
                'initiated_by_id' => $initiatedBy?->getKey(),
                'collected_by' => $collectedBy,
                'requested_at' => now(),
            ]);

            $payment->update([
                'status' => PaymentStateMachine::STATUS_REFUND_VERIFYING,
            ]);

            return [
                'claimed' => true,
                'attempt' => $attempt,
                'gateway' => $gateway,
            ];
        });

        if (! ($claim['claimed'] ?? false)) {
            return $claim['result'];
        }

        /** @var PaymentRefundAttempt $attempt */
        $attempt = $claim['attempt'];
        /** @var PaymentGatewayInterface $gateway */
        $gateway = $claim['gateway'];

        try {
            $gatewayResult = $gateway->refundPayment(
                (string) $attempt->original_transaction_id,
                (float) $attempt->amount,
                $attempt->reason
            );
        } catch (\Throwable $exception) {
            Log::error('Paymob refund gateway call threw unexpected exception.', [
                'attempt_id' => $attempt->id,
                'payment_id' => $attempt->payment_id,
                'exception' => get_class($exception),
            ]);

            $gatewayResult = [
                'success' => false,
                'outcome' => 'unknown',
                'outcome_unknown' => true,
                'message' => __('تعذر تأكيد نتيجة الاسترداد لدى Paymob؛ العملية قيد التحقق ولا يُعاد إرسالها.'),
            ];
        }

        $outcome = $gatewayResult['outcome'] ?? (($gatewayResult['success'] ?? false) ? 'succeeded' : 'failed');
        $isUnknown = ($gatewayResult['outcome_unknown'] ?? false) || $outcome === 'unknown';
        $rawResponse = is_array($gatewayResult['raw'] ?? null) ? $gatewayResult['raw'] : [];
        $providerRefundId = isset($gatewayResult['provider_refund_id']) && is_string($gatewayResult['provider_refund_id'])
            ? $gatewayResult['provider_refund_id']
            : (isset($gatewayResult['transaction_id']) && (string) $gatewayResult['transaction_id'] !== (string) $attempt->original_transaction_id
                ? (string) $gatewayResult['transaction_id']
                : null);

        try {
            return DB::connection($conn)->transaction(function () use (
                $attempt,
                $outcome,
                $isUnknown,
                $gatewayResult,
                $rawResponse,
                $providerRefundId,
                $conn
            ) {
                /** @var PaymentRefundAttempt $lockedAttempt */
                $lockedAttempt = PaymentRefundAttempt::withoutGlobalScopes()
                    ->whereKey($attempt->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                /** @var Payment $lockedPayment */
                $lockedPayment = Payment::withoutGlobalScopes()
                    ->whereKey($lockedAttempt->payment_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                /** @var Appointment|null $lockedAppointment */
                $lockedAppointment = $lockedAttempt->appointment_id
                    ? Appointment::withoutGlobalScopes()
                        ->whereKey($lockedAttempt->appointment_id)
                        ->where('clinic_id', $lockedAttempt->clinic_id)
                        ->lockForUpdate()
                        ->first()
                    : null;

                if ($lockedAttempt->original_transaction_id !== (string) $lockedPayment->transaction_id) {
                    $lockedAttempt->update([
                        'status' => PaymentRefundAttempt::STATUS_VERIFYING,
                        'error_message' => 'Original transaction mismatch detected during settlement.',
                        'last_checked_at' => now(),
                    ]);

                    return [
                        'success' => false,
                        'status_code' => 409,
                        'outcome' => 'unknown',
                        'outcome_unknown' => true,
                        'error_code' => 'transaction_mismatch',
                        'message' => __('تعذر مطابقة المعاملة الأصلية؛ محاولة الاسترداد قيد التحقق.'),
                        'attempt' => $lockedAttempt,
                    ];
                }

                if ($lockedAttempt->status === PaymentRefundAttempt::STATUS_SUCCEEDED) {
                    return [
                        'success' => true,
                        'status_code' => 200,
                        'outcome' => 'succeeded',
                        'outcome_unknown' => false,
                        'message' => __('تم تأكيد الاسترداد مسبقاً.'),
                        'attempt' => $lockedAttempt,
                        'payment' => $lockedPayment,
                        'appointment' => $lockedAppointment,
                        'is_fully_refunded' => $lockedPayment->status === PaymentStateMachine::STATUS_REFUNDED,
                        'refunded_amount' => (float) $lockedPayment->refunded_amount,
                        'refund_amount' => (float) $lockedAttempt->amount,
                        'provider_refund_id' => $lockedAttempt->provider_refund_id,
                    ];
                }

                if ($outcome === 'succeeded' && ($gatewayResult['success'] ?? false)) {
                    return $this->settleConfirmedAttempt(
                        $lockedAttempt,
                        $lockedPayment,
                        $lockedAppointment,
                        $providerRefundId,
                        $rawResponse,
                        $conn
                    );
                }

                if (! $isUnknown && $outcome === 'failed') {
                    $lockedAttempt->update([
                        'status' => PaymentRefundAttempt::STATUS_FAILED,
                        'error_message' => mb_substr((string) ($gatewayResult['message'] ?? 'Provider rejected refund.'), 0, 500),
                        'provider_response' => $rawResponse !== [] ? PaymentWebhookLog::sanitizePayload($rawResponse) : null,
                        'resolved_at' => now(),
                    ]);

                    if ($lockedPayment->status === PaymentStateMachine::STATUS_REFUND_VERIFYING) {
                        $lockedPayment->update([
                            'status' => $lockedAttempt->prior_payment_status,
                        ]);
                    }

                    return [
                        'success' => false,
                        'status_code' => 422,
                        'outcome' => 'failed',
                        'outcome_unknown' => false,
                        'error_code' => 'paymob_refund_rejected',
                        'message' => $gatewayResult['message'] ?? 'رفضت بوابة Paymob طلب الاسترداد.',
                        'attempt' => $lockedAttempt,
                        'payment' => $lockedPayment,
                    ];
                }

                $lockedAttempt->update([
                    'status' => PaymentRefundAttempt::STATUS_VERIFYING,
                    'error_message' => mb_substr((string) ($gatewayResult['message'] ?? 'Refund outcome unknown.'), 0, 500),
                    'provider_response' => $rawResponse !== [] ? PaymentWebhookLog::sanitizePayload($rawResponse) : null,
                ]);

                return [
                    'success' => false,
                    'status_code' => 409,
                    'outcome' => 'unknown',
                    'outcome_unknown' => true,
                    'error_code' => 'paymob_refund_unconfirmed',
                    'message' => $gatewayResult['message'] ?? 'تعذر تأكيد نتيجة الاسترداد لدى Paymob؛ العملية قيد التحقق ولا يُعاد إرسالها.',
                    'attempt' => $lockedAttempt,
                    'payment' => $lockedPayment,
                ];
            });
        } catch (\Throwable $persistException) {
            Log::critical('Failed to persist Paymob refund outcome locally; payment remains locked in refund_verifying.', [
                'attempt_id' => $attempt->id,
                'payment_id' => $attempt->payment_id,
                'exception' => get_class($persistException),
            ]);

            return [
                'success' => false,
                'status_code' => 409,
                'outcome' => 'unknown',
                'outcome_unknown' => true,
                'error_code' => 'paymob_refund_unconfirmed',
                'message' => __('تم إرسال طلب الاسترداد لبوابة الدفع وتعذر حفظ النتيجة محلياً؛ العملية قيد التحقق ولن يُعاد إرسالها.'),
                'attempt' => $attempt,
            ];
        }
    }

    /**
     * Settle an in-flight refund attempt from a verified Paymob webhook payload.
     */
    public function settleFromWebhook(
        Payment $payment,
        ?Appointment $appointment,
        WebhookResult $result,
        array $rawPayload,
        ?string $connectionName = null
    ): string {
        if ($payment->status !== PaymentStateMachine::STATUS_REFUND_VERIFYING) {
            return 'not_verifying';
        }

        if (! $result->isRefundNotification()) {
            return 'not_refund_event';
        }

        try {
            $gateway = $this->resolveGatewayForRefund($payment, $appointment, (int) $payment->clinic_id, true);
            $notification = $gateway instanceof \Modules\Payment\Gateways\PaymobGateway
                ? \Modules\Payment\DTO\VerifiedPaymobRefund::inquire($gateway, $result)
                : null;
        } catch (\Throwable $exception) {
            Log::warning('Unable to verify a refund callback.', ['exception' => get_class($exception)]);
            $notification = null;
        }
        if ($notification === null) {
            return 'awaiting_refund_inquiry';
        }
        $result = $notification->event;
        $parentTxId = $notification->data['parent_transaction'] ?? null;
        if (is_array($parentTxId)) {
            $parentTxId = $parentTxId['id'] ?? null;
        }
        $matchesOriginalTx = $result->transactionId === (string) $payment->transaction_id
            || ((is_string($parentTxId) || is_int($parentTxId)) && (string) $parentTxId === (string) $payment->transaction_id);

        if (! $matchesOriginalTx || strtoupper((string) $payment->currency) !== strtoupper($result->currency)) {
            return 'attempt_mismatch';
        }

        $conn = $connectionName ?? $payment->getConnectionName();

        return DB::connection($conn)->transaction(function () use ($payment, $appointment, $result, $notification, $conn) {
            $lockedPayment = Payment::withoutGlobalScopes()
                ->whereKey($payment->id)
                ->where('clinic_id', $payment->clinic_id)
                ->lockForUpdate()
                ->first();

            if (! $lockedPayment || $lockedPayment->status !== PaymentStateMachine::STATUS_REFUND_VERIFYING) {
                return 'already_resolved';
            }

            $attempt = PaymentRefundAttempt::withoutGlobalScopes()
                ->where('payment_id', $lockedPayment->id)
                ->where('original_transaction_id', (string) $lockedPayment->transaction_id)
                ->whereIn('status', [
                    PaymentRefundAttempt::STATUS_PROCESSING,
                    PaymentRefundAttempt::STATUS_VERIFYING,
                ])
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $attempt) {
                return 'no_active_attempt';
            }

            if (! RefundEvidence::matchesVerified($attempt, $notification)) {
                return 'attempt_mismatch';
            }

            $lockedAppointment = $appointment
                ? Appointment::withoutGlobalScopes()
                    ->whereKey($appointment->id)
                    ->where('clinic_id', $lockedPayment->clinic_id)
                    ->lockForUpdate()
                    ->first()
                : null;

            $providerRefundId = $result->transactionId && $result->transactionId !== (string) $lockedPayment->transaction_id
                ? $result->transactionId
                : null;

            $this->settleConfirmedAttempt(
                $attempt,
                $lockedPayment,
                $lockedAppointment,
                $providerRefundId,
                $notification->data,
                $conn
            );

            return 'refund_reconciled';
        });
    }

    /**
     * Reconcile a single unsettled refund attempt against Paymob's transaction inquiry API.
     *
     * @return string 'reconciled_succeeded' | 'reconciled_failed' | 'still_verifying' | 'skipped'
     */
    public function reconcileAttempt(
        PaymentRefundAttempt $attempt,
        ?string $connectionName = null,
        int $graceMinutes = 10
    ): string {
        $conn = $connectionName ?? $attempt->getConnectionName();

        $payment = Payment::withoutGlobalScopes()
            ->whereKey($attempt->payment_id)
            ->first();

        if (! $payment || (string) $payment->transaction_id !== (string) $attempt->original_transaction_id) {
            return 'skipped';
        }

        $appointment = $attempt->appointment_id
            ? Appointment::withoutGlobalScopes()
                ->whereKey($attempt->appointment_id)
                ->where('clinic_id', $attempt->clinic_id)
                ->first()
            : null;

        try {
            $gateway = $this->resolveGatewayForRefund($payment, $appointment, (int) $attempt->clinic_id, true);
        } catch (\Throwable $e) {
            Log::warning('Unable to resolve gateway for refund reconciliation.', [
                'attempt_id' => $attempt->id,
                'exception' => get_class($e),
            ]);

            return 'skipped';
        }

        $inquiry = $gateway->inquireTransaction((string) $attempt->original_transaction_id);
        if (! is_array($inquiry)) {
            $attempt->update(['last_checked_at' => now()]);

            return 'still_verifying';
        }

        $data = $inquiry['obj'] ?? $inquiry;
        if (! is_array($data)) {
            $attempt->update(['last_checked_at' => now()]);

            return 'still_verifying';
        }

        // Bind inquiry result strictly to the intended transaction.
        $inquiryTxId = trim((string) ($data['id'] ?? ''));
        if ($inquiryTxId !== (string) $attempt->original_transaction_id) {
            return 'skipped';
        }

        $orderData = $data['order'] ?? null;
        $inquiryOrderId = trim((string) (is_array($orderData) ? ($orderData['id'] ?? '') : ($orderData ?? '')));
        if (! empty($payment->paymob_order_id) && $inquiryOrderId !== '' && $inquiryOrderId !== (string) $payment->paymob_order_id) {
            return 'skipped';
        }

        $inquiryCurrency = strtoupper(trim((string) ($data['currency'] ?? '')));
        if ($inquiryCurrency !== strtoupper((string) $payment->currency)) {
            return 'skipped';
        }

        $inquiryIntegrationId = trim((string) ($data['integration_id'] ?? ''));
        if (! empty($attempt->attempt_integration_id) && $inquiryIntegrationId !== ''
            && ! hash_equals((string) $attempt->attempt_integration_id, $inquiryIntegrationId)) {
            return 'skipped';
        }

        $confirmedRefunded = RefundEvidence::refundedTotalMatches($attempt, $data['refunded_amount_cents'] ?? null);

        if ($confirmedRefunded) {
            DB::connection($conn)->transaction(function () use ($attempt, $inquiry, $conn): void {
                $lockedAttempt = PaymentRefundAttempt::withoutGlobalScopes()
                    ->whereKey($attempt->id)
                    ->lockForUpdate()
                    ->first();
                $lockedPayment = $lockedAttempt
                    ? Payment::withoutGlobalScopes()->whereKey($lockedAttempt->payment_id)->lockForUpdate()->first()
                    : null;

                if (! $lockedAttempt || ! $lockedPayment || ! $lockedAttempt->isUnsettled()) {
                    return;
                }

                $lockedAppointment = $lockedAttempt->appointment_id
                    ? Appointment::withoutGlobalScopes()
                        ->whereKey($lockedAttempt->appointment_id)
                        ->where('clinic_id', $lockedAttempt->clinic_id)
                        ->lockForUpdate()
                        ->first()
                    : null;

                $this->settleConfirmedAttempt(
                    $lockedAttempt,
                    $lockedPayment,
                    $lockedAppointment,
                    null,
                    $inquiry,
                    $conn
                );
            });

            return 'reconciled_succeeded';
        }

        // An unchanged original transaction cannot prove a delayed refund failed.
        // Keep the claim until positive evidence arrives; never resend on a timer.
        $attempt->update([
            'status' => PaymentRefundAttempt::STATUS_VERIFYING,
            'last_checked_at' => now(),
        ]);

        return 'still_verifying';
    }

    /**
     * @return array{
     *   success: bool,
     *   status_code: int,
     *   outcome: string,
     *   outcome_unknown: bool,
     *   message: string,
     *   attempt: PaymentRefundAttempt,
     *   payment: Payment,
     *   appointment: Appointment|null,
     *   is_fully_refunded: bool,
     *   refunded_amount: float,
     *   refund_amount: float,
     *   provider_refund_id: string|null
     * }
     */
    private function settleConfirmedAttempt(
        PaymentRefundAttempt $attempt,
        Payment $payment,
        ?Appointment $appointment,
        ?string $providerRefundId,
        array $rawResponse,
        ?string $conn
    ): array {
        $refundAmount = (float) $attempt->amount;
        $newRefundedTotal = min(
            (float) $payment->amount,
            round((float) $attempt->prior_refunded_amount + $refundAmount, 2)
        );
        $isFullyRefunded = $newRefundedTotal >= ((float) $payment->amount - 0.01);

        $sanitized = $rawResponse !== [] ? PaymentWebhookLog::sanitizePayload($rawResponse) : null;

        $attempt->update([
            'status' => PaymentRefundAttempt::STATUS_SUCCEEDED,
            'provider_refund_id' => $providerRefundId ?? $attempt->provider_refund_id,
            'provider_response' => $sanitized ?? $attempt->provider_response,
            'last_checked_at' => now(),
            'resolved_at' => now(),
        ]);

        $gatewayResponse = is_array($payment->gateway_response) ? $payment->gateway_response : [];
        if ($attempt->context_type === 'reschedule_price_diff') {
            unset($gatewayResponse['pending_price_difference_refund']);
        }
        $refundRefs = is_array($gatewayResponse['refund_references'] ?? null)
            ? $gatewayResponse['refund_references']
            : [];
        $refundRefs[] = [
            'attempt_id' => $attempt->id,
            'idempotency_key' => $attempt->idempotency_key,
            'provider_refund_id' => $attempt->provider_refund_id,
            'amount' => $refundAmount,
            'settled_at' => now()->toIso8601String(),
        ];
        $gatewayResponse['refund_references'] = $refundRefs;
        if ($attempt->provider_refund_id !== null) {
            $gatewayResponse['last_refund_reference'] = $attempt->provider_refund_id;
        }

        $paymentUpdate = [
            'status' => $isFullyRefunded ? PaymentStateMachine::STATUS_REFUNDED : PaymentStateMachine::STATUS_PARTIALLY_REFUNDED,
            'refunded_amount' => $newRefundedTotal,
            'refund_reason' => $attempt->reason,
            'refund_type' => $isFullyRefunded ? 'full' : 'partial',
            'refunded_at' => now(),
            'gateway_response' => $gatewayResponse,
        ];
        if ($attempt->collected_by !== null && ctype_digit(trim((string) $attempt->collected_by))) {
            $paymentUpdate['collected_by'] = (int) trim((string) $attempt->collected_by);
        } elseif ($attempt->initiated_by_id !== null) {
            $paymentUpdate['collected_by'] = (int) $attempt->initiated_by_id;
        }
        $payment->update($paymentUpdate);

        if ($appointment) {
            $this->settleAppointmentForContext($attempt, $appointment, $refundAmount, $isFullyRefunded, $conn);
        }

        return [
            'success' => true,
            'status_code' => 200,
            'outcome' => 'succeeded',
            'outcome_unknown' => false,
            'message' => __('تم استرداد المبلغ بنجاح.'),
            'attempt' => $attempt,
            'payment' => $payment,
            'appointment' => $appointment,
            'is_fully_refunded' => $isFullyRefunded,
            'refunded_amount' => $newRefundedTotal,
            'refund_amount' => $refundAmount,
            'provider_refund_id' => $attempt->provider_refund_id,
        ];
    }

    private function settleAppointmentForContext(
        PaymentRefundAttempt $attempt,
        Appointment $appointment,
        float $refundAmount,
        bool $isFullyRefunded,
        ?string $conn
    ): void {
        if ($attempt->context_type === 'admin_refund') {
            $appointment->update([
                'payment_status' => $isFullyRefunded ? 'refunded' : 'partial_paid',
                'paid_amount' => max(0.0, round((float) $appointment->paid_amount - $refundAmount, 2)),
                'remaining_amount' => round((float) $appointment->remaining_amount + $refundAmount, 2),
                'status' => $isFullyRefunded && $appointment->status !== 'completed' ? 'cancelled' : $appointment->status,
            ]);

            if ($isFullyRefunded && Schema::connection($conn)->hasTable('patient_disputes')) {
                DB::connection($conn)->table('patient_disputes')
                    ->where('appointment_id', $appointment->id)
                    ->where('status', '!=', 'resolved')
                    ->update([
                        'status' => 'resolved',
                        'admin_notes' => __('admin.messages.paymob_refund_notes'),
                        'resolved_at' => now(),
                        'resolved_by' => $attempt->initiated_by_id,
                    ]);
            }

            return;
        }

        if ($attempt->context_type === 'doctor_admin_refund') {
            $newPaidAmount = max(0.0, round((float) ($appointment->paid_amount ?? $attempt->amount) - $refundAmount, 2));
            $appointment->update([
                'payment_status' => $isFullyRefunded ? 'refunded' : 'partial_paid',
                'paid_amount' => $newPaidAmount,
                'status' => $appointment->status === 'completed' ? $appointment->status : 'cancelled',
                'rejection_reason' => $appointment->status === 'completed'
                    ? $appointment->rejection_reason
                    : ($attempt->reason ?: 'تم استرداد المبلغ وإلغاء الحجز.'),
            ]);

            if (Schema::connection($conn)->hasTable('patient_disputes')) {
                DB::connection($conn)->table('patient_disputes')
                    ->where('appointment_id', $appointment->id)
                    ->where('status', '!=', 'resolved')
                    ->update([
                        'status' => 'resolved',
                        'admin_notes' => "تم قبول شكوى المريض واسترداد المبلغ ({$refundAmount} ج.م) لحسابه على Paymob بنجاح.",
                        'resolved_at' => now(),
                        'resolved_by' => $attempt->initiated_by_id,
                    ]);
            }

            return;
        }

        if ($attempt->context_type === 'reschedule_price_diff') {
            // The reschedule flow already lowered paid_amount to the new service
            // price before issuing this refund. Subtracting the refunded
            // difference again would corrupt the appointment's financial record
            // and under-refund the patient on any later cancellation.
            $appointment->update([
                'payment_status' => 'paid',
                'remaining_amount' => 0,
            ]);
        }

        if (in_array($attempt->context_type, ['appointment_refund', 'appointment_cancel_reject'], true)) {
            // These contexts settle asynchronously (unknown outcome earlier,
            // confirmed later via webhook/reconcile). Mirror the synchronous
            // refund flow so the appointment never stays "paid" after the
            // money actually returned to the patient.
            $appointment->update([
                'payment_status' => $isFullyRefunded ? 'refunded' : 'partial_paid',
                'paid_amount' => max(0.0, round((float) $appointment->paid_amount - $refundAmount, 2)),
                'remaining_amount' => round((float) $appointment->remaining_amount + $refundAmount, 2),
                'status' => $isFullyRefunded
                    && $attempt->context_type === 'appointment_refund'
                    && ! in_array($appointment->status, ['completed'], true)
                        ? 'cancelled'
                        : $appointment->status,
            ]);
        }
    }

    private function resolveGatewayForRefund(
        Payment $payment,
        ?Appointment $appointment,
        int $clinicId,
        bool $allowDoctorFallback
    ): PaymentGatewayInterface {
        if ($appointment && ! empty($payment->doctor_gateway_id)) {
            return $this->paymentManager->forCapturedDoctorPayment($payment, $appointment);
        }

        if ($allowDoctorFallback && $appointment && ! empty($appointment->clinic_staff_id)) {
            $doctor = ClinicStaff::withoutGlobalScopes()
                ->whereKey($appointment->clinic_staff_id)
                ->where('clinic_id', $clinicId)
                ->where('staff_type', 'doctor')
                ->first();

            if ($doctor) {
                return $this->paymentManager->forDoctor($doctor, 'paymob');
            }
        }

        throw new \InvalidArgumentException(__('بيانات حساب الدفع الأصلي غير مكتملة؛ لا يمكن تنفيذ الاسترداد بأمان.'));
    }

    private function parseBool(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if ($value === 1 || $value === '1') {
            return true;
        }
        if ($value === 0 || $value === '0') {
            return false;
        }
        if (is_string($value)) {
            return match (strtolower(trim($value))) {
                'true' => true,
                'false' => false,
                default => null,
            };
        }

        return null;
    }
}
