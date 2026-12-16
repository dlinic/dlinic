<?php

declare(strict_types=1);

namespace Modules\Payment\Services;

use App\Models\Clinic;
use App\Services\ActivityLogService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Modules\Clinic\Services\ClinicFeatureService;
use Modules\Payment\Models\ClinicBilling;

/**
 * A clinic whose paid subscription has ended is stopped on its end date; paying a
 * subscription that covers today brings it back. Only clinics the platform stopped
 * for this reason come back by themselves: a clinic stopped or archived by an admin
 * stays as the admin left it. A clinic with no paid subscription at all is not touched.
 */
class SubscriptionLifecycleService
{
    public function __construct(
        private TenantManager $tenantManager,
        private ActivityLogService $activityLogService,
    ) {}

    /** The end date of the clinic's latest paid subscription (respecting effective_ends_at), or null when it has none. */
    public function latestPaidEnd(Clinic $clinic): ?Carbon
    {
        return $this->latestCoveredEnd($clinic, ['paid']);
    }

    /**
     * Resolve the latest effective end date across subscription invoices matching the given statuses.
     *
     * @param  array<int, string>  $statuses
     */
    private function latestCoveredEnd(Clinic $clinic, array $statuses): ?Carbon
    {
        $billings = $this->tenantManager->runInDatabase($clinic->getDatabaseName(), fn () => ClinicBilling::withoutGlobalScopes()
            ->subscriptions()
            ->where('clinic_id', $clinic->id)
            ->whereIn('payment_status', $statuses)
            ->get(['id', 'ends_at', 'activation_metadata']));

        $latest = null;
        foreach ($billings as $billing) {
            $end = $billing->effectiveEndsAt();
            if ($end && ($latest === null || $end->gt($latest))) {
                $latest = $end;
            }
        }

        return $latest;
    }

    /** Stop every active clinic whose latest paid subscription ends today or earlier. Returns how many. */
    public function suspendExpired(): int
    {
        $today = now()->startOfDay();
        $count = 0;

        Clinic::query()
            ->where('status', 'active')
            ->whereNull('archived_at')
            ->where(function ($q): void {
                $q->where('is_trial', false)->orWhereNull('is_trial');
            })
            ->orderBy('id')
            ->chunkById(100, function ($clinics) use ($today, &$count): void {
                foreach ($clinics as $clinic) {
                    try {
                        $end = $this->latestPaidEnd($clinic);
                        if ($end === null || $end->gt($today)) {
                            continue;
                        }

                        $clinic->update(['status' => 'suspended', 'subscription_suspended_at' => now()]);
                        ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);
                        $this->log($clinic, 'subscription_expired_suspension',
                            "تم إيقاف العيادة '{$clinic->name}' تلقائياً لانتهاء اشتراكها في {$end->toDateString()}.");
                        $count++;
                    } catch (\Throwable $e) {
                        Log::warning('[Subscription] Could not check clinic #'.$clinic->id.' for expiry: '.$e->getMessage());
                    }
                }
            });

        return $count;
    }

    /** Bring back a clinic the platform stopped for an ended subscription, once a paid one covers today. */
    public function reactivateIfRenewed(?int $clinicId): bool
    {
        if (! $clinicId) {
            return false;
        }

        try {
            $clinic = Clinic::find($clinicId);
            if (! $clinic || $clinic->status !== 'suspended' || ! $clinic->subscription_suspended_at || $clinic->archived_at) {
                return false;
            }

            // Item 1: Never auto-reactivate a clinic awaiting KYC approval (even via ClinicBilling::booted fallback).
            if ($clinic->isAwaitingKycActivation()) {
                return false;
            }

            if ($clinic->isTrial()) {
                $doctorOwner = $this->tenantManager->runInDatabase(
                    $clinic->getDatabaseName(),
                    fn () => $clinic->doctorOwner()
                );
                if ($doctorOwner && $doctorOwner->kyc_status !== 'approved') {
                    return false;
                }
            }

            $end = $this->latestPaidEnd($clinic);
            if ($end === null || $end->lte(now()->startOfDay())) {
                return false;
            }

            $clinic->update(['status' => 'active', 'subscription_suspended_at' => null]);
            ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);
            $this->log($clinic, 'subscription_renewed_reactivation',
                "تمت إعادة تشغيل العيادة '{$clinic->name}' تلقائياً بعد تجديد اشتراكها حتى {$end->toDateString()}.");

            return true;
        } catch (\Throwable $e) {
            Log::warning('[Subscription] Could not reactivate clinic #'.$clinicId.': '.$e->getMessage());

            return false;
        }
    }

    /**
     * A subscription's money went back to the doctor in full: the clinic stops, unless another
     * paid subscription still covers today. It is stopped as "subscription ended", so paying
     * again brings it back. An archived clinic is left as it is.
     */
    public function suspendIfRefunded(?int $clinicId): bool
    {
        if (! $clinicId) {
            return false;
        }

        try {
            $clinic = Clinic::find($clinicId);
            if (! $clinic || $clinic->archived_at) {
                return false;
            }

            $coveredUntil = $this->latestCoveredEnd($clinic, ['paid', 'partially_refunded']);
            if ($coveredUntil && $coveredUntil->gt(now()->startOfDay())) {
                return false;
            }

            $updates = [];
            if ($clinic->isAwaitingKycActivation()) {
                $updates['awaiting_kyc_activation'] = false;
                $updates['awaiting_kyc_billing_id'] = null;
            }

            if ($clinic->status === 'active') {
                $updates['status'] = 'suspended';
                $updates['subscription_suspended_at'] = now();
            }

            if ($updates === []) {
                return false;
            }

            $clinic->update($updates);
            ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);
            $this->log($clinic, 'subscription_refunded_suspension',
                "تم إيقاف العيادة '{$clinic->name}' تلقائياً بعد استرداد قيمة اشتراكها بالكامل.");

            return true;
        } catch (\Throwable $e) {
            Log::warning('[Subscription] Could not stop refunded clinic #'.$clinicId.': '.$e->getMessage());

            return false;
        }
    }

    /** Clinics stopped for an ended subscription that have been paid since (a safety net for the daily run). */
    public function reactivateRenewed(): int
    {
        $count = 0;
        Clinic::query()->where('status', 'suspended')->whereNotNull('subscription_suspended_at')->whereNull('archived_at')
            ->pluck('id')->each(function ($id) use (&$count): void {
                $count += $this->reactivateIfRenewed((int) $id) ? 1 : 0;
            });

        return $count;
    }

    private function log(Clinic $clinic, string $action, string $description): void
    {
        $this->tenantManager->runForRequiredClinic((int) $clinic->id, function () use ($clinic, $action, $description): void {
            $this->activityLogService->log($clinic->id, $action, $description, $clinic, 'System', 0);
        });
    }
}
