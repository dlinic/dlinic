<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Payment;
use App\Models\PaymentWebhookLog;
use App\Services\Booking\AppointmentService;
use App\Services\PushNotificationService;
use App\Services\Tenancy\TenantManager;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Payment\Gateways\PaymobGateway;
use Modules\Payment\Services\PaymentManager;
use Modules\Payment\Services\PaymentStateMachine;

class ReconcilePendingPaymentsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'payments:reconcile 
                            {--clinic= : Specific clinic ID to reconcile} 
                            {--hours=24 : Scan pending payments created within the last N hours}
                            {--buffer=5 : Minimum age in minutes to avoid race condition with active payment}
                            {--refund-grace=10 : Legacy compatibility option; unconfirmed refunds are never retried on a timer}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'مطابقة وتسوية المدفوعات المعلقة (Reconciliation) عبر استعلام بوابات الدفع آلياً وتحديث الحجوزات';

    /**
     * Execute the console command.
     */
    public function handle(
        TenantManager $tenantManager,
        PaymentManager $paymentManager,
        AppointmentService $appointmentService,
        PushNotificationService $pushNotification
    ): int {
        $this->info('بدء دورة المطابقة والتسوية المالية للمدفوعات الإلكترونية المعلقة...');

        $hours = (int) $this->option('hours');
        $buffer = (int) $this->option('buffer');
        $clinicFilter = $this->option('clinic');

        $clinicsQuery = Clinic::query();
        if ($clinicFilter) {
            $clinicsQuery->where('id', $clinicFilter);
        }

        // Read clinics in batches instead of all at once.
        $clinics = $clinicsQuery->lazyById(100);
        $totalChecked = 0;
        $totalReconciled = 0;
        $failures = 0;

        foreach ($clinics as $clinic) {
            try {
                $tenantManager->runForRequiredClinicReadOnly((int) $clinic->id, function () use ($tenantManager, $clinic, $paymentManager, $appointmentService, $pushNotification, $hours, $buffer, &$totalChecked, &$totalReconciled, &$failures): void {
                    $failures += $this->reconcilePendingRefundAttempts((int) $clinic->id, (int) $this->option('refund-grace'));
                    if (\Illuminate\Support\Facades\Schema::hasTable('platform_billing_activation_outbox')) {
                        $failures += app(\Modules\Payment\Services\PlatformBillingActivationService::class)->reconcileClinic((int) $clinic->id);
                    }

                    if (! $clinic->hasOnlinePaymentsEnabled()) {
                        return;
                    }

                    $pendingPayments = Payment::withoutGlobalScopes()
                        ->where('clinic_id', $clinic->id)
                        ->whereIn('status', [
                            PaymentStateMachine::STATUS_PENDING,
                            PaymentStateMachine::STATUS_FAILED,
                            PaymentStateMachine::STATUS_CANCELLED,
                            PaymentStateMachine::STATUS_EXPIRED,
                        ])
                        // A payment whose Paymob message never arrived has only the order number.
                        ->where(fn ($q) => $q->whereNotNull('transaction_id')->orWhereNotNull('paymob_order_id'))
                        ->where('created_at', '>=', Carbon::now()->subHours($hours))
                        ->when($buffer > 0, fn ($q) => $q->where('created_at', '<=', Carbon::now()->subMinutes($buffer)))
                        // Only the ids: each payment is read again (with its booking) under the clinic lock below.
                        ->orderBy('id')
                        ->pluck('id');

                    if ($pendingPayments->isEmpty()) {
                        return;
                    }

                    $this->line("فحص [{$pendingPayments->count()}] معاملة معلقة للعيادة: {$clinic->name} (ID: {$clinic->id})");

                    foreach ($pendingPayments as $pendingPaymentId) {
                        try {
                            $tenantManager->runForRequiredClinic((int) $clinic->id, function () use ($clinic, $pendingPaymentId, $paymentManager, $pushNotification, &$totalChecked, &$totalReconciled): void {
                                $payment = Payment::withoutGlobalScopes()->whereKey($pendingPaymentId)
                                    ->where('clinic_id', $clinic->id)->with('appointment')->first();
                                if (! $payment) {
                                    return;
                                }
                                $totalChecked++;
                                $transactionId = $payment->transaction_id;

                                if (strtolower((string) $payment->gateway_name) !== 'paymob') {
                                    $this->warn("تجاوز معاملة غير تابعة لـ Paymob: {$payment->id}");

                                    return;
                                }

                                $doctor = $payment->appointment?->doctor;
                                if (! $doctor
                                    || (int) $doctor->clinic_id !== (int) $clinic->id
                                    || strtolower((string) $doctor->staff_type) !== 'doctor') {
                                    $this->warn("تجاوز معاملة بلا طبيب صالح: {$payment->id}");

                                    return;
                                }

                                $gateway = $paymentManager->forDoctor($doctor, 'paymob');

                                $savedFingerprint = $payment->gateway_response['doctor_checkout_fingerprint'] ?? null;
                                $fingerprint = $gateway instanceof PaymobGateway
                                    ? $gateway->doctorCheckoutFingerprint((string) $payment->payment_method, requireEnabled: false)
                                    : null;

                                if ((! $transactionId && ! $payment->paymob_order_id) || ! $fingerprint || ! is_string($savedFingerprint)
                                    || ! hash_equals($fingerprint, $savedFingerprint)) {
                                    $this->warn('تجاوز معاملة Paymob لغياب رقم المعاملة أو عدم مطابقة حساب الطبيب المرتبط بالمحاولة.');

                                    return;
                                }

                                $byOrder = ! $transactionId;
                                $inquiry = $byOrder
                                    ? ($gateway instanceof PaymobGateway ? $gateway->inquireTransactionByOrderId((string) $payment->paymob_order_id) : null)
                                    : $gateway->inquireTransaction($transactionId);
                                if (! $inquiry) {
                                    $mode = $gateway instanceof PaymobGateway ? $gateway->resolveMode() : null;
                                    $credentialsValid = $gateway instanceof PaymobGateway
                                        ? $gateway->resolveActiveCredentials()['valid']
                                        : false;
                                    $this->warn('تعذر استعلام Paymob عن محاولة مرتبطة؛ ستبقى حالتها دون تغيير. Mode: '.($mode ?? 'unknown').'; credentials valid: '.($credentialsValid ? 'yes' : 'no').'.');

                                    return;
                                }

                                $result = $gateway->parseWebhookPayload($inquiry);
                                if ($byOrder && $result->isSettlementEligible() && (string) $result->gatewayOrderId === (string) $payment->paymob_order_id
                                    && is_string($result->transactionId) && $result->transactionId !== '') {
                                    // Found through the order number: this is the payment's transaction.
                                    $transactionId = $result->transactionId;
                                }
                                if (! $result->isSettlementEligible() || $result->transactionId !== $transactionId) {
                                    $this->warn('تجاهل نتيجة استعلام Paymob لأنها غير نهائية أو لا تطابق رقم المعاملة المحفوظ.');

                                    return;
                                }

                                $status = DB::transaction(function () use ($payment, $clinic, $doctor, $result, $inquiry, $fingerprint, $byOrder) {
                                    $lockedPayment = Payment::withoutGlobalScopes()->whereKey($payment->id)
                                        ->where('clinic_id', $clinic->id)->lockForUpdate()->first();
                                    if ($byOrder && $lockedPayment && $lockedPayment->transaction_id === null
                                        && (string) $lockedPayment->paymob_order_id === (string) $result->gatewayOrderId) {
                                        // Never take a transaction number another payment already holds.
                                        if (Payment::withoutGlobalScopes()->where('transaction_id', $result->transactionId)->exists()) {
                                            return 'attempt_mismatch';
                                        }
                                        $lockedPayment->forceFill(['transaction_id' => $result->transactionId])->save();
                                    }
                                    $lockedAppointment = Appointment::withoutGlobalScopes()->whereKey($payment->appointment_id)
                                        ->where('clinic_id', $clinic->id)->where('clinic_staff_id', $doctor->id)
                                        ->lockForUpdate()->first();

                                    if (! $lockedPayment || ! $lockedAppointment
                                        || $lockedPayment->transaction_id !== $result->transactionId
                                        || ($lockedPayment->gateway_response['doctor_checkout_fingerprint'] ?? null) !== $fingerprint) {
                                        return 'attempt_mismatch';
                                    }

                                    if (! $lockedPayment->isPending()) {
                                        return PaymentStateMachine::recordLateCaptureForReview(
                                            $lockedPayment,
                                            $lockedAppointment,
                                            $result,
                                            PaymentWebhookLog::sanitizePayload($inquiry),
                                            'last_inquiry',
                                        );
                                    }

                                    return PaymentStateMachine::settleCapturedPaymob(
                                        $lockedPayment,
                                        $lockedAppointment,
                                        $result,
                                        PaymentWebhookLog::sanitizePayload($inquiry),
                                        'last_inquiry',
                                    );
                                });

                                PaymentWebhookLog::record(
                                    clinicId: (int) $clinic->id,
                                    gatewayName: 'paymob',
                                    eventType: 'RECONCILIATION',
                                    status: $status === 'processed' ? 'reconciled_paid' : $status,
                                    transactionId: $transactionId,
                                    orderId: $payment->paymob_order_id,
                                    amount: $result->amount,
                                    currency: $result->currency,
                                    payload: $inquiry,
                                );

                                if ($status === 'processed') {
                                    try {
                                        \App\Jobs\FulfillAppointmentPaymentJob::dispatch((int) $payment->id, (int) $clinic->id);
                                        $pushNotification->notifyPaidAppointment($payment->appointment->fresh());
                                    } catch (\Throwable $e) {
                                        Log::warning('Reconciliation notification or fulfillment failed.', ['exception' => get_class($e)]);
                                    }

                                    $totalReconciled++;
                                }
                            });
                        } catch (\Throwable $exception) {
                            $failures++;
                            $this->reportReconciliationFailure((int) $clinic->id, $exception);
                        }
                    }

                    // Clean up any remaining expired appointments and release slots
                    $tenantManager->runForRequiredClinic((int) $clinic->id,
                        fn () => $appointmentService->cancelExpiredPaymentAppointments($clinic->id));
                });
            } catch (\Throwable $exception) {
                $failures++;
                $this->reportReconciliationFailure((int) $clinic->id, $exception);
            }
        }

        $this->info("اكتملت التسوية: تم فحص [{$totalChecked}] معاملة، تسوية [{$totalReconciled}] دفعة ناجحة.");

        return $failures === 0 ? Command::SUCCESS : Command::FAILURE;
    }

    private function reportReconciliationFailure(int $clinicId, \Throwable $exception): void
    {
        $this->warn("تعذرت مطابقة عملية للعيادة #{$clinicId}؛ ستعاد المحاولة في دورة لاحقة.");
        Log::warning('Clinic payment reconciliation deferred.', ['clinic_id' => $clinicId, 'exception' => get_class($exception)]);
    }

    private function reconcilePendingRefundAttempts(int $clinicId, int $graceMinutes): int
    {
        $failures = 0;
        $tenantManager = app(TenantManager::class);
        if (\Illuminate\Support\Facades\Schema::hasTable('payment_refund_attempts')) {
            $attempts = \App\Models\PaymentRefundAttempt::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->whereIn('status', [
                    \Modules\Payment\Models\PaymentRefundAttempt::STATUS_PROCESSING,
                    \Modules\Payment\Models\PaymentRefundAttempt::STATUS_VERIFYING,
                ])
                ->orderBy('id')
                ->get(['id', 'payment_id']); // each attempt is read again under the clinic lock

            if ($attempts->isNotEmpty()) {
                $refundService = app(\Modules\Payment\Services\PaymobRefundService::class);

                foreach ($attempts as $attempt) {
                    try {
                        $outcome = $tenantManager->runForRequiredClinic($clinicId, function () use ($attempt, $clinicId, $refundService, $graceMinutes): string {
                            $current = \App\Models\PaymentRefundAttempt::withoutGlobalScopes()->whereKey($attempt->id)->where('clinic_id', $clinicId)->first();

                            return $current && $current->isUnsettled()
                                ? $refundService->reconcileAttempt($current, $current->getConnectionName(), max(0, $graceMinutes)) : 'already_resolved';
                        });
                        $this->line("تسوية محاولة استرداد #{$attempt->id} (دفعة #{$attempt->payment_id}): {$outcome}");
                    } catch (\Throwable $exception) {
                        $failures++;
                        $this->reportReconciliationFailure($clinicId, $exception);
                    }
                }
            }
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('clinic_billing_refund_attempts')) {
            $billingAttempts = \App\Models\ClinicBillingRefundAttempt::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->whereIn('status', [
                    \Modules\Payment\Models\ClinicBillingRefundAttempt::STATUS_PROCESSING,
                    \Modules\Payment\Models\ClinicBillingRefundAttempt::STATUS_VERIFYING,
                ])
                ->orderBy('id')
                ->get(['id', 'clinic_billing_id']); // each attempt is read again under the clinic lock

            if ($billingAttempts->isNotEmpty()) {
                $billingRefundService = app(\Modules\Payment\Services\PlatformBillingRefundService::class);

                foreach ($billingAttempts as $attempt) {
                    try {
                        $outcome = $tenantManager->runForRequiredClinic($clinicId, function () use ($attempt, $clinicId, $billingRefundService, $graceMinutes): string {
                            $current = \App\Models\ClinicBillingRefundAttempt::withoutGlobalScopes()->whereKey($attempt->id)->where('clinic_id', $clinicId)->first();

                            return $current && $current->isUnsettled()
                                ? $billingRefundService->reconcileAttempt($current, $current->getConnectionName(), max(0, $graceMinutes)) : 'already_resolved';
                        });
                        $this->line("تسوية محاولة استرداد فاتورة اشتراك #{$attempt->id} (فاتورة #{$attempt->clinic_billing_id}): {$outcome}");
                    } catch (\Throwable $exception) {
                        $failures++;
                        $this->reportReconciliationFailure($clinicId, $exception);
                    }
                }
            }
        }

        return $failures;
    }
}
