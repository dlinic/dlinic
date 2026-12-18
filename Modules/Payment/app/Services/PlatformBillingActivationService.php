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

            $clinicSnapshot = Clinic::query()->whereKey($clinicId)->first();
            $doctorOwner = $clinicSnapshot ? $clinicSnapshot->doctorOwner() : null;
            $isDoctorKycApproved = $doctorOwner ? ($doctorOwner->kyc_status === 'approved') : true;

            $awaitingKycApproval = false;

            $applied = DB::connection($central)->transaction(function () use ($event, $clinicId, $billing, $isDoctorKycApproved, &$awaitingKycApproval): bool {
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
                if ($billing->payment_status !== 'refunded' && ! $clinic->isArchivedByAdmin()) {
                    if (! $billing->isAddon() && ! $billing->feature_id && $billing->ends_at) {
                        $metadata = is_array($billing->activation_metadata ?? null) ? $billing->activation_metadata : [];
                        $reasonText = (string) ($billing->collection_reason ?? '');
                        $isTrialConversion = $clinic->isTrial()
                            || $clinic->isAwaitingKycActivation()
                            || (bool) ($metadata['trial_conversion'] ?? false);

                        // Item 1 & 2: A trial clinic whose doctor KYC is not yet approved stays suspended
                        // with awaiting_kyc_activation = true (never activated until Super Admin approves KYC).
                        if ($isTrialConversion && ! $isDoctorKycApproved) {
                            $awaitingKycApproval = true;
                            $clinic->update([
                                'status' => 'suspended',
                                'subscription_suspended_at' => $clinic->subscription_suspended_at ?? now(),
                                'awaiting_kyc_activation' => true,
                                'awaiting_kyc_billing_id' => $billing->id,
                            ]);
                            $outcome = 'awaiting_kyc';
                        } else {
                            $isImmediate = $isTrialConversion
                                || ($billing->activation_mode === 'immediate')
                                || (($metadata['activation_mode'] ?? null) === 'immediate')
                                || str_contains($reasonText, 'mode:immediate');

                            $endsAt = $isImmediate
                                ? $event->activation_ends_at
                                : ($clinic->ends_at && $clinic->ends_at->gt($event->activation_ends_at)
                                    ? $clinic->ends_at
                                    : $event->activation_ends_at);

                            $updateData = \App\Support\ClinicSuspension::isStoppedByAdmin($clinic)
                                ? ['ends_at' => $endsAt]
                                : ['ends_at' => $endsAt, 'status' => 'active', 'subscription_suspended_at' => null];

                            if ($isTrialConversion) {
                                $updateData['is_trial'] = false;
                                $updateData['trial_converted_at'] = $clinic->trial_converted_at ?? now();
                                $updateData['trial_expired_at'] = null;
                                $updateData['awaiting_kyc_activation'] = false;
                                // Paying brings back an ended trial the system archived (never one an admin archived).
                                if ($clinic->archive_reason === 'trial_expired') {
                                    $updateData += ['archived_at' => null, 'archive_reason' => null];
                                }
                                $updateData += ['trial_archive_warned_at' => null, 'trial_purge_warned_at' => null];
                                $updateData['awaiting_kyc_billing_id'] = null;
                                if ($billing->starts_at) {
                                    $updateData['starts_at'] = $billing->starts_at->toDateString();
                                }
                            }

                            // A paid renewal brings the clinic back, except one the admin stopped by hand.
                            $clinic->update($updateData);
                            $outcome = 'activated';
                        }
                    } else {
                        $outcome = 'activated';
                    }
                }

                PlatformBillingActivationReceipt::create([
                    'id' => $event->id, 'clinic_id' => $clinicId, 'clinic_billing_id' => $event->clinic_billing_id,
                    'transaction_id' => $event->transaction_id, 'outcome' => $outcome, 'applied_at' => now(),
                ]);

                return true;
            });

            if ($applied) {
                $clinic = Clinic::query()->whereKey($clinicId)->first();
                if ($clinic && $billing && $billing->payment_status !== 'refunded' && ! $clinic->isArchivedByAdmin()) {
                    if ($awaitingKycApproval || $clinic->isAwaitingKycActivation()) {
                        $this->markBillingAwaitingKyc($clinic, $billing);
                    } else {
                        $this->applyTenantEntitlements($clinic, $billing);
                    }
                }

                // If this acknowledgment fails, the central receipt prevents replay
                // from overwriting a later manual pause or contract extension.
                $event->update(['completed_at' => now()]);

                if ($clinic && $billing && $billing->payment_status !== 'refunded') {
                    try {
                        $notifier = app(DoctorSubscriptionNotificationService::class);
                        if ($awaitingKycApproval || $clinic->isAwaitingKycActivation()) {
                            $notifier->notifyPaymentAwaitingKyc($clinic, $billing);
                        } else {
                            $notifier->notifyPaymentSuccess($clinic, $billing);
                        }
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
                    $bundledAddonIds = array_values(array_filter(array_map(
                        static fn ($id): int => (int) $id,
                        is_array($billing->activation_metadata['addon_feature_ids'] ?? null)
                            ? $billing->activation_metadata['addon_feature_ids']
                            : []
                    )));
                    $this->switchToPackageFeatures($clinic, $package, $bundledAddonIds);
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

    /**
     * Record that a trial conversion invoice was paid and is now waiting for Super Admin KYC approval.
     * Invoice dates remain untouched; clinic features remain preview-only until KYC approval.
     */
    private function markBillingAwaitingKyc(Clinic $clinic, ClinicBilling $billing): void
    {
        $tenantConn = (new ClinicFeature)->getConnectionName();
        DB::connection($tenantConn)->transaction(function () use ($clinic, $billing): void {
            $meta = is_array($billing->activation_metadata) ? $billing->activation_metadata : [];
            $meta['awaiting_kyc_approval'] = true;

            $updates = ['activation_metadata' => $meta];
            if (! $billing->collected_at) {
                $updates['collected_at'] = now();
            }
            $billing->update($updates);

            app(ActivityLogService::class)->log(
                $clinic->id,
                'self_service_paid_awaiting_kyc',
                "تم سداد الفاتورة #{$billing->id} بنجاح، والعيادة في انتظار مراجعة واعتماد أوراق النقابة لتفعيل الاشتراك الفعلي.",
                $billing
            );
        });

        ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);
    }

    /**
     * Activate a clinic that already paid while in trial and has now passed Super Admin KYC approval.
     *
     * Item 3: Invoice starts_at/ends_at are NOT mutated; instead, the clinic starts today for the full
     * paid months_count, and activated_on + effective_ends_at are stamped into activation_metadata.
     */
    public function activateAwaitingKycClinic(Clinic $clinic, ?int $approvedByAdminId = null): ?ClinicBilling
    {
        // Two approvals at the same moment activate once: the second waits, then finds the
        // clinic no longer awaiting KYC and does nothing.
        return \Illuminate\Support\Facades\Cache::lock('trial-kyc-activation:'.$clinic->id, 60)
            ->block(15, fn (): ?ClinicBilling => $this->activateAwaitingKycClinicOnce($clinic, $approvedByAdminId));
    }

    private function activateAwaitingKycClinicOnce(Clinic $clinic, ?int $approvedByAdminId): ?ClinicBilling
    {
        $freshClinic = Clinic::query()->whereKey($clinic->id)->first();
        if (! $freshClinic || ! $freshClinic->isAwaitingKycActivation() || $freshClinic->isArchivedByAdmin()) {
            return null;
        }

        return $this->tenantManager->runForRequiredClinic((int) $freshClinic->id, function () use ($freshClinic, $approvedByAdminId): ?ClinicBilling {
            $billingQuery = ClinicBilling::withoutGlobalScopes()
                ->subscriptions()
                ->where('clinic_id', $freshClinic->id)
                ->where('payment_status', 'paid');

            $billing = $freshClinic->awaiting_kyc_billing_id
                ? (clone $billingQuery)->whereKey($freshClinic->awaiting_kyc_billing_id)->first()
                : null;

            if (! $billing) {
                $billing = $billingQuery->orderByDesc('id')->first();
            }

            if (! $billing) {
                return null;
            }

            $monthsCount = max(1, (int) ($billing->months_count ?: 1));
            $activatedOn = now()->startOfDay();
            $effectiveEndsAt = $activatedOn->copy()->addMonths($monthsCount);

            $meta = is_array($billing->activation_metadata) ? $billing->activation_metadata : [];
            $bundledAddonIds = array_values(array_filter(array_map(
                static fn ($id): int => (int) $id,
                is_array($meta['addon_feature_ids'] ?? null) ? $meta['addon_feature_ids'] : []
            )));

            $package = $billing->package_id
                ? Package::with('features:id,name,price')->find($billing->package_id)
                : null;

            $tenantConn = (new ClinicFeature)->getConnectionName();
            DB::connection($tenantConn)->transaction(function () use (
                $freshClinic,
                $billing,
                $package,
                $bundledAddonIds,
                $meta,
                $activatedOn,
                $effectiveEndsAt,
                $approvedByAdminId
            ): void {
                if ($package) {
                    $this->switchToPackageFeatures($freshClinic, $package, $bundledAddonIds);
                }

                unset($meta['awaiting_kyc_approval'], $meta['package_switch_pending']);
                $meta['activated_on'] = $activatedOn->toDateString();
                $meta['effective_ends_at'] = $effectiveEndsAt->toDateString();
                $meta['kyc_approved_at'] = now()->toIso8601String();
                if ($approvedByAdminId) {
                    $meta['kyc_approved_by'] = $approvedByAdminId;
                }

                // Keep billing starts_at & ends_at immutable; only record effective dates in metadata.
                $updates = ['activation_metadata' => $meta];
                if (! $billing->collected_at) {
                    $updates['collected_at'] = now();
                }
                $billing->update($updates);

                app(ActivityLogService::class)->log(
                    $freshClinic->id,
                    'trial_kyc_approved_activated',
                    "تم اعتماد أوراق النقابة وتحويل العيادة '{$freshClinic->name}' إلى حساب فعلي (Live) من {$activatedOn->toDateString()} حتى {$effectiveEndsAt->toDateString()} (الفاتورة #{$billing->id}).",
                    $billing
                );
            });

            $central = (new Clinic)->getConnectionName();
            DB::connection($central)->transaction(function () use ($freshClinic, $activatedOn, $effectiveEndsAt): void {
                $lockedClinic = Clinic::query()->whereKey($freshClinic->id)->lockForUpdate()->firstOrFail();
                $lockedClinic->update([
                    'is_trial' => false,
                    'trial_converted_at' => $lockedClinic->trial_converted_at ?? now(),
                    'trial_expired_at' => null,
                    'awaiting_kyc_activation' => false,
                    'awaiting_kyc_billing_id' => null,
                    'trial_archive_warned_at' => null,
                    'trial_purge_warned_at' => null,
                    ...($lockedClinic->archive_reason === 'trial_expired' ? ['archived_at' => null, 'archive_reason' => null] : []),
                    'starts_at' => $activatedOn->toDateString(),
                    'ends_at' => $effectiveEndsAt->toDateString(),
                    'status' => 'active',
                    'subscription_suspended_at' => null,
                ]);
            });

            ClinicFeatureService::forgetClinicCaches((int) $freshClinic->id, $freshClinic->slug);
            \Modules\Clinic\Services\ClinicService::forgetDropdownCaches();

            $updatedClinic = Clinic::query()->whereKey($freshClinic->id)->first();
            if ($updatedClinic) {
                try {
                    app(DoctorSubscriptionNotificationService::class)->notifyKycApprovedAndActivated(
                        $updatedClinic,
                        $billing->fresh() ?? $billing,
                        $activatedOn,
                        $effectiveEndsAt
                    );
                } catch (\Throwable $e) {
                    Log::warning('[PlatformBillingActivation] Failed sending post-KYC activation notice.', [
                        'clinic_id' => $freshClinic->id,
                        'billing_id' => $billing->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            return $billing->fresh();
        });
    }

    /** Retry pending events independently; one clinic/event cannot suppress the rest. */
    /**
     * The clinic's features follow its package: the package's features are on, and any other
     * feature stops, unless the clinic still pays for it separately as an add-on.
     *
     * @param  array<int, int>  $bundledAddonFeatureIds
     */
    private function switchToPackageFeatures(Clinic $clinic, Package $package, array $bundledAddonFeatureIds = []): void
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

        $bundledAddonFeatureIds = array_values(array_unique(array_filter(array_map('intval', $bundledAddonFeatureIds))));
        if ($bundledAddonFeatureIds !== []) {
            $bundledFeatures = Feature::query()
                ->whereIn('id', $bundledAddonFeatureIds)
                ->where('is_active', true)
                ->get(['id', 'price']);

            foreach ($bundledFeatures as $addonFeature) {
                $cf = ClinicFeature::withoutGlobalScopes()->firstOrNew([
                    'clinic_id' => $clinic->id,
                    'feature_id' => $addonFeature->id,
                ]);
                $cf->is_enabled = true;
                $cf->is_active = true;
                $cf->price = $addonFeature->price;
                $cf->enabled_at = $cf->enabled_at ?? $now;
                $cf->disabled_at = null;
                $cf->save();
            }
        }

        $paidAddonFeatureIds = ClinicBilling::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->whereNotNull('feature_id')
            ->where('payment_status', 'paid')
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhereDate('ends_at', '>', $now->toDateString()))
            ->pluck('feature_id')->map(fn ($id) => (int) $id)->all();

        $allowedIds = array_values(array_unique(array_merge($packageFeatureIds, $bundledAddonFeatureIds, $paidAddonFeatureIds)));

        ClinicFeature::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->where('is_enabled', true)
            ->whereNotIn('feature_id', $allowedIds ?: [0])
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
