<?php

declare(strict_types=1);

namespace Modules\Payment\Services;

use App\Models\Clinic;
use App\Models\PlatformBillingActivationReceipt;
use App\Services\Tenancy\TenantManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Payment\Models\ClinicBilling;
use Modules\Payment\Models\PlatformBillingActivationOutbox;

class PlatformBillingActivationService
{
    public function __construct(private TenantManager $tenantManager) {}

    /** Financial capture has already committed; central activation has its own durable receipt. */
    public function apply(int $clinicId, string $eventId): bool
    {
        return $this->tenantManager->runForRequiredClinic($clinicId, function () use ($clinicId, $eventId): bool {
            $event = PlatformBillingActivationOutbox::withoutGlobalScopes()->whereKey($eventId)->where('clinic_id', $clinicId)->firstOrFail();
            if ($event->completed_at !== null) {
                return true;
            }
            $central = (new Clinic)->getConnectionName();
            $applied = DB::connection($central)->transaction(function () use ($event, $clinicId): bool {
                $clinic = Clinic::query()->whereKey($clinicId)->lockForUpdate()->firstOrFail();
                $receipt = PlatformBillingActivationReceipt::where('clinic_id', $clinicId)
                    ->where('clinic_billing_id', $event->clinic_billing_id)->first();
                if ($receipt) {
                    if ($receipt->transaction_id !== $event->transaction_id) {
                        throw new \LogicException('Conflicting financial activation receipt.');
                    }
                    return true;
                }
                $billing = ClinicBilling::withoutGlobalScopes()->whereKey($event->clinic_billing_id)->where('clinic_id', $clinicId)->first();
                if (! $billing || ! in_array($billing->payment_status, ['paid', 'partially_refunded', 'refunded'], true)
                    || (string) $billing->paymob_transaction_id !== $event->transaction_id) {
                    // A refund may be in progress. Keep the event pending until the
                    // financial state is final; never activate from stale capture data.
                    return false;
                }
                $outcome = $billing->payment_status === 'refunded' ? 'refunded' : 'archived';
                if ($billing->payment_status !== 'refunded' && ! $clinic->isArchived()) {
                    $endsAt = $clinic->ends_at && $clinic->ends_at->gt($event->activation_ends_at)
                        ? $clinic->ends_at : $event->activation_ends_at;
                    $clinic->update(['ends_at' => $endsAt, 'status' => 'active']);
                    $outcome = 'activated';
                }
                PlatformBillingActivationReceipt::create([
                    'id' => $event->id, 'clinic_id' => $clinicId, 'clinic_billing_id' => $event->clinic_billing_id,
                    'transaction_id' => $event->transaction_id, 'outcome' => $outcome, 'applied_at' => now(),
                ]);

                return true;
            });
            if ($applied) {
                // If this acknowledgment fails, the central receipt prevents replay
                // from overwriting a later manual pause or contract extension.
                $event->update(['completed_at' => now()]);
            }

            return $applied;
        });
    }

    /** Retry pending events independently; one clinic/event cannot suppress the rest. */
    public function reconcileClinic(int $clinicId): int
    {
        return $this->tenantManager->runForRequiredClinicReadOnly($clinicId, fn () => $this->reconcileInClinicContext($clinicId));
    }

    private function reconcileInClinicContext(int $clinicId): int
    {
        $failures = 0;
        PlatformBillingActivationOutbox::withoutGlobalScopes()->where('clinic_id', $clinicId)->whereNull('completed_at')
            ->select('id')->chunkById(100, function ($events) use ($clinicId, &$failures): void {
                foreach ($events as $event) {
                    try {
                        if (! $this->apply($clinicId, $event->id)) {
                            $failures++;
                        }
                    } catch (\Throwable $exception) {
                        $failures++;
                        Log::warning('Platform billing activation remains pending.', ['clinic_id' => $clinicId, 'exception' => get_class($exception)]);
                    }
                }
            });

        return $failures;
    }
}
