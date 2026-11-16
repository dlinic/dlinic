<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Clinic;
use App\Models\Payment;
use App\Services\Tenancy\TenantManager;
use Illuminate\Console\Command;

class ListPendingPriceDifferenceRefundsCommand extends Command
{
    protected $signature = 'payments:list-pending-price-difference-refunds
                            {clinic : Clinic ID}';

    protected $description = 'List pending reschedule price-difference refunds for a clinic.';

    public function handle(TenantManager $tenantManager): int
    {
        try {
            $clinic = Clinic::find((int) $this->argument('clinic'));
            if (! $clinic) {
                $this->error('Clinic not found.');
                return self::FAILURE;
            }
            if (config('tenancy.multi_database') && config('database.default') !== 'sqlite') {
                $tenantManager->switchDatabase($clinic->getDatabaseName());
            }
            $tenantManager->setTenant($clinic);
            $payments = Payment::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->whereIn('refund_type', ['partial_pending', 'partial_retry_processing'])
                ->get(['id', 'appointment_id', 'amount', 'gateway_name', 'transaction_id', 'gateway_response', 'refund_reason']);

            $rows = $payments->map(function (Payment $payment) {
                $pending = (array) (($payment->gateway_response ?? [])['pending_price_difference_refund'] ?? []);
                return [
                    $payment->id,
                    $payment->appointment_id,
                    $pending['amount'] ?? '',
                    $pending['gateway'] ?? $payment->gateway_name,
                    $payment->transaction_id,
                    $payment->refund_reason,
                ];
            })->all();

            $this->table(['Payment', 'Appointment', 'Refund amount', 'Gateway', 'Transaction', 'Status'], $rows);
            if ($payments->isEmpty()) {
                $this->info('No pending price-difference refunds.');
            }
            return self::SUCCESS;
        } finally {
            $tenantManager->enableCentralBypass();
            $tenantManager->switchCentral();
        }
    }
}
