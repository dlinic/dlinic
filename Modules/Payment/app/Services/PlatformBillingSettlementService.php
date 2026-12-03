<?php

declare(strict_types=1);

namespace Modules\Payment\Services;

use App\Services\Tenancy\TenantManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Payment\DTO\WebhookResult;
use Modules\Payment\Models\ClinicBilling;
use Modules\Payment\Models\PlatformBillingActivationOutbox;

class PlatformBillingSettlementService
{
    public function __construct(private TenantManager $tenantManager, private PlatformBillingActivationService $activation) {}

    public function settle(int $clinicId, int $billingId, WebhookResult $result, string $expectedCurrency): string
    {
        if (! $result->isSettlementEligible()) {
            return 'ignored_non_settlement';
        }

        return $this->tenantManager->runForRequiredClinic($clinicId, function () use ($clinicId, $billingId, $result, $expectedCurrency): string {
            $claim = DB::connection((new ClinicBilling)->getConnectionName())->transaction(function () use ($clinicId, $billingId, $result, $expectedCurrency): array {
                $billing = ClinicBilling::withoutGlobalScopes()->whereKey($billingId)->where('clinic_id', $clinicId)->lockForUpdate()->first();
                if (! $billing) {
                    return ['status' => 'billing_not_found'];
                }
                if (in_array($billing->payment_status, ['paid', 'partially_refunded', 'refund_verifying', 'refunded'], true)
                    && (string) $billing->paymob_transaction_id === $result->transactionId) {
                    $event = PlatformBillingActivationOutbox::withoutGlobalScopes()->where('clinic_id', $clinicId)->where('clinic_billing_id', $billingId)->first();

                    return $event ? ['status' => 'processed', 'event_id' => $event->id] : ['status' => 'duplicate_ignored'];
                }
                // A self-service invoice auto-cancelled by a newer checkout remains
                // payable when its original Paymob order captures: the doctor paid
                // the older checkout link, so the captured money must settle.
                $autoCancelledSelfService = $billing->payment_status === 'failed'
                    && ! $billing->paymob_transaction_id
                    && str_starts_with((string) $billing->collection_reason, 'self_service:');

                if (! $autoCancelledSelfService && $billing->payment_status !== 'pending') {
                    return ['status' => $billing->payment_status === 'paid' ? 'already_paid' : 'billing_not_payable'];
                }
                $amount = (float) $billing->net_amount;
                if ($amount <= 0) {
                    $amount = (float) $billing->gross_amount;
                }
                if ($amount <= 0) {
                    $amount = (float) $billing->amount;
                }
                $cents = PaymentStateMachine::amountToMinorUnits(number_format($amount, 2, '.', ''));
                if ($cents === null || $cents <= 0 || $cents !== $result->amountCents) {
                    return ['status' => 'amount_mismatch'];
                }
                if (strtoupper($expectedCurrency) !== strtoupper($result->currency)) {
                    return ['status' => 'currency_mismatch'];
                }
                $billing->update(['payment_status' => 'paid', 'paymob_transaction_id' => $result->transactionId]);
                $claim = ['status' => 'processed'];
                $shouldActivate = ($billing->feature_id !== null) || (! $billing->isAddon() && $billing->ends_at);
                if ($shouldActivate) {
                    $activationEndsAt = $billing->ends_at ?? now()->toDateString();
                    $event = PlatformBillingActivationOutbox::create([
                        'id' => (string) Str::orderedUuid(), 'clinic_id' => $clinicId, 'clinic_billing_id' => $billingId,
                        'transaction_id' => $result->transactionId, 'activation_ends_at' => $activationEndsAt,
                    ]);
                    $claim['event_id'] = $event->id;
                }

                return $claim;
            });
            if ($claim['status'] !== 'processed' || ! isset($claim['event_id'])) {
                return $claim['status'];
            }
            try {
                return $this->activation->apply($clinicId, $claim['event_id']) ? 'processed' : 'activation_pending';
            } catch (\Throwable $exception) {
                Log::warning('Captured platform payment awaits central activation.', ['clinic_id' => $clinicId, 'exception' => get_class($exception)]);

                return 'activation_pending';
            }
        });
    }
}
