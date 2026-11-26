<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Payment;
use App\Services\Tenancy\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Payment\Services\PaymentManager;

class RetryPendingPriceDifferenceRefundCommand extends Command
{
    protected $signature = 'payments:retry-price-difference-refund
                            {clinic : Clinic ID}
                            {payment : Payment record ID}
                            {--confirm-not-refunded : Confirm the payment provider shows that the earlier attempt did not refund the patient}';

    protected $description = 'Retry one pending reschedule price-difference refund after checking the provider dashboard.';

    public function handle(TenantManager $tenantManager, PaymentManager $paymentManager): int
    {
        if (! $this->option('confirm-not-refunded')) {
            $this->error('Check the payment provider first, then pass --confirm-not-refunded to prevent duplicate refunds.');

            return self::FAILURE;
        }

        $payment = null;
        try {
            $paymentId = (int) $this->argument('payment');
            $clinicId = (int) $this->argument('clinic');
            $clinic = Clinic::find($clinicId);
            if (! $clinic) {
                $this->error('The clinic for this payment was not found.');

                return self::FAILURE;
            }
            if (config('tenancy.multi_database') && config('database.default') !== 'sqlite') {
                $tenantManager->switchDatabase($clinic->getDatabaseName());
            }
            $tenantManager->setTenant($clinic);
            $payment = Payment::withoutGlobalScopes()->whereKey($paymentId)->first();
            if (! $payment || $payment->refund_type !== 'partial_pending') {
                $this->error('This payment has no pending price-difference refund.');

                return self::FAILURE;
            }

            $pending = (array) (($payment->gateway_response ?? [])['pending_price_difference_refund'] ?? []);
            $amount = round((float) ($pending['amount'] ?? 0), 2);
            $transactionId = (string) ($pending['transaction_id'] ?? $payment->transaction_id ?? '');
            $gatewayName = (string) ($pending['gateway'] ?? $payment->gateway_name ?? '');
            if ($amount <= 0 || $transactionId === '' || $gatewayName === '') {
                $this->error('Pending refund details are incomplete; no request was sent.');

                return self::FAILURE;
            }

            $appointment = Appointment::withoutGlobalScopes()
                ->whereKey($payment->appointment_id)
                ->where('clinic_id', $clinicId)
                ->first();
            $doctor = $appointment?->doctor;
            if (! $doctor || (int) $doctor->clinic_id !== $clinicId || $doctor->staff_type !== 'doctor') {
                $this->error('The appointment has no valid doctor account; no refund request was sent.');

                return self::FAILURE;
            }

            $claimed = DB::transaction(function () use ($paymentId) {
                $locked = Payment::withoutGlobalScopes()->whereKey($paymentId)->lockForUpdate()->first();
                if (! $locked || $locked->refund_type !== 'partial_pending') {
                    return false;
                }
                $locked->update(['refund_type' => 'partial_retry_processing']);

                return true;
            });
            if (! $claimed) {
                $this->error('This refund is no longer pending or another retry is already running.');

                return self::FAILURE;
            }
            $payment->refresh();

            $gateway = $paymentManager->forDoctor($doctor, $gatewayName);
            $result = $gateway->refundPayment($transactionId, $amount, 'استرداد فرق السعر لتعديل الخدمة أو الفرع');
            if (! ($result['success'] ?? false)) {
                $pending['error'] = $result['message'] ?? 'The provider rejected the retry.';
                $pending['last_attempt_at'] = now()->toIso8601String();
                $response = (array) ($payment->gateway_response ?? []);
                $response['pending_price_difference_refund'] = $pending;
                $payment->update([
                    'gateway_response' => $response,
                    'refund_type' => 'partial_pending',
                ]);
                $this->error($pending['error']);

                return self::FAILURE;
            }

            $refundedAmount = min(
                (float) $payment->amount,
                round((float) ($payment->refunded_amount ?? 0) + $amount, 2)
            );
            $fullyRefunded = $refundedAmount >= (float) $payment->amount - 0.01;
            $response = (array) ($payment->gateway_response ?? []);
            unset($response['pending_price_difference_refund']);
            $payment->update([
                'gateway_response' => $response,
                'refunded_amount' => $refundedAmount,
                'refund_reason' => 'استرداد فرق السعر لتعديل الخدمة أو الفرع',
                'refund_type' => $fullyRefunded ? 'full' : 'partial',
                'refunded_at' => now(),
                'status' => $fullyRefunded ? 'refunded' : 'partially_refunded',
            ]);
            if ($appointment) {
                $appointment->update([
                    'paid_amount' => max(0, round((float) $appointment->paid_amount - $amount, 2)),
                    'payment_status' => 'paid',
                    'remaining_amount' => 0,
                ]);
            }

            $this->info("Refund retry succeeded for payment {$paymentId}: {$amount}.");

            return self::SUCCESS;
        } catch (\Throwable $exception) {
            if ($payment?->exists && $payment->refund_type === 'partial_retry_processing') {
                $pending = (array) (($payment->gateway_response ?? [])['pending_price_difference_refund'] ?? []);
                $pending['error'] = $exception->getMessage();
                $pending['last_attempt_at'] = now()->toIso8601String();
                $response = (array) ($payment->gateway_response ?? []);
                $response['pending_price_difference_refund'] = $pending;
                $payment->update(['gateway_response' => $response, 'refund_type' => 'partial_pending']);
            }
            Log::error('Pending price-difference refund retry failed.', [
                'payment_id' => $this->argument('payment'),
                'exception' => $exception->getMessage(),
            ]);
            $this->error($exception->getMessage());

            return self::FAILURE;
        } finally {
            $tenantManager->enableCentralBypass();
            $tenantManager->switchCentral();
        }
    }
}
