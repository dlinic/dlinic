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
                            {--buffer=5 : Minimum age in minutes to avoid race condition with active payment}';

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

        $clinics = $clinicsQuery->get();
        $totalChecked = 0;
        $totalReconciled = 0;

        foreach ($clinics as $clinic) {
            if (! $clinic->hasOnlinePaymentsEnabled()) {
                continue;
            }

            $dbName = $clinic->getDatabaseName();
            if ($dbName && config('database.default') !== 'sqlite') {
                $tenantManager->switchDatabase($dbName);
            }
            $tenantManager->setTenant($clinic);

            $pendingPayments = Payment::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->whereIn('status', [
                    PaymentStateMachine::STATUS_PENDING,
                    PaymentStateMachine::STATUS_FAILED,
                    PaymentStateMachine::STATUS_CANCELLED,
                    PaymentStateMachine::STATUS_EXPIRED,
                ])
                ->whereNotNull('transaction_id')
                ->where('created_at', '>=', Carbon::now()->subHours($hours))
                ->when($buffer > 0, fn ($q) => $q->where('created_at', '<=', Carbon::now()->subMinutes($buffer)))
                ->with(['appointment'])
                ->get();

            if ($pendingPayments->isEmpty()) {
                continue;
            }

            $this->line("فحص [{$pendingPayments->count()}] معاملة معلقة للعيادة: {$clinic->name} (ID: {$clinic->id})");

            foreach ($pendingPayments as $payment) {
                $totalChecked++;
                $transactionId = $payment->transaction_id;

                if (strtolower((string) $payment->gateway_name) !== 'paymob') {
                    $this->warn("تجاوز معاملة غير تابعة لـ Paymob: {$payment->id}");

                    continue;
                }

                $doctor = $payment->appointment?->doctor;
                if (! $doctor
                    || (int) $doctor->clinic_id !== (int) $clinic->id
                    || strtolower((string) $doctor->staff_type) !== 'doctor') {
                    $this->warn("تجاوز معاملة بلا طبيب صالح: {$payment->id}");

                    continue;
                }

                $gateway = $paymentManager->forDoctor($doctor, 'paymob');

                $savedFingerprint = $payment->gateway_response['doctor_checkout_fingerprint'] ?? null;
                $fingerprint = $gateway instanceof PaymobGateway
                    ? $gateway->doctorCheckoutFingerprint((string) $payment->payment_method, requireEnabled: false)
                    : null;

                if (! $transactionId || ! $fingerprint || ! is_string($savedFingerprint)
                    || ! hash_equals($fingerprint, $savedFingerprint)) {
                    $this->warn('تجاوز معاملة Paymob لغياب رقم المعاملة أو عدم مطابقة حساب الطبيب المرتبط بالمحاولة.');

                    continue;
                }

                $inquiry = $gateway->inquireTransaction($transactionId);
                if (! $inquiry) {
                    $mode = $gateway instanceof PaymobGateway ? $gateway->resolveMode() : null;
                    $credentialsValid = $gateway instanceof PaymobGateway
                        ? $gateway->resolveActiveCredentials()['valid']
                        : false;
                    $this->warn('تعذر استعلام Paymob عن محاولة مرتبطة؛ ستبقى حالتها دون تغيير. Mode: '.($mode ?? 'unknown').'; credentials valid: '.($credentialsValid ? 'yes' : 'no').'.');

                    continue;
                }

                $result = $gateway->parseWebhookPayload($inquiry);
                if (! $result->isSettlementEligible() || $result->transactionId !== $transactionId) {
                    $this->warn('تجاهل نتيجة استعلام Paymob لأنها غير نهائية أو لا تطابق رقم المعاملة المحفوظ.');

                    continue;
                }

                $status = DB::transaction(function () use ($payment, $clinic, $doctor, $result, $inquiry, $fingerprint) {
                    $lockedPayment = Payment::withoutGlobalScopes()->whereKey($payment->id)
                        ->where('clinic_id', $clinic->id)->lockForUpdate()->first();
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
                        $pushNotification->notifyNewAppointment($payment->appointment->fresh());
                    } catch (\Throwable $e) {
                        Log::warning('Reconciliation notification or fulfillment failed.', ['exception' => get_class($e)]);
                    }

                    $totalReconciled++;
                }
            }

            // Clean up any remaining expired appointments and release slots
            $appointmentService->cancelExpiredPaymentAppointments($clinic->id);
        }

        $this->info("اكتملت التسوية: تم فحص [{$totalChecked}] معاملة، تسوية [{$totalReconciled}] دفعة ناجحة.");

        return Command::SUCCESS;
    }
}
