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
        $totalExpired = 0;

        foreach ($clinics as $clinic) {
            if (!$clinic->hasOnlinePaymentsEnabled()) {
                continue;
            }

            $dbName = $clinic->getDatabaseName();
            if ($dbName && config('database.default') !== 'sqlite') {
                $tenantManager->switchDatabase($dbName);
            }
            $tenantManager->setTenant($clinic);

            $pendingPayments = Payment::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('status', PaymentStateMachine::STATUS_PENDING)
                ->where('created_at', '>=', Carbon::now()->subHours($hours))
                ->when($buffer > 0, fn($q) => $q->where('created_at', '<=', Carbon::now()->subMinutes($buffer)))
                ->with(['appointment'])
                ->get();

            if ($pendingPayments->isEmpty()) {
                continue;
            }

            $this->line("فحص [{$pendingPayments->count()}] معاملة معلقة للعيادة: {$clinic->name} (ID: {$clinic->id})");

            $gateway = $paymentManager->forClinic($clinic, 'paymob');

            foreach ($pendingPayments as $payment) {
                $totalChecked++;
                $transactionId = $payment->transaction_id;

                if (!empty($transactionId)) {
                    $inquiry = $gateway->inquireTransaction($transactionId);

                    if ($inquiry && isset($inquiry['success']) && $inquiry['success'] === true) {
                        $amountCents = (int) ($inquiry['amount_cents'] ?? 0);
                        $inquiredAmount = round($amountCents / 100, 2);
                        $inquiredCurrency = (string) ($inquiry['currency'] ?? 'EGP');

                        // Verify amount and currency
                        if (abs((float) $payment->amount - $inquiredAmount) <= 0.01 &&
                            strtoupper($payment->currency) === strtoupper($inquiredCurrency)) {

                            DB::transaction(function () use ($payment, $inquiry) {
                                $payment->update([
                                    'status'           => PaymentStateMachine::STATUS_PAID,
                                    'paid_at'          => now(),
                                    'gateway_response' => $inquiry,
                                ]);

                                if ($payment->appointment) {
                                    $remaining = (float) ($payment->appointment->remaining_amount ?? 0.0);
                                    $pStatus = ($remaining > 0) ? 'partial_paid' : 'paid';

                                    $payment->appointment->update([
                                        'status'         => 'confirmed',
                                        'payment_status' => $pStatus,
                                        'paid_amount'    => $payment->amount,
                                    ]);
                                }
                            });

                            PaymentWebhookLog::record(
                                clinicId: (int) $clinic->id,
                                gatewayName: $payment->gateway_name ?? 'paymob',
                                eventType: 'RECONCILIATION',
                                status: 'reconciled_paid',
                                transactionId: $transactionId,
                                orderId: $payment->paymob_order_id,
                                amount: (float) $payment->amount,
                                currency: $payment->currency,
                                payload: $inquiry,
                                errorMessage: 'Payment successfully settled via automated reconciliation command.'
                            );

                            if ($payment->appointment) {
                                try {
                                    $pushNotification->notifyNewAppointment($payment->appointment->fresh());
                                } catch (\Throwable $e) {
                                    Log::warning('Reconciliation notification error: ' . $e->getMessage());
                                }
                            }

                            $totalReconciled++;
                            $this->info("  [تسوية ناجحة] تم تأكيد الموعد رقم #{$payment->appointment_id} للمريض رقم #{$payment->patient_id}.");
                            continue;
                        }
                    }
                }

                // If deadline expired, mark as expired
                $appointment = $payment->appointment;
                if ($appointment && $appointment->payment_deadline_at && Carbon::now()->greaterThan($appointment->payment_deadline_at)) {
                    $payment->update([
                        'status' => PaymentStateMachine::STATUS_EXPIRED,
                    ]);
                    $totalExpired++;
                }
            }

            // Clean up any remaining expired appointments and release slots
            $appointmentService->cancelExpiredPaymentAppointments($clinic->id);
        }

        $this->info("اكتملت التسوية: تم فحص [{$totalChecked}] معاملة، تسوية [{$totalReconciled}] دفعة ناجحة، وإغلاق [{$totalExpired}] معاملة منتهية الصلاحية.");

        return Command::SUCCESS;
    }
}
