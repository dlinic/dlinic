<?php

declare(strict_types=1);

namespace Modules\Payment\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Payment\DTO\WebhookResult;
use Modules\Payment\Gateways\PaymobGateway;
use Modules\Payment\Models\ClinicBilling;
use Modules\Payment\Models\ClinicBillingRefundAttempt;
use Modules\Payment\Models\PaymentWebhookLog;
use Modules\Payment\Models\PlatformPaymentGateway;

class PlatformBillingRefundService
{
    public function __construct(
        protected PaymentManager $paymentManager
    ) {}

    /**
     * Execute a platform-to-clinic Paymob refund for a ClinicBilling invoice using
     * a persistent pre-send attempt record and refund_verifying lock.
     *
     * @return array{
     *   success: bool,
     *   status_code: int,
     *   outcome?: string,
     *   outcome_unknown?: bool,
     *   error_code?: string,
     *   message: string,
     *   attempt?: ClinicBillingRefundAttempt,
     *   billing?: ClinicBilling,
     *   is_fully_refunded?: bool,
     *   refunded_amount?: float,
     *   refund_amount?: float,
     *   provider_refund_id?: string|null
     * }
     */
    public function executeRefund(
        int $billingId,
        int $clinicId,
        ?float $amount,
        string $reason,
        ?User $initiatedBy = null,
        ?string $connectionName = null
    ): array {
        return app(\App\Services\Tenancy\TenantManager::class)->runForRequiredClinic($clinicId,
            fn () => $this->executeRefundInClinic($billingId, $clinicId, $amount, $reason, $initiatedBy, $connectionName)
        );
    }

    private function executeRefundInClinic(
        int $billingId,
        int $clinicId,
        ?float $amount,
        string $reason,
        ?User $initiatedBy,
        ?string $connectionName
    ): array {
        $conn = $connectionName ?? (new ClinicBilling())->getConnectionName();

        $claim = DB::connection($conn)->transaction(function () use (
            $billingId,
            $clinicId,
            $amount,
            $reason,
            $initiatedBy
        ) {
            /** @var ClinicBilling|null $billing */
            $billing = ClinicBilling::withoutGlobalScopes()
                ->whereKey($billingId)
                ->where('clinic_id', $clinicId)
                ->lockForUpdate()
                ->first();

            if (! $billing) {
                return [
                    'claimed' => false,
                    'result' => [
                        'success' => false,
                        'status_code' => 404,
                        'error_code' => 'not_found',
                        'message' => __('فاتورة الاشتراك غير موجودة أو لا تخص هذه العيادة.'),
                    ],
                ];
            }

            if ($billing->payment_status === PaymentStateMachine::STATUS_REFUNDED) {
                return [
                    'claimed' => false,
                    'result' => [
                        'success' => false,
                        'status_code' => 422,
                        'error_code' => 'already_refunded',
                        'message' => __('هذه الفاتورة تم استردادها بالكامل مسبقاً.'),
                    ],
                ];
            }

            $hasUnsettledAttempt = ClinicBillingRefundAttempt::withoutGlobalScopes()
                ->where('clinic_billing_id', $billing->id)
                ->whereIn('status', [
                    ClinicBillingRefundAttempt::STATUS_PROCESSING,
                    ClinicBillingRefundAttempt::STATUS_VERIFYING,
                ])
                ->exists();

            if ($billing->payment_status === PaymentStateMachine::STATUS_REFUND_VERIFYING || $hasUnsettledAttempt) {
                return [
                    'claimed' => false,
                    'result' => [
                        'success' => false,
                        'status_code' => 409,
                        'outcome' => 'unknown',
                        'outcome_unknown' => true,
                        'error_code' => 'refund_verifying',
                        'message' => __('يوجد طلب استرداد قيد التحقق بالفعل لهذه الفاتورة؛ لا يمكن إعادة الإرسال حتى حسم النتيجة.'),
                    ],
                ];
            }

            if (! in_array($billing->payment_status, ['paid', 'partially_refunded'], true)) {
                return [
                    'claimed' => false,
                    'result' => [
                        'success' => false,
                        'status_code' => 422,
                        'error_code' => 'invalid_status',
                        'message' => 'لا يمكن استرداد فاتورة غير مسددة (حالتها الحالية: '.$billing->payment_status.').',
                    ],
                ];
            }

            $billableTotal = $this->resolveBillableTotal($billing);
            $currentRefunded = (float) ($billing->refunded_amount ?? 0);
            $maxRefundable = max(0.0, round($billableTotal - $currentRefunded, 2));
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

            $originalTxId = trim((string) ($billing->paymob_transaction_id ?? ''));
            if ($originalTxId === '') {
                return [
                    'claimed' => false,
                    'result' => [
                        'success' => false,
                        'status_code' => 422,
                        'error_code' => 'no_verified_paymob_tx',
                        'message' => __('لا توجد معاملة Paymob موثقة مرتبطة بهذه الفاتورة للاسترداد الآلي.'),
                    ],
                ];
            }

            $platformConfig = PlatformPaymentGateway::where('gateway_name', 'paymob')
                ->where('is_active', true)
                ->first();
            $gateway = $this->paymentManager->forPlatform('paymob');

            if (! $platformConfig || ! $gateway instanceof PaymobGateway || ! ($gateway->resolveActiveCredentials()['valid'] ?? false)) {
                return [
                    'claimed' => false,
                    'result' => [
                        'success' => false,
                        'status_code' => 422,
                        'error_code' => 'platform_gateway_unavailable',
                        'message' => __('بوابة Paymob الخاصة بالمنصة غير مفعلة أو غير مكتملة الإعداد.'),
                    ],
                ];
            }

            $currency = strtoupper((string) ($platformConfig->currency ?: 'EGP'));

            $attempt = ClinicBillingRefundAttempt::withoutGlobalScopes()->create([
                'clinic_id' => $billing->clinic_id,
                'clinic_billing_id' => $billing->id,
                'gateway_name' => 'paymob',
                'original_transaction_id' => $originalTxId,
                'idempotency_key' => (string) Str::uuid(),
                'amount' => $refundAmount,
                'currency' => $currency,
                'reason' => mb_substr($reason, 0, 500),
                'prior_payment_status' => $billing->payment_status,
                'prior_refunded_amount' => $currentRefunded,
                'status' => ClinicBillingRefundAttempt::STATUS_PROCESSING,
                'platform_gateway_id' => $platformConfig->id,
                'initiated_by_id' => $initiatedBy?->getKey(),
                'requested_at' => now(),
            ]);

            $billing->update([
                'payment_status' => PaymentStateMachine::STATUS_REFUND_VERIFYING,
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

        /** @var ClinicBillingRefundAttempt $attempt */
        $attempt = $claim['attempt'];
        /** @var PaymobGateway $gateway */
        $gateway = $claim['gateway'];

        try {
            $gatewayResult = $gateway->refundPayment(
                (string) $attempt->original_transaction_id,
                (float) $attempt->amount,
                $attempt->reason
            );
        } catch (\Throwable $exception) {
            Log::error('Platform Paymob refund gateway call threw unexpected exception.', [
                'attempt_id' => $attempt->id,
                'clinic_billing_id' => $attempt->clinic_billing_id,
                'exception' => get_class($exception),
            ]);

            $gatewayResult = [
                'success' => false,
                'outcome' => 'unknown',
                'outcome_unknown' => true,
                'message' => __('تعذر تأكيد نتيجة استرداد الفاتورة لدى Paymob؛ العملية قيد التحقق ولا يُعاد إرسالها.'),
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
                $providerRefundId
            ) {
                /** @var ClinicBillingRefundAttempt $lockedAttempt */
                $lockedAttempt = ClinicBillingRefundAttempt::withoutGlobalScopes()
                    ->whereKey($attempt->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                /** @var ClinicBilling $lockedBilling */
                $lockedBilling = ClinicBilling::withoutGlobalScopes()
                    ->whereKey($lockedAttempt->clinic_billing_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedAttempt->original_transaction_id !== (string) $lockedBilling->paymob_transaction_id) {
                    $lockedAttempt->update([
                        'status' => ClinicBillingRefundAttempt::STATUS_VERIFYING,
                        'error_message' => 'Original billing transaction mismatch during settlement.',
                        'last_checked_at' => now(),
                    ]);

                    return [
                        'success' => false,
                        'status_code' => 409,
                        'outcome' => 'unknown',
                        'outcome_unknown' => true,
                        'error_code' => 'transaction_mismatch',
                        'message' => __('تعذر مطابقة المعاملة الأصلية للفاتورة؛ محاولة الاسترداد قيد التحقق.'),
                        'attempt' => $lockedAttempt,
                    ];
                }

                if ($lockedAttempt->status === ClinicBillingRefundAttempt::STATUS_SUCCEEDED) {
                    return [
                        'success' => true,
                        'status_code' => 200,
                        'outcome' => 'succeeded',
                        'outcome_unknown' => false,
                        'message' => __('تم تأكيد استرداد الفاتورة مسبقاً.'),
                        'attempt' => $lockedAttempt,
                        'billing' => $lockedBilling,
                        'is_fully_refunded' => $lockedBilling->payment_status === PaymentStateMachine::STATUS_REFUNDED,
                        'refunded_amount' => (float) $lockedBilling->refunded_amount,
                        'refund_amount' => (float) $lockedAttempt->amount,
                        'provider_refund_id' => $lockedAttempt->provider_refund_id,
                    ];
                }

                if ($outcome === 'succeeded' && ($gatewayResult['success'] ?? false)) {
                    return $this->settleConfirmedAttempt(
                        $lockedAttempt,
                        $lockedBilling,
                        $providerRefundId,
                        $rawResponse
                    );
                }

                if (! $isUnknown && $outcome === 'failed') {
                    $lockedAttempt->update([
                        'status' => ClinicBillingRefundAttempt::STATUS_FAILED,
                        'error_message' => mb_substr((string) ($gatewayResult['message'] ?? 'Provider rejected refund.'), 0, 500),
                        'provider_response' => $rawResponse !== [] ? PaymentWebhookLog::sanitizePayload($rawResponse) : null,
                        'resolved_at' => now(),
                    ]);

                    if ($lockedBilling->payment_status === PaymentStateMachine::STATUS_REFUND_VERIFYING) {
                        $lockedBilling->update([
                            'payment_status' => $lockedAttempt->prior_payment_status,
                        ]);
                    }

                    return [
                        'success' => false,
                        'status_code' => 422,
                        'outcome' => 'failed',
                        'outcome_unknown' => false,
                        'error_code' => 'paymob_refund_rejected',
                        'message' => $gatewayResult['message'] ?? __('رفضت بوابة Paymob طلب استرداد الفاتورة.'),
                        'attempt' => $lockedAttempt,
                        'billing' => $lockedBilling,
                    ];
                }

                $lockedAttempt->update([
                    'status' => ClinicBillingRefundAttempt::STATUS_VERIFYING,
                    'error_message' => mb_substr((string) ($gatewayResult['message'] ?? 'Refund outcome unknown.'), 0, 500),
                    'provider_response' => $rawResponse !== [] ? PaymentWebhookLog::sanitizePayload($rawResponse) : null,
                ]);

                return [
                    'success' => false,
                    'status_code' => 409,
                    'outcome' => 'unknown',
                    'outcome_unknown' => true,
                    'error_code' => 'paymob_refund_unconfirmed',
                    'message' => $gatewayResult['message'] ?? __('تعذر تأكيد نتيجة استرداد الفاتورة لدى Paymob؛ العملية قيد التحقق ولا يُعاد إرسالها.'),
                    'attempt' => $lockedAttempt,
                    'billing' => $lockedBilling,
                ];
            });
        } catch (\Throwable $persistException) {
            Log::critical('Failed to persist platform billing refund outcome locally; billing remains locked in refund_verifying.', [
                'attempt_id' => $attempt->id,
                'clinic_billing_id' => $attempt->clinic_billing_id,
                'exception' => get_class($persistException),
            ]);

            return [
                'success' => false,
                'status_code' => 409,
                'outcome' => 'unknown',
                'outcome_unknown' => true,
                'error_code' => 'paymob_refund_unconfirmed',
                'message' => __('تم إرسال طلب استرداد الفاتورة لبوابة الدفع وتعذر حفظ النتيجة محلياً؛ العملية قيد التحقق ولن يُعاد إرسالها.'),
                'attempt' => $attempt,
            ];
        }
    }

    /**
     * Settle an in-flight platform billing refund from a verified Paymob platform webhook.
     */
    public function settleFromPlatformWebhook(
        ClinicBilling $billing,
        WebhookResult $result,
        array $rawPayload,
        ?string $connectionName = null,
        ?\Modules\Payment\DTO\VerifiedPaymobRefund $notification = null
    ): string {
        if ($billing->payment_status !== PaymentStateMachine::STATUS_REFUND_VERIFYING) {
            return 'not_verifying';
        }

        if (! $result->isRefundNotification()) {
            return 'not_refund_event';
        }

        if ($notification === null) {
            $gateway = $this->paymentManager->forPlatform('paymob');
            $notification = $gateway instanceof PaymobGateway
                ? \Modules\Payment\DTO\VerifiedPaymobRefund::inquire($gateway, $result)
                : null;
        }
        if ($notification === null) {
            return 'awaiting_refund_inquiry';
        }
        $result = $notification->event;
        $parentTxId = $notification->data['parent_transaction'] ?? null;
        if (is_array($parentTxId)) {
            $parentTxId = $parentTxId['id'] ?? null;
        }
        $matchesOriginalTx = $result->transactionId === (string) $billing->paymob_transaction_id
            || ((is_string($parentTxId) || is_int($parentTxId)) && (string) $parentTxId === (string) $billing->paymob_transaction_id);

        if (! $matchesOriginalTx) {
            return 'attempt_mismatch';
        }

        $conn = $connectionName ?? $billing->getConnectionName();

        return DB::connection($conn)->transaction(function () use ($billing, $result, $notification) {
            $lockedBilling = ClinicBilling::withoutGlobalScopes()
                ->whereKey($billing->id)
                ->where('clinic_id', $billing->clinic_id)
                ->lockForUpdate()
                ->first();

            if (! $lockedBilling || $lockedBilling->payment_status !== PaymentStateMachine::STATUS_REFUND_VERIFYING) {
                return 'already_resolved';
            }

            $attempt = ClinicBillingRefundAttempt::withoutGlobalScopes()
                ->where('clinic_billing_id', $lockedBilling->id)
                ->where('original_transaction_id', (string) $lockedBilling->paymob_transaction_id)
                ->whereIn('status', [
                    ClinicBillingRefundAttempt::STATUS_PROCESSING,
                    ClinicBillingRefundAttempt::STATUS_VERIFYING,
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

            if (strtoupper((string) $attempt->currency) !== strtoupper($result->currency)) {
                return 'currency_mismatch';
            }

            $providerRefundId = $result->transactionId && $result->transactionId !== (string) $lockedBilling->paymob_transaction_id
                ? $result->transactionId
                : null;

            $this->settleConfirmedAttempt(
                $attempt,
                $lockedBilling,
                $providerRefundId,
                $notification->data
            );

            return 'billing_refund_reconciled';
        });
    }

    /**
     * Reconcile an unsettled platform billing refund attempt via Paymob transaction inquiry.
     *
     * @return string 'reconciled_succeeded' | 'reconciled_failed' | 'still_verifying' | 'skipped'
     */
    public function reconcileAttempt(
        ClinicBillingRefundAttempt $attempt,
        ?string $connectionName = null,
        int $graceMinutes = 10
    ): string {
        $conn = $connectionName ?? $attempt->getConnectionName();

        $billing = ClinicBilling::withoutGlobalScopes()
            ->whereKey($attempt->clinic_billing_id)
            ->first();

        if (! $billing || (string) $billing->paymob_transaction_id !== (string) $attempt->original_transaction_id) {
            return 'skipped';
        }

        $gateway = $this->paymentManager->forPlatform('paymob');
        if (! $gateway instanceof PaymobGateway || ! ($gateway->resolveActiveCredentials()['valid'] ?? false)) {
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

        $inquiryTxId = trim((string) ($data['id'] ?? ''));
        if ($inquiryTxId !== (string) $attempt->original_transaction_id) {
            return 'skipped';
        }

        $inquiryCurrency = strtoupper(trim((string) ($data['currency'] ?? '')));
        if ($inquiryCurrency !== strtoupper((string) $attempt->currency)) {
            return 'skipped';
        }

        $confirmedRefunded = RefundEvidence::refundedTotalMatches($attempt, $data['refunded_amount_cents'] ?? null);

        if ($confirmedRefunded) {
            DB::connection($conn)->transaction(function () use ($attempt, $inquiry): void {
                $lockedAttempt = ClinicBillingRefundAttempt::withoutGlobalScopes()
                    ->whereKey($attempt->id)
                    ->lockForUpdate()
                    ->first();
                $lockedBilling = $lockedAttempt
                    ? ClinicBilling::withoutGlobalScopes()->whereKey($lockedAttempt->clinic_billing_id)->lockForUpdate()->first()
                    : null;

                if (! $lockedAttempt || ! $lockedBilling || ! $lockedAttempt->isUnsettled()) {
                    return;
                }

                $this->settleConfirmedAttempt(
                    $lockedAttempt,
                    $lockedBilling,
                    null,
                    $inquiry
                );
            });

            return 'reconciled_succeeded';
        }

        // An unchanged balance cannot prove a delayed refund failed. Keep retries locked.
        $attempt->update([
            'status' => ClinicBillingRefundAttempt::STATUS_VERIFYING,
            'last_checked_at' => now(),
        ]);

        return 'still_verifying';
    }

    private function settleConfirmedAttempt(
        ClinicBillingRefundAttempt $attempt,
        ClinicBilling $billing,
        ?string $providerRefundId,
        array $rawResponse
    ): array {
        $refundAmount = (float) $attempt->amount;
        $billableTotal = $this->resolveBillableTotal($billing);
        $newRefundedTotal = min(
            $billableTotal,
            round((float) $attempt->prior_refunded_amount + $refundAmount, 2)
        );
        $isFullyRefunded = $newRefundedTotal >= ($billableTotal - 0.01);

        $sanitized = $rawResponse !== [] ? PaymentWebhookLog::sanitizePayload($rawResponse) : null;

        $attempt->update([
            'status' => ClinicBillingRefundAttempt::STATUS_SUCCEEDED,
            'provider_refund_id' => $providerRefundId ?? $attempt->provider_refund_id,
            'provider_response' => $sanitized ?? $attempt->provider_response,
            'last_checked_at' => now(),
            'resolved_at' => now(),
        ]);

        $billing->update([
            'payment_status' => $isFullyRefunded ? PaymentStateMachine::STATUS_REFUNDED : PaymentStateMachine::STATUS_PARTIALLY_REFUNDED,
            'refunded_amount' => $newRefundedTotal,
            'refund_reason' => $attempt->reason,
            'refunded_at' => now(),
            'refund_reference' => $attempt->provider_refund_id ?? $billing->refund_reference,
        ]);

        // A fully refunded platform invoice must not leave its activated service
        // period or features behind: the clinic keeps paid time for free.
        if ($isFullyRefunded) {
            $this->revokeActivatedEntitlements($billing);
        }

        return [
            'success' => true,
            'status_code' => 200,
            'outcome' => 'succeeded',
            'outcome_unknown' => false,
            'message' => __('تم استرداد مبلغ الفاتورة عبر بوابة المنصة بنجاح.'),
            'attempt' => $attempt,
            'billing' => $billing,
            'is_fully_refunded' => $isFullyRefunded,
            'refunded_amount' => $newRefundedTotal,
            'refund_amount' => $refundAmount,
            'provider_refund_id' => $attempt->provider_refund_id,
        ];
    }

    /**
     * Revoke the entitlements a fully refunded platform invoice activated.
     *
     * Subscription invoices revert the clinic end date to the latest remaining
     * paid period (or the clinic's own start when nothing paid is left), and
     * add-on invoices disable the feature when the current package does not
     * already include it.
     */
    private function revokeActivatedEntitlements(ClinicBilling $billing): void
    {
        try {
            $clinic = \App\Models\Clinic::find($billing->clinic_id);
            if (! $clinic) {
                return;
            }

            if ($billing->isAddon() || $billing->feature_id !== null) {
                $featureId = (int) $billing->feature_id;
                $packageFeatureIds = [];
                $package = $clinic->currentPackage();
                if ($package) {
                    $packageFeatureIds = $package->features()->pluck('features.id')->all();
                }

                if (! in_array($featureId, $packageFeatureIds, true)) {
                    ClinicFeature::withoutGlobalScopes()
                        ->where('clinic_id', $billing->clinic_id)
                        ->where('feature_id', $featureId)
                        ->where('is_enabled', true)
                        ->get()
                        ->each(function (ClinicFeature $clinicFeature): void {
                            $clinicFeature->update([
                                'is_enabled' => false,
                                'disabled_at' => now(),
                            ]);
                        });
                }

                return;
            }

            if ($billing->ends_at) {
                $remainingBillings = ClinicBilling::withoutGlobalScopes()
                    ->subscriptions()
                    ->where('clinic_id', $billing->clinic_id)
                    ->whereKeyNot($billing->getKey())
                    ->where('payment_status', 'paid')
                    ->get(['id', 'ends_at', 'activation_metadata']);

                $remainingPaidEndsAt = null;
                foreach ($remainingBillings as $rem) {
                    $effEnd = $rem->effectiveEndsAt();
                    if ($effEnd && ($remainingPaidEndsAt === null || $effEnd->gt($remainingPaidEndsAt))) {
                        $remainingPaidEndsAt = $effEnd;
                    }
                }

                $clinicUpdates = [
                    'ends_at' => $remainingPaidEndsAt ? $remainingPaidEndsAt->toDateString() : ($clinic->starts_at ? $clinic->starts_at->toDateString() : now()->toDateString()),
                ];

                if ((int) ($clinic->awaiting_kyc_billing_id ?? 0) === (int) $billing->id) {
                    $clinicUpdates['awaiting_kyc_activation'] = false;
                    $clinicUpdates['awaiting_kyc_billing_id'] = null;
                }

                $clinic->update($clinicUpdates);

                // Revoke any add-on features bundled into this refunded subscription invoice if not otherwise covered.
                $bundledAddonIds = is_array($billing->activation_metadata['addon_feature_ids'] ?? null)
                    ? array_values(array_unique(array_filter(array_map('intval', $billing->activation_metadata['addon_feature_ids']))))
                    : [];
                if ($bundledAddonIds !== [] && $remainingPaidEndsAt === null) {
                    ClinicFeature::withoutGlobalScopes()
                        ->where('clinic_id', $billing->clinic_id)
                        ->whereIn('feature_id', $bundledAddonIds)
                        ->where('is_enabled', true)
                        ->get()
                        ->each(function (ClinicFeature $clinicFeature): void {
                            $clinicFeature->update([
                                'is_enabled' => false,
                                'disabled_at' => now(),
                            ]);
                        });
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to revoke entitlements after a full platform refund.', [
                'clinic_id' => $billing->clinic_id,
                'clinic_billing_id' => $billing->id,
                'exception' => get_class($e),
            ]);
        }
    }

    private function resolveBillableTotal(ClinicBilling $billing): float
    {
        $net = (float) ($billing->net_amount ?? 0);
        if ($net > 0) {
            return $net;
        }

        $gross = (float) ($billing->gross_amount ?? 0);
        if ($gross > 0) {
            return $gross;
        }

        return (float) ($billing->amount ?? 0);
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
