<?php

declare(strict_types=1);

namespace Modules\Payment\Services;

use App\Models\Clinic;
use App\Models\PlatformBillingActivationReceipt;
use App\Services\ActivityLogService;
use App\Services\Admin\ClinicFeatureService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\Feature;
use Modules\Clinic\Models\Package;
use Modules\Payment\Models\ClinicBilling;
use Modules\Payment\Models\PlatformBillingActivationOutbox;

class PlatformBillingActivationService
{
    public function __construct(private TenantManager $tenantManager) {}

    /** Financial capture has already committed; central and tenant activation share durable idempotency. */
    public function apply(int $clinicId, string $eventId): bool
    {
        return $this->tenantManager->runForRequiredClinic($clinicId, function () use ($clinicId, $eventId): bool {
            $event = PlatformBillingActivationOutbox::withoutGlobalScopes()->whereKey($eventId)->where('clinic_id', $clinicId)->firstOrFail();
            if ($event->completed_at !== null) {
                return true;
            }

            $billing = ClinicBilling::withoutGlobalScopes()->whereKey($event->clinic_billing_id)->where('clinic_id', $clinicId)->first();
            $central = (new Clinic)->getConnectionName();

            $applied = DB::connection($central)->transaction(function () use ($event, $clinicId, $billing): bool {
                $clinic = Clinic::query()->whereKey($clinicId)->lockForUpdate()->firstOrFail();
                $receipt = PlatformBillingActivationReceipt::where('clinic_id', $clinicId)
                    ->where('clinic_billing_id', $event->clinic_billing_id)->first();
                if ($receipt) {
                    if ($receipt->transaction_id !== $event->transaction_id) {
                        throw new \LogicException('Conflicting financial activation receipt.');
                    }

                    return true;
                }

                if (! $billing || ! in_array($billing->payment_status, ['paid', 'partially_refunded', 'refunded'], true)
                    || (string) $billing->paymob_transaction_id !== $event->transaction_id) {
                    // A refund may be in progress. Keep the event pending until the
                    // financial state is final; never activate from stale capture data.
                    return false;
                }

                $outcome = $billing->payment_status === 'refunded' ? 'refunded' : 'archived';
                if ($billing->payment_status !== 'refunded' && ! $clinic->isArchived()) {
                    if (! $billing->isAddon() && ! $billing->feature_id && $billing->ends_at) {
                        $metadata = is_array($billing->activation_metadata ?? null) ? $billing->activation_metadata : [];
                        $reasonText = (string) ($billing->collection_reason ?? '');
                        $isImmediate = ($billing->activation_mode === 'immediate')
                            || (($metadata['activation_mode'] ?? null) === 'immediate')
                            || str_contains($reasonText, 'mode:immediate');

                        $endsAt = $isImmediate
                            ? $event->activation_ends_at
                            : ($clinic->ends_at && $clinic->ends_at->gt($event->activation_ends_at)
                                ? $clinic->ends_at
                                : $event->activation_ends_at);
                        // A paid renewal brings the clinic back, except one the admin stopped by hand.
                        $clinic->update(\App\Support\ClinicSuspension::isStoppedByAdmin($clinic)
                            ? ['ends_at' => $endsAt]
                            : ['ends_at' => $endsAt, 'status' => 'active', 'subscription_suspended_at' => null]);
                    }
                    $outcome = 'activated';
                }

                PlatformBillingActivationReceipt::create([
                    'id' => $event->id, 'clinic_id' => $clinicId, 'clinic_billing_id' => $event->clinic_billing_id,
                    'transaction_id' => $event->transaction_id, 'outcome' => $outcome, 'applied_at' => now(),
                ]);

                return true;
            });

            if ($applied) {
                $clinic = Clinic::query()->whereKey($clinicId)->first();
                if ($clinic && $billing && $billing->payment_status !== 'refunded' && ! $clinic->isArchived()) {
                    $this->applyTenantEntitlements($clinic, $billing);
                }

                // If this acknowledgment fails, the central receipt prevents replay
                // from overwriting a later manual pause or contract extension.
                $event->update(['completed_at' => now()]);

                if ($clinic && $billing && $billing->payment_status !== 'refunded') {
                    try {
                        app(DoctorSubscriptionNotificationService::class)->notifyPaymentSuccess($clinic, $billing);
                    } catch (\Throwable $e) {
                        Log::warning('[PlatformBillingActivation] Notification dispatch failed after payment settlement.', [
                            'clinic_id' => $clinicId,
                            'billing_id' => $billing->id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }

            return $applied;
        });
    }

    private function applyTenantEntitlements(Clinic $clinic, ClinicBilling $billing): void
    {
        $tenantConn = (new ClinicFeature)->getConnectionName();
        $metadata = is_array($billing->activation_metadata ?? null) ? $billing->activation_metadata : [];
        $reasonText = (string) ($billing->collection_reason ?? '');
        $operation = $metadata['operation']
            ?? (str_contains($reasonText, 'self_service:package_switch') ? 'package_switch' : null)
            ?? ($billing->feature_id ? 'feature_addon' : 'renewal');
        $activationMode = $billing->activation_mode
            ?? $metadata['activation_mode']
            ?? (str_contains($reasonText, 'mode:immediate') ? 'immediate' : 'after_current');

        $activated = false;

        DB::connection($tenantConn)->transaction(function () use ($clinic, $billing, $operation, $activationMode, &$activated): void {
            // 1. Add-on feature purchase (one-time or monthly)
            if ($billing->feature_id) {
                $feature = Feature::find($billing->feature_id);
                if ($feature) {
                    $cf = ClinicFeature::withoutGlobalScopes()->firstOrNew([
                        'clinic_id' => $clinic->id,
                        'feature_id' => $feature->id,
                    ]);
                    $cf->is_enabled = true;
                    $cf->price = $feature->price;
                    $cf->enabled_at = now();
                    $cf->disabled_at = null;
                    $cf->save();
                    $activated = true;

                    app(ActivityLogService::class)->log(
                        $clinic->id,
                        'self_service_feature_activated',
                        "تم تفعيل الميزة الإضافية '{$feature->name}' للعيادة بعد السداد الإلكتروني للفاتورة #{$billing->id}.",
                        $billing
                    );
                }
            }

            // 2. Package switch / upgrade: activate included package features
            if (! $billing->isAddon() && $operation === 'package_switch' && $billing->package_id) {
                $package = Package::with('features:id,name,price')->find($billing->package_id);
                $startsLater = $activationMode !== 'immediate'
                    && $billing->starts_at
                    && $billing->starts_at->copy()->startOfDay()->gt(now()->startOfDay());
                if ($package && $startsLater) {
                    // Starts after the current period: the clinic keeps what it paid for until then,
                    // and the daily run switches the features on the start date.
                    $billing->update(['activation_metadata' => array_merge(
                        is_array($billing->activation_metadata) ? $billing->activation_metadata : [],
                        ['package_switch_pending' => true]
                    )]);
                    app(ActivityLogService::class)->log(
                        $clinic->id,
                        'self_service_package_scheduled',
                        "تم سداد باقة '{$package->name}' وستُطبّق مميزاتها في {$billing->starts_at->toDateString()} (الفاتورة #{$billing->id}).",
                        $billing
                    );
                } elseif ($package) {
                    $this->switchToPackageFeatures($clinic, $package);
                    $activated = true;
                }

                // Close overlapping earlier paid period when immediate activation was explicitly confirmed
                if ($activationMode === 'immediate' && $billing->starts_at) {
                    $startsAtDate = $billing->starts_at->toDateString();
                    ClinicBilling::withoutGlobalScopes()
                        ->subscriptions()
                        ->where('clinic_id', $clinic->id)
                        ->where('id', '!=', $billing->id)
                        ->where('payment_status', 'paid')
                        ->whereDate('ends_at', '>', $startsAtDate)
                        ->get()
                        ->each(function (ClinicBilling $oldBilling) use ($startsAtDate): void {
                            if ($oldBilling->starts_at && $oldBilling->starts_at->toDateString() <= $startsAtDate) {
                                $oldBilling->update(['ends_at' => $startsAtDate]);
                            }
                        });
                }

                app(ActivityLogService::class)->log(
                    $clinic->id,
                    'self_service_package_activated',
                    "تم تفعيل باقة '{$package?->name}' للعيادة ({$activationMode}) بعد السداد الإلكتروني للفاتورة #{$billing->id}.",
                    $billing
                );
            } elseif (! $billing->isAddon() && ! $billing->feature_id) {
                app(ActivityLogService::class)->log(
                    $clinic->id,
                    'self_service_subscription_renewed',
                    "تم تجديد اشتراك العيادة لمدة {$billing->months_count} شهر عبر Paymob (فاتورة #{$billing->id}).",
                    $billing
                );
            }

            // 3. Mark collected_at if not already populated
            if (! $billing->collected_at) {
                $billing->update(['collected_at' => now()]);
            }
        });

        if ($activated) {
            ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);
        }
    }

    /** Retry pending events independently; one clinic/event cannot suppress the rest. */
    /**
     * The clinic's features follow its package: the package's features are on, and any other
     * feature stops, unless the clinic still pays for it separately as an add-on.
     */
    private function switchToPackageFeatures(Clinic $clinic, Package $package): void
    {
        $now = now();
        $packageFeatureIds = [];
        foreach ($package->features as $feature) {
            $packageFeatureIds[] = (int) $feature->id;
            $cf = ClinicFeature::withoutGlobalScopes()->firstOrNew([
                'clinic_id' => $clinic->id,
                'feature_id' => $feature->id,
            ]);
            $cf->is_enabled = true;
            $cf->is_active = true;
            $cf->price = $cf->price ?? $feature->price;
            $cf->enabled_at = $cf->enabled_at ?? $now;
            $cf->disabled_at = null;
            $cf->save();
        }

        $paidAddonFeatureIds = ClinicBilling::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->whereNotNull('feature_id')
            ->where('payment_status', 'paid')
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhereDate('ends_at', '>', $now->toDateString()))
            ->pluck('feature_id')->map(fn ($id) => (int) $id)->all();

        ClinicFeature::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->where('is_enabled', true)
            ->whereNotIn('feature_id', array_merge($packageFeatureIds, $paidAddonFeatureIds))
            ->get()
            ->each(function (ClinicFeature $cf) use ($now): void {
                $cf->is_enabled = false;
                $cf->disabled_at = $now;
                $cf->save();
            });
    }

    /**
     * Package switches paid to start after the current period whose start date has come:
     * apply them now. Run daily. Returns how many were applied.
     */
    public function applyDueScheduledSwitches(): int
    {
        $applied = 0;
        foreach ($this->tenantManager->getDistinctDatabases() as $database) {
            $due = $this->tenantManager->runInDatabase((string) $database, fn () => ClinicBilling::withoutGlobalScopes()
                ->where('payment_status', 'paid')
                ->whereNotNull('package_id')
                ->whereDate('starts_at', '<=', now()->toDateString())
                ->where('activation_metadata->package_switch_pending', true)
                ->get(['id', 'clinic_id']));

            foreach ($due as $row) {
                try {
                    $this->tenantManager->runForRequiredClinic((int) $row->clinic_id, function () use ($row, &$applied): void {
                        $clinic = Clinic::find($row->clinic_id);
                        $billing = ClinicBilling::withoutGlobalScopes()->find($row->id);
                        $package = $billing ? Package::with('features:id,name,price')->find($billing->package_id) : null;
                        if (! $clinic || ! $billing || ! $package) {
                            return;
                        }
                        DB::connection((new ClinicFeature)->getConnectionName())->transaction(function () use ($clinic, $billing, $package): void {
                            $this->switchToPackageFeatures($clinic, $package);
                            $metadata = is_array($billing->activation_metadata) ? $billing->activation_metadata : [];
                            unset($metadata['package_switch_pending']);
                            $billing->update(['activation_metadata' => $metadata + ['package_switch_applied_at' => now()->toIso8601String()]]);
                            app(ActivityLogService::class)->log(
                                $clinic->id,
                                'self_service_package_activated',
                                "تم تطبيق مميزات باقة '{$package->name}' للعيادة في موعد بدايتها (الفاتورة #{$billing->id}).",
                                $billing
                            );
                        });
                        ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);
                        $applied++;
                    });
                } catch (\Throwable $e) {
                    Log::warning('[PackageSwitch] Could not apply scheduled switch #'.$row->id.': '.$e->getMessage());
                }
            }
        }

        return $applied;
    }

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
