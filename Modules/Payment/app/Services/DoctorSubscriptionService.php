<?php

declare(strict_types=1);

namespace Modules\Payment\Services;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Clinic\Models\Feature;
use Modules\Clinic\Models\Package;
use Modules\Payment\DTO\PaymentPayload;
use Modules\Payment\Models\ClinicBilling;
use Modules\Payment\Models\PlatformPaymentGateway;

class DoctorSubscriptionService
{
    public function __construct(
        protected BillingService $billingService,
        protected PaymentManager $paymentManager,
        protected TenantManager $tenantManager
    ) {}

    /**
     * Build complete subscription overview for the Doctor Hub screen.
     */
    public function getOverviewData(Clinic $clinic): array
    {
        return $this->tenantManager->runInDatabase($clinic->getDatabaseName(), function () use ($clinic): array {
            $paidSubscription = $this->resolveLatestPaidSubscription($clinic);
            $latestSubscription = $paidSubscription
                ?? ClinicBilling::withoutGlobalScopes()
                    ->subscriptions()
                    ->where('clinic_id', $clinic->id)
                    ->orderByDesc('id')
                    ->first();

            $isTrial = $clinic->isTrial();
            $isAwaitingKyc = $clinic->isAwaitingKycActivation();

            $package = $paidSubscription?->package
                ?? $latestSubscription?->package
                ?? (! $isTrial ? Package::where('is_active', true)->orderBy('id')->first() : null);

            $packageFeatureIds = [];
            $packageBasePrice = 0.0;
            if ($package) {
                $package->load('features:id,name,key,description,price,price_type');
                $packageFeatureIds = $package->features->pluck('id')->all();
                $packageBasePrice = (float) $package->price;
            }

            $activeClinicFeatures = ClinicFeature::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('is_enabled', true)
                ->with('feature:id,name,key,description,price,price_type')
                ->get();

            $includedFeatures = [];
            $extraFeatures = [];
            $extraMonthlySum = 0.0;

            foreach ($activeClinicFeatures as $cf) {
                if (! $cf->feature) {
                    continue;
                }

                $isIncluded = in_array($cf->feature_id, $packageFeatureIds, true);
                $isOneTime = $cf->feature->price_type === 'one_time';
                $price = (float) ($cf->price ?? $cf->feature->price ?? 0);

                $item = [
                    'id' => $cf->feature->id,
                    'name' => $cf->feature->name,
                    'key' => $cf->feature->key,
                    'description' => $cf->feature->description,
                    'price' => $price,
                    'price_type' => $cf->feature->price_type,
                    'is_one_time' => $isOneTime,
                    'is_included' => $isIncluded,
                ];

                if ($isIncluded) {
                    $includedFeatures[] = $item;
                } else {
                    $extraFeatures[] = $item;
                    if (! $isOneTime) {
                        $extraMonthlySum += $price;
                    }
                }
            }

            $monthlyTotal = $packageBasePrice + $extraMonthlySum;

            $startsAt = $paidSubscription?->effectiveStartsAt() ?? $clinic->starts_at;
            $endsAt = $paidSubscription?->effectiveEndsAt() ?? ($isTrial ? $clinic->trial_ends_at : $clinic->ends_at);
            $today = now()->startOfDay();
            $daysRemaining = $endsAt ? (int) $today->diffInDays(Carbon::parse($endsAt)->startOfDay(), false) : null;
            $isExpired = $isTrial ? $clinic->isExpiredTrial() : ($daysRemaining !== null && $daysRemaining < 0);

            $recentInvoices = ClinicBilling::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->with(['package:id,name', 'feature:id,name'])
                ->orderByDesc('id')
                ->limit(15)
                ->get();

            $doctorOwner = $clinic->doctorOwner();
            $doctorEmail = trim((string) ($doctorOwner?->email ?: $clinic->doctor_email));
            $hasValidEmail = $doctorEmail !== '' && filter_var($doctorEmail, FILTER_VALIDATE_EMAIL) !== false;

            return [
                'clinic' => $clinic,
                'is_trial' => $isTrial,
                'is_expired_trial' => $clinic->isExpiredTrial(),
                'is_awaiting_kyc' => $isAwaitingKyc,
                'trial_days_remaining' => $clinic->trialDaysRemaining(),
                'trial_ends_at' => $clinic->trial_ends_at,
                'can_buy_standalone_feature' => ! $isTrial && ! $isAwaitingKyc,
                'doctor_kyc_status' => $doctorOwner?->kyc_status ?? 'pending',
                'doctor_kyc_notes' => $doctorOwner?->kyc_notes,
                'doctor_syndicate_number' => $doctorOwner?->medical_syndicate_number,
                'doctor_license_number' => $doctorOwner?->medical_license_number,
                'has_syndicate_card' => ! empty($doctorOwner?->syndicate_card_path),
                'has_medical_license' => ! empty($doctorOwner?->medical_license_path),
                'has_facility_license' => ! empty($doctorOwner?->facility_license_path),
                'package' => $package,
                'package_base_price' => $packageBasePrice,
                'extra_monthly_sum' => $extraMonthlySum,
                'monthly_total' => $monthlyTotal,
                'included_features' => $includedFeatures,
                'extra_features' => $extraFeatures,
                'paid_subscription' => $paidSubscription,
                'starts_at' => $startsAt ? Carbon::parse($startsAt) : null,
                'ends_at' => $endsAt ? Carbon::parse($endsAt) : null,
                'days_remaining' => $daysRemaining,
                'is_expired' => $isExpired,
                'suggested_renewal_start' => $this->resolveSuggestedStartDate($clinic, $paidSubscription)->format('Y-m-d'),
                'recent_invoices' => $recentInvoices,
                'payment_methods' => $this->getPlatformPaymentMethods(),
                'doctor_email' => $doctorEmail,
                'has_valid_doctor_email' => $hasValidEmail,
            ];
        });
    }

    /**
     * Build data for the renewal checkout screen.
     */
    public function getRenewalFormData(Clinic $clinic): array
    {
        $overview = $this->getOverviewData($clinic);
        $suggestedStart = $overview['suggested_renewal_start'];
        $minStart = $clinic->starts_at
            ? Carbon::parse($clinic->starts_at)->startOfDay()->format('Y-m-d')
            : now()->format('Y-m-d');

        return array_merge($overview, [
            'default_starts_at' => $suggestedStart,
            'min_starts_at' => $minStart,
            'clinic_starts_at' => $clinic->starts_at?->format('Y-m-d'),
            'clinic_ends_at' => $clinic->ends_at?->format('Y-m-d'),
        ]);
    }

    /**
     * Build data for the available packages and add-on features screen.
     */
    public function getPlansAndFeaturesData(Clinic $clinic): array
    {
        $overview = $this->getOverviewData($clinic);
        $isTrial = $clinic->isTrial();
        $isAwaitingKyc = $clinic->isAwaitingKycActivation();
        $currentPackageId = $isTrial ? null : $overview['package']?->id;

        $activeExtraMonthlyFeatures = $this->tenantManager->runInDatabase(
            $clinic->getDatabaseName(),
            fn () => ClinicFeature::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('is_enabled', true)
                ->with('feature:id,price_type')
                ->get()
        );

        $enabledFeatureIds = $activeExtraMonthlyFeatures->pluck('feature_id')->all();

        $packages = Package::active()
            ->with(['features' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->orderBy('price')
            ->get()
            ->map(function (Package $pkg) use ($currentPackageId, $activeExtraMonthlyFeatures): array {
                $pkgFeatureIds = $pkg->features->pluck('id')->all();
                $extraMonthlyForPkg = (float) $activeExtraMonthlyFeatures->sum(function (ClinicFeature $cf) use ($pkgFeatureIds): float {
                    if (in_array($cf->feature_id, $pkgFeatureIds, true)) {
                        return 0.0;
                    }
                    if ($cf->feature && $cf->feature->price_type === 'one_time') {
                        return 0.0;
                    }

                    return (float) $cf->price;
                });

                return [
                    'id' => $pkg->id,
                    'name' => $pkg->name,
                    'description' => $pkg->description,
                    'price' => (float) $pkg->price,
                    'extra_monthly_sum' => round($extraMonthlyForPkg, 2),
                    'billing_cycle' => $pkg->billing_cycle ?? 'monthly',
                    'is_current' => (int) $pkg->id === (int) $currentPackageId,
                    'features' => $pkg->features->map(fn (Feature $f): array => [
                        'id' => $f->id,
                        'name' => $f->name,
                        'key' => $f->key,
                        'description' => $f->description,
                    ])->values()->all(),
                ];
            })
            ->values()
            ->all();

        $currentPackageFeatureIds = $overview['package']
            ? $overview['package']->features->pluck('id')->all()
            : [];

        // Features off sale stay listed for the clinics that already have them.
        $features = Feature::query()
            ->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $isTrial ? [] : $enabledFeatureIds))
            ->where('key', '!=', 'clinic-store')
            ->orderBy('price')
            ->orderBy('name')
            ->get()
            ->map(function (Feature $feature) use ($enabledFeatureIds, $currentPackageFeatureIds, $isTrial, $isAwaitingKyc): array {
                $isEnabled = ! $isTrial && in_array($feature->id, $enabledFeatureIds, true);
                $inCurrentPackage = ! $isTrial && in_array($feature->id, $currentPackageFeatureIds, true);

                return [
                    'id' => $feature->id,
                    'name' => $feature->name,
                    'key' => $feature->key,
                    'description' => $feature->description,
                    'price' => (float) $feature->price,
                    'price_type' => $feature->price_type ?? 'monthly',
                    'is_one_time' => $feature->price_type === 'one_time',
                    'is_enabled' => $isEnabled,
                    'in_current_package' => $inCurrentPackage,
                    'can_purchase' => ! $isTrial && ! $isAwaitingKyc && ! $isEnabled && (float) $feature->price > 0,
                    'bundleable' => (float) $feature->price > 0,
                ];
            })
            ->values()
            ->all();

        return array_merge($overview, [
            'packages' => $packages,
            'features' => $features,
        ]);
    }

    /**
     * Create a renewal invoice (with BillingService date/overlap validations) and initiate Paymob payment.
     *
     * @return array{success: bool, message: string, redirect_url?: string, billing?: ClinicBilling}
     */
    /**
     * A clinic the platform administration stopped by hand (not for an ended subscription)
     * cannot pay its way back: the stop may be for another reason, so it contacts the admin.
     */
    private function assertNotStoppedByAdmin(Clinic $clinic): void
    {
        $fresh = $clinic->fresh() ?? $clinic;
        if (\App\Support\ClinicSuspension::isStoppedByAdmin($fresh)) {
            throw ValidationException::withMessages([
                'clinic' => __('العيادة موقوفة من إدارة المنصة، برجاء التواصل مع الإدارة.'),
            ]);
        }
    }

    public function initiateRenewalCheckout(Clinic $clinic, array $data, ClinicStaff $actor): array
    {
        $this->assertNotStoppedByAdmin($clinic);
        $monthsCount = max(1, min(120, (int) ($data['months_count'] ?? 1)));
        $paymentMethod = $this->normalizePaymentMethod((string) ($data['payment_method'] ?? 'card'));
        $this->assertPaymentMethodEnabled($paymentMethod);

        $billing = $this->runClinicTransaction($clinic, function (Clinic $lockedClinic) use ($data, $monthsCount, $paymentMethod, $actor): ClinicBilling {
            $paidSubscription = $this->resolveLatestPaidSubscription($lockedClinic);
            $package = $paidSubscription?->package
                ?? $lockedClinic->currentPackage()
                ?? Package::where('is_active', true)->orderBy('id')->first();

            if (! $package) {
                throw ValidationException::withMessages([
                    'package' => __('لا توجد باقة نشطة مربوطة بالعيادة حالياً.'),
                ]);
            }

            $suggestedStart = $this->resolveSuggestedStartDate($lockedClinic, $paidSubscription);
            $startsAt = ! empty($data['starts_at'])
                ? Carbon::parse((string) $data['starts_at'])->startOfDay()
                : $suggestedStart;

            if ($lockedClinic->starts_at && $startsAt->lt(Carbon::parse($lockedClinic->starts_at)->startOfDay())) {
                throw ValidationException::withMessages([
                    'starts_at' => "تاريخ بداية التجديد ({$startsAt->format('Y-m-d')}) لا يمكن أن يسبق تاريخ بداية اشتراك العيادة بالمنصة ({$lockedClinic->starts_at->format('Y-m-d')}).",
                ]);
            }

            $paidEnd = $paidSubscription?->effectiveEndsAt();
            if ($paidEnd && $startsAt->lt($paidEnd) && $paidEnd->gt(now()->startOfDay())) {
                throw ValidationException::withMessages([
                    'starts_at' => "تاريخ بداية التجديد يجب أن يبدأ من نهاية الاشتراك الحالي ({$paidEnd->format('Y-m-d')}) أو بعده لتجنب التداخل.",
                ]);
            }

            $endsAt = $startsAt->copy()->addMonths($monthsCount);

            $this->cancelUncapturedSelfServicePendingInvoices($lockedClinic->id);
            $this->assertNoOverlap($lockedClinic->id, $startsAt, $endsAt);

            $details = $this->billingService->getClinicPackageDetails($lockedClinic);
            $monthlyPrice = (float) ($details['monthly_price'] > 0 ? $details['monthly_price'] : $package->price);
            if ($monthlyPrice <= 0) {
                throw ValidationException::withMessages([
                    'amount' => __('قيمة الاشتراك الشهري يجب أن تكون أكبر من صفر لإتمام الدفع الإلكتروني.'),
                ]);
            }

            $grossAmount = round($monthlyPrice * $monthsCount, 2);

            return $this->createPendingBillingRecord($lockedClinic, [
                'package_id' => $package->id,
                'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
                'activation_mode' => 'after_current',
                'renewed_from_billing_id' => ($paidSubscription && ! $this->hasRenewalChild($paidSubscription->id)) ? $paidSubscription->id : null,
                'amount' => $monthlyPrice,
                'billing_cycle' => 'monthly',
                'starts_at' => $startsAt->toDateString(),
                'ends_at' => $endsAt->toDateString(),
                'months_count' => $monthsCount,
                'gross_amount' => $grossAmount,
                'net_amount' => $grossAmount,
                'payment_method' => $paymentMethod,
                'initiated_by_staff_id' => $actor->id,
                'collection_reason' => "self_service:renewal|mode:after_current|staff:{$actor->id}",
                'activation_metadata' => [
                    'operation' => 'renewal',
                    'activation_mode' => 'after_current',
                    'staff_id' => $actor->id,
                ],
            ]);
        });

        return $this->initiatePaymobForBilling($clinic, $billing, $paymentMethod, $actor);
    }

    /**
     * Create a package switch/subscription invoice (after_current or immediate with explicit acknowledgement)
     * and initiate Paymob checkout.
     *
     * @return array{success: bool, message: string, redirect_url?: string, billing?: ClinicBilling}
     */
    public function initiatePackageSwitchCheckout(Clinic $clinic, array $data, ClinicStaff $actor): array
    {
        $this->assertNotStoppedByAdmin($clinic);
        $isTrialConversion = $clinic->isTrial();
        $packageId = (int) ($data['package_id'] ?? 0);
        $monthsCount = max(1, min(120, (int) ($data['months_count'] ?? 1)));
        $activationMode = $isTrialConversion
            ? 'immediate'
            : (string) ($data['activation_mode'] ?? 'after_current');

        if (! in_array($activationMode, ['after_current', 'immediate'], true)) {
            throw ValidationException::withMessages([
                'activation_mode' => __('توقيت تفعيل الباقة المحدد غير صالح.'),
            ]);
        }

        if (! $isTrialConversion && $activationMode === 'immediate' && empty($data['acknowledge_no_refund'])) {
            throw ValidationException::withMessages([
                'acknowledge_no_refund' => __('يجب الإقرار والموافقة على أن المنصة غير مسؤولة عن أي فرق مالي عن المدة المتبقية قبل التفعيل الفوري.'),
            ]);
        }

        $paymentMethod = $this->normalizePaymentMethod((string) ($data['payment_method'] ?? 'card'));
        $this->assertPaymentMethodEnabled($paymentMethod);

        $package = Package::active()->with('features:id,price,price_type')->findOrFail($packageId);
        if ((float) $package->price <= 0) {
            throw ValidationException::withMessages([
                'package_id' => __('سعر الباقة المختارة غير صالح للدفع الإلكتروني.'),
            ]);
        }

        // Add-ons in the same invoice as the package are for the trial conversion only; a live
        // clinic keeps buying add-ons on their own invoices, as before.
        $requestedAddonIds = $isTrialConversion
            ? array_values(array_unique(array_filter(array_map(
                'intval',
                is_array($data['addon_feature_ids'] ?? null) ? $data['addon_feature_ids'] : []
            ))))
            : [];

        $billing = $this->runClinicTransaction($clinic, function (Clinic $lockedClinic) use ($package, $monthsCount, $activationMode, $paymentMethod, $actor, $isTrialConversion, $requestedAddonIds): ClinicBilling {
            $paidSubscription = $this->resolveLatestPaidSubscription($lockedClinic);
            $newPackageFeatureIds = $package->features->pluck('id')->map(fn ($id) => (int) $id)->all();

            // Optional add-on features bundled in the same checkout (excluding those already inside the package)
            $bundledAddonIds = [];
            $bundledMonthlyAddonsSum = 0.0;
            $bundledOneTimeAddonsSum = 0.0;

            $candidateAddonIds = array_values(array_diff($requestedAddonIds, $newPackageFeatureIds));
            if ($candidateAddonIds !== []) {
                $addonFeatures = Feature::active()
                    ->where('key', '!=', 'clinic-store')
                    ->whereIn('id', $candidateAddonIds)
                    ->get(['id', 'price', 'price_type']);

                foreach ($addonFeatures as $addonFeature) {
                    $addonPrice = (float) $addonFeature->price;
                    if ($addonPrice <= 0) {
                        continue;
                    }
                    $bundledAddonIds[] = (int) $addonFeature->id;
                    if ($addonFeature->price_type === 'one_time') {
                        $bundledOneTimeAddonsSum += $addonPrice;
                    } else {
                        $bundledMonthlyAddonsSum += $addonPrice;
                    }
                }
            }

            // Extra recurring monthly features currently active on the clinic that are NOT part of the new package
            $excludeFeatureIds = array_values(array_unique(array_merge($newPackageFeatureIds, $bundledAddonIds)));
            $extraMonthlySum = $isTrialConversion
                ? 0.0
                : (float) ClinicFeature::withoutGlobalScopes()
                    ->where('clinic_id', $lockedClinic->id)
                    ->where('is_enabled', true)
                    ->whereNotIn('feature_id', $excludeFeatureIds ?: [0])
                    ->with('feature:id,price_type')
                    ->get()
                    ->sum(function (ClinicFeature $cf): float {
                        if ($cf->feature && $cf->feature->price_type === 'one_time') {
                            return 0.0;
                        }

                        return (float) $cf->price;
                    });

            // An add-on first bought with the trial package has no invoice of its own. It is
            // charged above with the other extras, so it stays on after this switch.
            if (! $isTrialConversion) {
                $bundledAddonIds = $this->carriedBundledAddonIds($lockedClinic->id, $excludeFeatureIds);
            }

            $monthlyPrice = round((float) $package->price + $extraMonthlySum + $bundledMonthlyAddonsSum, 2);
            $grossAmount = round(($monthlyPrice * $monthsCount) + $bundledOneTimeAddonsSum, 2);

            $startsAt = $activationMode === 'immediate'
                ? now()->startOfDay()
                : $this->resolveSuggestedStartDate($lockedClinic, $paidSubscription);
            $endsAt = $startsAt->copy()->addMonths($monthsCount);

            $this->cancelUncapturedSelfServicePendingInvoices($lockedClinic->id);

            if (! $isTrialConversion && $activationMode === 'after_current') {
                $this->assertNoOverlap($lockedClinic->id, $startsAt, $endsAt);
            }

            return $this->createPendingBillingRecord($lockedClinic, [
                'package_id' => $package->id,
                'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
                'activation_mode' => $activationMode,
                'amount' => $monthlyPrice,
                'billing_cycle' => 'monthly',
                'starts_at' => $startsAt->toDateString(),
                'ends_at' => $endsAt->toDateString(),
                'months_count' => $monthsCount,
                'gross_amount' => $grossAmount,
                'net_amount' => $grossAmount,
                'payment_method' => $paymentMethod,
                'initiated_by_staff_id' => $actor->id,
                'collection_reason' => ($isTrialConversion ? 'self_service:trial_conversion' : 'self_service:package_switch')."|mode:{$activationMode}|staff:{$actor->id}",
                'activation_metadata' => [
                    'operation' => 'package_switch',
                    'trial_conversion' => $isTrialConversion,
                    'activation_mode' => $activationMode,
                    'acknowledge_no_refund' => ! $isTrialConversion && $activationMode === 'immediate',
                    'addon_feature_ids' => $bundledAddonIds,
                    'bundled_monthly_addons_total' => round($bundledMonthlyAddonsSum, 2),
                    'bundled_one_time_total' => round($bundledOneTimeAddonsSum, 2),
                    'staff_id' => $actor->id,
                ],
            ]);
        });

        return $this->initiatePaymobForBilling($clinic, $billing, $paymentMethod, $actor);
    }

    /**
     * Create an add-on feature invoice (one_time or monthly) and initiate Paymob checkout.
     *
     * @return array{success: bool, message: string, redirect_url?: string, billing?: ClinicBilling}
     */
    public function initiateFeatureCheckout(Clinic $clinic, array $data, ClinicStaff $actor): array
    {
        $this->assertNotStoppedByAdmin($clinic);

        if ($clinic->isTrial() || $clinic->isAwaitingKycActivation()) {
            throw ValidationException::withMessages([
                'feature_id' => __('لا يمكن شراء ميزة إضافية منفردة بدون باقة في الحساب التجريبي؛ يرجى اختيار باقة أولاً ويمكنك إضافة المميزات معها في نفس الفاتورة.'),
            ]);
        }
        $featureId = (int) ($data['feature_id'] ?? 0);
        $paymentMethod = $this->normalizePaymentMethod((string) ($data['payment_method'] ?? 'card'));
        $this->assertPaymentMethodEnabled($paymentMethod);

        $feature = Feature::active()->findOrFail($featureId);
        if ((float) $feature->price <= 0) {
            throw ValidationException::withMessages([
                'feature_id' => __('هذه الميزة لا تتطلب سداداً إلكترونياً عبر هذه الشاشة.'),
            ]);
        }

        $isOneTime = $feature->price_type === 'one_time';
        $monthsCount = $isOneTime ? 0 : max(1, min(120, (int) ($data['months_count'] ?? 1)));

        $billing = $this->runClinicTransaction($clinic, function (Clinic $lockedClinic) use ($feature, $isOneTime, $monthsCount, $paymentMethod, $actor): ClinicBilling {
            $alreadyEnabled = ClinicFeature::withoutGlobalScopes()
                ->where('clinic_id', $lockedClinic->id)
                ->where('feature_id', $feature->id)
                ->where('is_enabled', true)
                ->exists();

            if ($alreadyEnabled) {
                throw ValidationException::withMessages([
                    'feature_id' => "الميزة '{$feature->name}' مفعّلة بالفعل في عيادتك.",
                ]);
            }

            $this->cancelUncapturedSelfServicePendingInvoices($lockedClinic->id);

            $paidSubscription = $this->resolveLatestPaidSubscription($lockedClinic);
            $unitPrice = (float) $feature->price;
            $grossAmount = $isOneTime ? $unitPrice : round($unitPrice * $monthsCount, 2);
            $startsAt = now()->startOfDay();
            $endsAt = $isOneTime ? null : $startsAt->copy()->addMonths($monthsCount);

            return $this->createPendingBillingRecord($lockedClinic, [
                'package_id' => $paidSubscription?->package_id,
                'feature_id' => $feature->id,
                'invoice_type' => ClinicBilling::TYPE_ADDON,
                'activation_mode' => 'immediate',
                'amount' => $unitPrice,
                'billing_cycle' => $isOneTime ? ClinicBilling::CYCLE_ONE_TIME : ClinicBilling::CYCLE_MONTHLY,
                'starts_at' => $startsAt->toDateString(),
                'ends_at' => $endsAt?->toDateString(),
                'months_count' => $monthsCount,
                'gross_amount' => $grossAmount,
                'net_amount' => $grossAmount,
                'payment_method' => $paymentMethod,
                'initiated_by_staff_id' => $actor->id,
                'collection_reason' => "self_service:feature_addon|mode:immediate|staff:{$actor->id}",
                'activation_metadata' => [
                    'operation' => 'feature_addon',
                    'feature_id' => $feature->id,
                    'price_type' => $feature->price_type,
                    'staff_id' => $actor->id,
                ],
            ]);
        });

        return $this->initiatePaymobForBilling($clinic, $billing, $paymentMethod, $actor);
    }

    /**
     * Save doctor practice license & syndicate KYC documents submitted from the Doctor Subscription screen.
     *
     * @param  array{medical_syndicate_number: string, medical_license_number: string}  $validated
     * @param  array{syndicate_card: mixed, medical_license: mixed, facility_license: mixed}  $files
     */
    public function submitDoctorKyc(Clinic $clinic, array $validated, array $files, ClinicStaff $actor): ClinicStaff
    {
        $uploader = app(\App\Services\FileUploadService::class);

        $doctor = $this->tenantManager->runForRequiredClinic((int) $clinic->id, function () use ($clinic, $validated, $files, $uploader): ClinicStaff {
            $doctor = $clinic->doctorOwner();
            if (! $doctor) {
                throw ValidationException::withMessages([
                    'kyc' => __('لم يتم العثور على حساب الطبيب المالك لهذه العيادة.'),
                ]);
            }

            // Approved papers are changed only by the admin; the doctor uploads here only while
            // the papers are not approved yet (pending or rejected).
            if ($doctor->kyc_status === 'approved') {
                throw ValidationException::withMessages([
                    'kyc' => __('أوراق النقابة معتمدة بالفعل. لتعديلها تواصل مع إدارة المنصة.'),
                ]);
            }

            $fileMap = [
                'syndicate_card' => ['column' => 'syndicate_card_path', 'folder' => 'kyc/syndicate', 'required' => true, 'label' => __('كارنيه النقابة')],
                'medical_license' => ['column' => 'medical_license_path', 'folder' => 'kyc/licenses', 'required' => true, 'label' => __('ترخيص مزاولة المهنة')],
                'facility_license' => ['column' => 'facility_license_path', 'folder' => 'kyc/facilities', 'required' => false, 'label' => __('ترخيص المنشأة')],
            ];

            $missingErrors = [];
            foreach ($fileMap as $key => $meta) {
                $uploaded = $files[$key] ?? null;
                if ($meta['required'] && ! $uploaded && empty($doctor->{$meta['column']})) {
                    $missingErrors[$key] = __('يرجى إرفاق :doc.', ['doc' => $meta['label']]);
                }
            }
            if ($missingErrors !== []) {
                throw ValidationException::withMessages($missingErrors);
            }

            $updates = [
                'medical_syndicate_number' => trim((string) $validated['medical_syndicate_number']),
                'medical_license_number' => trim((string) $validated['medical_license_number']),
            ];

            foreach ($fileMap as $key => $meta) {
                $uploaded = $files[$key] ?? null;
                if ($uploaded instanceof \Illuminate\Http\UploadedFile) {
                    $oldPath = $doctor->{$meta['column']};
                    $updates[$meta['column']] = $uploader->uploadPrivate($uploaded, $meta['folder']);
                    if (! empty($oldPath)) {
                        try {
                            $uploader->deletePrivate($oldPath);
                        } catch (\Throwable) {
                        }
                    }
                }
            }

            $updates['kyc_status'] = 'pending';
            $updates['kyc_notes'] = null;

            $doctor->update($updates);

            app(\App\Services\ActivityLogService::class)->log(
                $clinic->id,
                'doctor_kyc_submitted_self_service',
                "قام الطبيب '{$doctor->name}' برفع أوراق النقابة والترخيص لمراجعة الإدارة.",
                $doctor
            );

            return $doctor->fresh();
        });

        \Modules\Clinic\Services\DoctorKycService::forgetStatsCache();

        try {
            if (class_exists(\Modules\Notification\Services\AdminNotificationService::class)) {
                app(\Modules\Notification\Services\AdminNotificationService::class)->sendToAdmins(
                    title: "أوراق نقابة جاهزة للمراجعة ({$clinic->name})",
                    message: "رفع الطبيب '{$doctor->name}' أوراق النقابة والترخيص لعيادة '{$clinic->name}' للمراجعة والاعتماد.",
                    url: "/ar/admin/doctor-kyc?clinic_id={$clinic->id}",
                    icon: 'id-card',
                    color: 'info',
                    type: 'subscription_alert',
                    extra: ['clinic_id' => $clinic->id, 'doctor_id' => $doctor->id],
                );
            }
        } catch (\Throwable) {
        }

        return $doctor;
    }

    /**
     * Return enabled platform Paymob methods (card / wallet).
     *
     * @return array<int, array{id: string, title: string, subtitle: string, icon: string}>
     */
    public function getPlatformPaymentMethods(): array
    {
        $config = PlatformPaymentGateway::where('gateway_name', 'paymob')
            ->where('is_active', true)
            ->first();

        if (! $config || ! $config->isConfigured()) {
            return [];
        }

        $methods = [];
        if (! empty($config->integration_id_card)) {
            $methods[] = [
                'id' => 'card',
                'title' => __('البطاقة البنكية (Visa / Mastercard / Meeza)'),
                'subtitle' => __('دفع إلكتروني مؤمن عبر بوابة Paymob للمنصة'),
                'icon' => 'credit_card',
            ];
        }

        if (! empty($config->integration_id_wallet)) {
            $methods[] = [
                'id' => 'wallet',
                'title' => __('المحفظة الإلكترونية (Vodafone / Orange / Etisalat / WE)'),
                'subtitle' => __('خصم لحظي مباشر عبر رقم المحفظة'),
                'icon' => 'account_balance_wallet',
            ];
        }

        return $methods;
    }

    /**
     * Resolve a billing invoice inside the clinic's tenant database for display/status checks.
     */
    public function findClinicBilling(Clinic $clinic, int $billingId): ?ClinicBilling
    {
        return $this->tenantManager->runInDatabase($clinic->getDatabaseName(), function () use ($clinic, $billingId): ?ClinicBilling {
            return ClinicBilling::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->whereKey($billingId)
                ->with(['package:id,name', 'feature:id,name'])
                ->first();
        });
    }

    private function initiatePaymobForBilling(Clinic $clinic, ClinicBilling $billing, string $paymentMethod, ClinicStaff $actor): array
    {
        $gateway = $this->paymentManager->forPlatform('paymob');
        $platformConfig = PlatformPaymentGateway::where('gateway_name', 'paymob')->where('is_active', true)->first();
        $currency = strtoupper((string) ($platformConfig?->currency ?: 'EGP'));

        $doctorOwner = $clinic->doctorOwner();
        $rawName = trim((string) ($doctorOwner?->name ?: $actor->name ?: $clinic->doctor_name ?: $clinic->name));
        $nameParts = preg_split('/\s+/u', $rawName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($nameParts) < 2) {
            $rawName = trim($rawName.' Dlinic');
        }

        $rawEmail = trim((string) ($doctorOwner?->email ?: $actor->email ?: $clinic->doctor_email));
        $email = filter_var($rawEmail, FILTER_VALIDATE_EMAIL) !== false
            ? $rawEmail
            : "clinic-{$clinic->id}@dlinic.local";

        $rawPhone = preg_replace('/[^0-9+]/', '', (string) ($doctorOwner?->phone ?: $actor->phone ?: $clinic->doctor_phone)) ?? '';
        if (! preg_match('/^\+?[0-9]{8,15}$/', $rawPhone)) {
            $rawPhone = '01000000000';
        }

        $amount = (float) ($billing->net_amount > 0 ? $billing->net_amount : $billing->amount);

        $payload = new PaymentPayload(
            amount: $amount,
            currency: $currency,
            orderId: "billing:{$clinic->id}:{$billing->id}",
            clinicId: (int) $clinic->id,
            customerName: $rawName,
            customerEmail: $email,
            customerPhone: $rawPhone,
            paymentMethodType: $paymentMethod,
            redirectUrl: route('mobile.doctor-admin.subscription.payment-return', [
                'billing_id' => $billing->id,
                'clinic_id' => $clinic->id,
            ]),
        );

        $response = $gateway->initiatePayment($payload);

        if (! $response->isSuccess || empty($response->redirectUrl)) {
            // Only mark failed if Paymob didn't return an order ID (avoid hiding an unknown outcome)
            if (empty($response->rawData['initiation_outcome_unknown'])) {
                $this->tenantManager->runForRequiredClinic((int) $clinic->id, function () use ($billing): void {
                    $billing->update(['payment_status' => 'failed']);
                });
            }

            return [
                'success' => false,
                'message' => $response->message ?: __('تعذر بدء عملية الدفع عبر Paymob للمنصة.'),
                'billing' => $billing,
            ];
        }

        if (! empty($response->gatewayOrderId)) {
            $this->tenantManager->runForRequiredClinic((int) $clinic->id, function () use ($billing, $response): void {
                $conn = $billing->getConnectionName();
                if (Schema::connection($conn)->hasColumn('clinic_billing', 'paymob_order_id')) {
                    $billing->update(['paymob_order_id' => (string) $response->gatewayOrderId]);
                }
            });
        }

        return [
            'success' => true,
            'message' => __('تم تجهيز رابط الدفع عبر Paymob بنجاح.'),
            'redirect_url' => $response->redirectUrl,
            'billing' => $billing->fresh(),
        ];
    }

    private function runClinicTransaction(Clinic $clinic, callable $callback): mixed
    {
        return $this->tenantManager->runForRequiredClinic((int) $clinic->id, function () use ($clinic, $callback) {
            $conn = (new ClinicBilling)->getConnectionName();

            return DB::connection($conn)->transaction(function () use ($clinic, $callback) {
                $lockedClinic = Clinic::query()->whereKey($clinic->id)->firstOrFail();

                return $callback($lockedClinic);
            });
        });
    }

    private function resolveLatestPaidSubscription(Clinic $clinic): ?ClinicBilling
    {
        return ClinicBilling::withoutGlobalScopes()
            ->subscriptions()
            ->where('clinic_id', $clinic->id)
            ->where('payment_status', 'paid')
            ->with('package:id,name,price,billing_cycle')
            ->orderByDesc('ends_at')
            ->orderByDesc('id')
            ->get()
            // Latest by the date the period really ends: an invoice paid during the trial runs
            // from the KYC approval day (activation_metadata), not from its own dates.
            ->sortByDesc(fn (ClinicBilling $billing): string => ($billing->effectiveEndsAt()?->toDateString() ?? '0000-00-00')
                .'#'.str_pad((string) $billing->id, 12, '0', STR_PAD_LEFT))
            ->first();
    }

    /**
     * Add-ons the clinic still has on that were bought inside a package invoice (the trial
     * conversion) and are not part of the new package.
     *
     * @param  array<int, int>  $newPackageFeatureIds
     * @return array<int, int>
     */
    private function carriedBundledAddonIds(int $clinicId, array $newPackageFeatureIds): array
    {
        $bundledIds = ClinicBilling::withoutGlobalScopes()
            ->subscriptions()
            ->where('clinic_id', $clinicId)
            ->where('payment_status', 'paid')
            ->where('activation_metadata', 'like', '%addon_feature_ids%')
            ->get(['id', 'activation_metadata'])
            ->flatMap(fn (ClinicBilling $billing): array => is_array($billing->activation_metadata['addon_feature_ids'] ?? null)
                ? array_map('intval', $billing->activation_metadata['addon_feature_ids'])
                : [])
            ->unique()
            ->diff($newPackageFeatureIds)
            ->values()
            ->all();

        if ($bundledIds === []) {
            return [];
        }

        return ClinicFeature::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where('is_enabled', true)
            ->whereIn('feature_id', $bundledIds)
            ->pluck('feature_id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    private function resolveSuggestedStartDate(Clinic $clinic, ?ClinicBilling $paidSubscription): Carbon
    {
        $today = now()->startOfDay();
        $endRef = $paidSubscription?->effectiveEndsAt() ?? $clinic->ends_at;

        if ($endRef) {
            $endDate = Carbon::parse($endRef)->startOfDay();
            if ($endDate->gt($today)) {
                return $endDate;
            }
        }

        return $today;
    }

    private function hasRenewalChild(int $billingId): bool
    {
        return ClinicBilling::withoutGlobalScopes()
            ->subscriptions()
            ->where('renewed_from_billing_id', $billingId)
            ->exists();
    }

    private function cancelUncapturedSelfServicePendingInvoices(int $clinicId): void
    {
        ClinicBilling::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where('payment_status', 'pending')
            ->whereNull('paymob_transaction_id')
            ->where('collection_reason', 'like', 'self_service:%')
            ->lockForUpdate()
            ->get()
            ->each(function (ClinicBilling $stale): void {
                $stale->update(['payment_status' => 'failed']);
            });
    }

    private function assertNoOverlap(int $clinicId, Carbon $startsAt, Carbon $endsAt): void
    {
        $newStart = $startsAt->copy()->startOfDay();
        $newEnd = $endsAt->copy()->startOfDay();

        $existingSubscriptions = ClinicBilling::withoutGlobalScopes()
            ->subscriptions()
            ->where('clinic_id', $clinicId)
            ->whereIn('payment_status', ['paid', 'pending'])
            ->whereNotNull('starts_at')
            ->whereNotNull('ends_at')
            ->lockForUpdate()
            ->get(['id', 'starts_at', 'ends_at', 'activation_metadata']);

        foreach ($existingSubscriptions as $existing) {
            // An invoice paid during the trial covers its period from the KYC approval day.
            $existingStart = $existing->effectiveStartsAt() ?? Carbon::parse($existing->starts_at)->startOfDay();
            $existingEnd = $existing->effectiveEndsAt() ?? Carbon::parse($existing->ends_at)->startOfDay();

            if ($existingStart->lt($newEnd) && $existingEnd->gt($newStart)) {
                throw ValidationException::withMessages([
                    'starts_at' => "فترة الفاتورة ({$newStart->format('Y-m-d')} إلى {$newEnd->format('Y-m-d')}) تتداخل مع فاتورة اشتراك أخرى مسجلة للعيادة ({$existingStart->format('Y-m-d')} إلى {$existingEnd->format('Y-m-d')}).",
                ]);
            }
        }
    }

    private function createPendingBillingRecord(Clinic $clinic, array $attributes): ClinicBilling
    {
        $conn = (new ClinicBilling)->getConnectionName();
        $optionalColumns = [
            'activation_mode',
            'payment_method',
            'paymob_order_id',
            'initiated_by_staff_id',
            'activation_metadata',
        ];

        $payload = array_merge([
            'clinic_id' => $clinic->id,
            'auto_renew' => false,
            'discount_percent' => 0,
            'discount_amount' => 0,
            'payment_status' => 'pending',
        ], $attributes);

        foreach ($optionalColumns as $column) {
            if (array_key_exists($column, $payload) && ! Schema::connection($conn)->hasColumn('clinic_billing', $column)) {
                unset($payload[$column]);
            }
        }

        return ClinicBilling::create($payload);
    }

    private function normalizePaymentMethod(string $method): string
    {
        return match (strtolower(trim($method))) {
            'wallet', 'paymob_wallet' => 'wallet',
            default => 'card',
        };
    }

    private function assertPaymentMethodEnabled(string $method): void
    {
        $availableIds = array_column($this->getPlatformPaymentMethods(), 'id');
        if ($availableIds === []) {
            throw ValidationException::withMessages([
                'payment_method' => __('بوابة الدفع الإلكتروني للمنصة (Paymob) غير مفعلة أو غير مكتملة الإعدادات حالياً.'),
            ]);
        }

        if (! in_array($method, $availableIds, true)) {
            throw ValidationException::withMessages([
                'payment_method' => __('وسيلة الدفع المختارة غير متاحة حالياً في إعدادات المنصة.'),
            ]);
        }
    }
}
