<?php

declare(strict_types=1);

namespace Modules\Payment\Jobs;

use Modules\Appointment\Models\Appointment;
use Modules\Payment\Models\Payment;
use Modules\Notification\Services\PushNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * FulfillAppointmentPaymentJob
 * ────────────────────────────
 * Decoupled fulfillment job for successful payments (Scenario 25 & 30).
 * Handles appointment status updates, notifications, and domain events
 * with automated retries and strict idempotency protection against duplicate queue executions.
 */
class FulfillAppointmentPaymentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [10, 30, 60];

    public function __construct(
        public int $paymentId,
        public ?int $clinicId = null,
    ) {}

    public function handle(PushNotificationService $pushNotification): void
    {
        $tenantManager = app(\App\Services\Tenancy\TenantManager::class);
        $previousTenant = $tenantManager->getTenant();
        $previousCentralBypass = $tenantManager->isCentralBypass();

        try {
            if ($this->clinicId) {
                $clinic = \App\Models\Clinic::find($this->clinicId);
                if ($clinic) {
                    $tenantManager->disableCentralBypass();
                    $tenantManager->setTenant($clinic);
                }
            }

            $payment = Payment::withoutGlobalScopes()->find($this->paymentId);
            if (!$payment) {
                Log::warning("FulfillAppointmentPaymentJob: Payment [{$this->paymentId}] not found.");
                return;
            }

            if (! $this->clinicId && $payment->clinic_id) {
                $clinic = \App\Models\Clinic::find($payment->clinic_id);
                if ($clinic) {
                    $tenantManager->disableCentralBypass();
                    $tenantManager->setTenant($clinic);
                }
            }

            if ($payment->status !== 'paid') {
                Log::info("FulfillAppointmentPaymentJob: Payment [{$payment->id}] is not paid (current: {$payment->status}). Skipping.");
                return;
            }

            if (!$payment->appointment_id) {
                return;
            }

            $appointment = Appointment::withoutGlobalScopes()->find($payment->appointment_id);
            if (!$appointment) {
                Log::warning("FulfillAppointmentPaymentJob: Appointment [{$payment->appointment_id}] not found.");
                return;
            }

            // The coupon redemption timestamp makes this safe when fulfillment is retried.
            app(\Modules\Appointment\Services\AppointmentCouponService::class)->consume($appointment);

            // Idempotency Guard (Scenario 30: Queue job executes twice)
            // If appointment already confirmed and paid, don't re-trigger duplicate side-effects
            // A rescheduled booking that already took its payment (e.g. the
            // difference after moving to a pricier service) is fulfilled too:
            // overwriting paid_amount with this one payment would lose the rest.
            $alreadyFulfilled = in_array($appointment->status, ['confirmed', 'rescheduled'], true)
                && in_array($appointment->payment_status, ['paid', 'partial_paid'], true);

            if (!$alreadyFulfilled) {
                $remaining = (float) ($appointment->remaining_amount ?? 0.0);
                $paymentStatus = ($remaining > 0) ? 'partial_paid' : 'paid';

                $appointment->update([
                    'status'         => 'confirmed',
                    'payment_status' => $paymentStatus,
                    'paid_amount'    => (float) $payment->amount,
                    'payment_method' => $payment->payment_method ?? 'online_paymob',
                ]);
                $appointment->videoCall()?->update(['call_status' => 'confirmed', 'status' => 'scheduled']);
            }

            // The webhook / status check that settles the payment already sent the alerts.
            // Only notify here when this job is the one that confirmed the booking.
            try {
                if (! $alreadyFulfilled) {
                    $pushNotification->notifyPaidAppointment($appointment->fresh());
                }
            } catch (\Throwable $e) {
                Log::warning("FulfillAppointmentPaymentJob: Notification delivery failed for Appointment [{$appointment->id}]: " . $e->getMessage());
                // Notification failure does NOT crash the fulfillment of payment
            }
        } finally {
            $tenantManager->forget();
            if ($previousTenant) {
                $tenantManager->setTenant($previousTenant);
            }
            if ($previousCentralBypass) {
                $tenantManager->enableCentralBypass();
            }
        }
    }
}
