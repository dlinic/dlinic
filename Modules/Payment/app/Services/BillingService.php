<?php

namespace Modules\Payment\Services;

use App\Models\ActivityLog;
use App\Models\Clinic;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\Tenancy\TenantManager;
use App\Support\IndexableDate;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\Package;
use Modules\Payment\Models\ClinicBilling;
use Modules\Payment\Models\Payment;

class BillingService
{
    protected ActivityLogService $activityLogService;

    public function __construct(ActivityLogService $activityLogService)
    {
        $this->activityLogService = $activityLogService;
    }

    /**
     * Get paginated clinic subscriptions & invoices.
     */
    public function getPaginatedSubscriptions(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $tenantManager = app(TenantManager::class);

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $query = ClinicBilling::query()
                ->select([
                    'id', 'clinic_id', 'package_id', 'feature_id', 'invoice_type',
                    'renewed_from_billing_id', 'billing_cycle', 'months_count', 'starts_at', 'ends_at',
                    'amount', 'gross_amount', 'discount_percent', 'discount_amount',
                    'net_amount', 'payment_status', 'payment_reference', 'paymob_transaction_id', 'collection_reason',
                    'collected_by', 'collected_at', 'created_at',
                ])
                ->with([
                    'clinic:id,name,slug',
                    'package:id,name',
                    'feature:id,name',
                    'collector:id,name',
                ])
                ->withExists('renewal');

            if (! empty($filters['search'])) {
                $search = $filters['search'];
                $matchingClinicIds = Clinic::idsMatchingSearch((string) $search);
                $query->where(function ($q) use ($search, $matchingClinicIds) {
                    $q->whereIn('clinic_id', $matchingClinicIds)
                    ->orWhereHas('package', function ($pq) use ($search) {
                        $pq->where('name', 'like', "%{$search}%");
                    })->orWhereHas('feature', function ($fq) use ($search) {
                        $fq->where('name', 'like', "%{$search}%");
                    });
                });
            }

            if (! empty($filters['clinic_id'])) {
                $query->where('clinic_id', $filters['clinic_id']);
            }
            if (! empty($filters['package_id'])) {
                $query->where('package_id', $filters['package_id']);
            }
            if (! empty($filters['invoice_type'])) {
                $query->where('invoice_type', $filters['invoice_type']);
            }
            if (! empty($filters['billing_cycle'])) {
                $query->where('billing_cycle', $filters['billing_cycle']);
            }
            if (! empty($filters['payment_status'])) {
                $query->where('payment_status', $filters['payment_status']);
            }
            if (! empty($filters['from_date'])) {
                IndexableDate::nextDay($filters['from_date']) !== null
                    ? $query->where('starts_at', '>=', $filters['from_date'])
                    : $query->whereDate('starts_at', '>=', $filters['from_date']);
            }
            if (! empty($filters['to_date'])) {
                $nextDate = IndexableDate::nextDay($filters['to_date']);
                $nextDate !== null
                    ? $query->where('starts_at', '<', $nextDate)
                    : $query->whereDate('starts_at', '<=', $filters['to_date']);
            }

            return $query->latest('id')->paginate($perPage)->withQueryString();
        }

        $targetDatabases = null;
        if (! empty($filters['clinic_id'])) {
            $targetClinic = Clinic::select(['id', 'database_name'])->find((int) $filters['clinic_id']);
            $targetDatabases = $targetClinic ? [$targetClinic->getDatabaseName()] : [];
        }

        $matchingClinicIds = null;
        $matchingPackageIds = null;
        $matchingFeatureIds = null;
        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $matchingClinicIds = Clinic::query()
                ->where('name', 'like', "%{$search}%")
                ->orWhere('doctor_name', 'like', "%{$search}%")
                ->pluck('id')->all();
            $matchingPackageIds = Package::query()->where('name', 'like', "%{$search}%")->pluck('id')->all();
            $matchingFeatureIds = \Modules\Clinic\Models\Feature::query()->where('name', 'like', "%{$search}%")->pluck('id')->all();
        }

        $subscriptions = $tenantManager->paginateAcrossDatabases(
            queryFactory: function () use ($filters, $matchingClinicIds, $matchingPackageIds, $matchingFeatureIds) {
                $query = ClinicBilling::withoutGlobalScopes()
                    ->select([
                        'id', 'clinic_id', 'package_id', 'feature_id', 'invoice_type',
                        'renewed_from_billing_id', 'billing_cycle', 'months_count', 'starts_at', 'ends_at',
                        'amount', 'gross_amount', 'discount_percent', 'discount_amount',
                        'net_amount', 'payment_status', 'payment_reference', 'paymob_transaction_id', 'collection_reason',
                        'collected_by', 'collected_at', 'created_at',
                    ])
                    ->withExists('renewal');

                if ($matchingClinicIds !== null) {
                    $query->where(function ($q) use ($matchingClinicIds, $matchingPackageIds, $matchingFeatureIds): void {
                        $q->whereIn('clinic_id', $matchingClinicIds ?: [0])
                            ->orWhereIn('package_id', $matchingPackageIds ?: [0])
                            ->orWhereIn('feature_id', $matchingFeatureIds ?: [0]);
                    });
                }

                if (! empty($filters['clinic_id'])) {
                    $query->where('clinic_id', (int) $filters['clinic_id']);
                }
                if (! empty($filters['package_id'])) {
                    $query->where('package_id', (int) $filters['package_id']);
                }
                if (! empty($filters['invoice_type'])) {
                    $query->where('invoice_type', $filters['invoice_type']);
                }
                if (! empty($filters['billing_cycle'])) {
                    $query->where('billing_cycle', $filters['billing_cycle']);
                }
                if (! empty($filters['payment_status'])) {
                    $query->where('payment_status', $filters['payment_status']);
                }
                if (! empty($filters['from_date'])) {
                    IndexableDate::nextDay($filters['from_date']) !== null
                        ? $query->where('starts_at', '>=', $filters['from_date'])
                        : $query->whereDate('starts_at', '>=', $filters['from_date']);
                }
                if (! empty($filters['to_date'])) {
                    $nextDate = IndexableDate::nextDay($filters['to_date']);
                    $nextDate !== null
                        ? $query->where('starts_at', '<', $nextDate)
                        : $query->whereDate('starts_at', '<=', $filters['to_date']);
                }

                return $query;
            },
            perPage: $perPage,
            databases: $targetDatabases,
            orderBy: [['created_at', 'desc'], ['id', 'desc']]
        );

        $pageClinicIds = $subscriptions->getCollection()->pluck('clinic_id')->filter()->unique()->values()->all();
        $pagePackageIds = $subscriptions->getCollection()->pluck('package_id')->filter()->unique()->values()->all();
        $pageFeatureIds = $subscriptions->getCollection()->pluck('feature_id')->filter()->unique()->values()->all();

        $clinicsById = $pageClinicIds !== []
            ? Clinic::select(['id', 'name', 'slug'])->whereIn('id', $pageClinicIds)->get()->keyBy('id')
            : collect();
        $packagesById = $pagePackageIds !== []
            ? Package::select(['id', 'name'])->whereIn('id', $pagePackageIds)->get()->keyBy('id')
            : collect();
        $featuresById = $pageFeatureIds !== []
            ? \Modules\Clinic\Models\Feature::select(['id', 'name'])->whereIn('id', $pageFeatureIds)->get()->keyBy('id')
            : collect();

        foreach ($subscriptions->getCollection() as $sub) {
            $sub->setRelation('clinic', $clinicsById->get($sub->clinic_id));
            $sub->setRelation('package', $packagesById->get($sub->package_id));
            $sub->setRelation('feature', $featuresById->get($sub->feature_id));
        }

        return $subscriptions;
    }

    /**
     * Get clinic current package and active features price breakdown for invoice calculation.
     * Only extra Add-on features (NOT included in the package) are added to the package base price.
     */
    public function getClinicPackageDetails(Clinic $clinic, ?Package $selectedPackage = null): array
    {
        return app(TenantManager::class)->runInDatabase($clinic->getDatabaseName(), function () use ($clinic, $selectedPackage): array {
            $package = $selectedPackage ?? $clinic->currentPackage();
            if (! $package) {
                $package = Package::where('is_active', true)
                    ->select(['id', 'name', 'price', 'billing_cycle'])
                    ->first();
            }

            if ($package) {
                $package->load('features:id');
                $packageFeatureIds = $package->features->pluck('id')->all();
                $packageBasePrice = (float) $package->price;
            } else {
                $packageFeatureIds = [];
                $packageBasePrice = 0.0;
            }

            // Currently enabled features in clinic_features
            $activeClinicFeatures = ClinicFeature::select(['id', 'clinic_id', 'feature_id', 'price'])
                ->where('clinic_id', $clinic->id)
                ->where('is_enabled', true)
                ->with('feature:id,name,price_type')
                ->get();

            $activeFeaturesSum = 0.0;
            $featuresList = [];

            foreach ($activeClinicFeatures as $cf) {
                if ($cf->feature) {
                    $isIncludedInPackage = in_array($cf->feature_id, $packageFeatureIds);
                    $isOneTime = $cf->feature->price_type === 'one_time';
                    $featurePrice = (float) $cf->price;

                    // Add to monthly sum ONLY if feature is an extra recurring Add-on (not included in base package and not one_time)
                    if (! $isIncludedInPackage && ! $isOneTime) {
                        $activeFeaturesSum += $featurePrice;
                    }

                    $featuresList[] = [
                        'id' => $cf->feature->id,
                        'name' => $cf->feature->name,
                        'price' => $featurePrice,
                        'price_type' => $cf->feature->price_type,
                        'is_included_in_package' => $isIncludedInPackage,
                        'is_one_time' => $isOneTime,
                    ];
                }
            }

            $monthlyPrice = $packageBasePrice + $activeFeaturesSum;

            // Last subscription billing invoice for date overlap check (exclude one-time add-on invoices)
            // By the real end date: an invoice paid during the trial runs from the KYC approval day.
            $lastBilling = ClinicBilling::subscriptions()
                ->select(['id', 'clinic_id', 'ends_at', 'activation_metadata'])
                ->where('clinic_id', $clinic->id)
                ->latest('ends_at')
                ->get()
                ->sortByDesc(fn (ClinicBilling $billing): string => $billing->effectiveEndsAt()?->toDateString() ?? '0000-00-00')
                ->first();
            $lastBillingEndsAt = $lastBilling?->effectiveEndsAt()?->format('Y-m-d');

            return [
                'clinic_id' => $clinic->id,
                'clinic_name' => $clinic->name,
                'clinic_starts_at' => $clinic->starts_at ? $clinic->starts_at->format('Y-m-d') : null,
                'clinic_ends_at' => $clinic->ends_at ? $clinic->ends_at->format('Y-m-d') : null,
                'package_id' => $package ? $package->id : null,
                'package_name' => $package ? $package->name : 'باقة افتراضية',
                'package_base_price' => $packageBasePrice,
                'active_features' => $featuresList,
                'active_features_sum' => $activeFeaturesSum,
                'monthly_price' => $monthlyPrice,
                'billing_cycle' => $package ? $package->billing_cycle : 'monthly',
                'last_billing_ends_at' => $lastBillingEndsAt,
            ];
        });
    }

    /**
     * Store a new subscription invoice for a clinic.
     */
    public function storeSubscription(array $data): ClinicBilling
    {
        $clinicId = (int) $data['clinic_id'];

        return $this->runLockedClinicBillingTransaction($clinicId, function (?Clinic $clinic) use ($data): ClinicBilling {
            $details = $this->getClinicPackageDetails($clinic);

            $packageId = $data['package_id'] ?? $details['package_id'];
            $package = Package::select(['id', 'name', 'price', 'billing_cycle'])->findOrFail($packageId);
            if ((int) $details['package_id'] !== (int) $package->id) {
                $details = $this->getClinicPackageDetails($clinic, $package);
            }

            $startsAt = Carbon::parse($data['starts_at'])->startOfDay();
            $monthsCount = $this->subscriptionMonths($data['months_count'] ?? null);
            $endsAt = $startsAt->copy()->addMonths($monthsCount);

            // Clinic Subscription Range Validation: Invoice dates MUST fall within clinic's starts_at and ends_at
            if ($clinic->starts_at && $startsAt->lt(Carbon::parse($clinic->starts_at)->startOfDay())) {
                throw ValidationException::withMessages([
                    'starts_at' => "تاريخ بداية الفاتورة ({$startsAt->format('Y-m-d')}) لا يمكن أن يسبق تاريخ بداية اشتراك العيادة بالمنصة ({$clinic->starts_at->format('Y-m-d')}).",
                ]);
            }

            if ($clinic->ends_at && $endsAt->gt(Carbon::parse($clinic->ends_at)->startOfDay())) {
                throw ValidationException::withMessages([
                    'months_count' => "تاريخ نهاية الفاتورة المحسوب ({$endsAt->format('Y-m-d')}) يتجاوز تاريخ نهاية اشتراك العيادة الكلي بالمنصة ({$clinic->ends_at->format('Y-m-d')}).",
                ]);
            }

            // Validate actual half-open period overlap [starts_at, ends_at) under row lock
            $this->assertNoSubscriptionPeriodOverlap($clinic->id, $startsAt, $endsAt);

            // Calculation
            $monthlyPrice = $details['monthly_price'];
            $grossAmount = $monthlyPrice * $monthsCount;

            $discountPercent = ! empty($data['discount_percent']) ? (float) $data['discount_percent'] : 0.0;
            $discountAmount = ! empty($data['discount_amount']) ? (float) $data['discount_amount'] : 0.0;

            // Extract and run discount validation and calculation
            $discountResult = $this->calculateDiscount($grossAmount, $discountPercent, $discountAmount);
            $discountPercent = $discountResult['discount_percent'];
            $discountAmount = $discountResult['discount_amount'];
            $netAmount = $discountResult['net_amount'];

            $billingData = [
                'clinic_id' => $clinic->id,
                'package_id' => $package->id,
                'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
                'amount' => $monthlyPrice,
                'billing_cycle' => $package->billing_cycle ?? 'monthly',
                'starts_at' => $startsAt->toDateString(),
                'ends_at' => $endsAt->toDateString(),
                'auto_renew' => isset($data['auto_renew']) ? (bool) $data['auto_renew'] : false,
                'months_count' => $monthsCount,
                'discount_percent' => $discountPercent,
                'discount_amount' => $discountAmount,
                'gross_amount' => $grossAmount,
                'net_amount' => $netAmount,
                'payment_status' => $data['payment_status'] ?? 'pending',
            ];

            $billing = ClinicBilling::create($billingData);

            // Log Activity via Service
            $this->activityLogService->log(
                $clinic->id,
                'create_subscription_invoice',
                "تم إنشاء فاتورة اشتراك جديدة #{$billing->id} للعيادة '{$clinic->name}' لعدد {$monthsCount} شهور (صافي المبلغ: {$netAmount} ج.م - حالة الدفع: {$billing->payment_status}).",
                $billing
            );

            return $billing;
        });
    }

    /**
     * Update an existing subscription invoice.
     *
     * Separates historical/financial corrections from period changes:
     * - Non-date corrections on older invoices are allowed even when newer invoices exist.
     * - Period changes are checked for actual interval overlap against other subscription invoices.
     */
    public function updateSubscription(ClinicBilling $billing, array $data): ClinicBilling
    {
        $clinicId = $billing->clinic_id ? (int) $billing->clinic_id : null;

        return $this->runLockedClinicBillingTransaction($clinicId, function (?Clinic $clinic) use ($billing, $data): ClinicBilling {
            $lockedBilling = ClinicBilling::query()
                ->whereKey($billing->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertInvoiceCanBeEdited($lockedBilling);
            if ($lockedBilling->paymob_transaction_id) {
                throw ValidationException::withMessages([
                    'payment_status' => __('لا يمكن تعديل فاتورة مرتبطة بمعاملة Paymob؛ استخدم مسار الاسترداد المخصص.'),
                ]);
            }

            $startsAt = Carbon::parse($data['starts_at'])->startOfDay();

            $discountPercent = ! empty($data['discount_percent']) ? (float) $data['discount_percent'] : 0.0;
            $discountAmount = ! empty($data['discount_amount']) ? (float) $data['discount_amount'] : 0.0;

            if ($lockedBilling->isAddon()) {
                $unitPrice = (float) $lockedBilling->amount;
                $grossAmount = $unitPrice;
                $discountResult = $this->calculateDiscount($grossAmount, $discountPercent, $discountAmount);

                $lockedBilling->update([
                    'amount' => $unitPrice,
                    'starts_at' => $startsAt->toDateString(),
                    'ends_at' => null,
                    'auto_renew' => false,
                    'months_count' => 0,
                    'discount_percent' => $discountResult['discount_percent'],
                    'discount_amount' => $discountResult['discount_amount'],
                    'gross_amount' => $grossAmount,
                    'net_amount' => $discountResult['net_amount'],
                    'payment_status' => $data['payment_status'] ?? $lockedBilling->payment_status,
                ]);

                $this->activityLogService->log(
                    $lockedBilling->clinic_id,
                    'update_subscription_invoice',
                    "تم تعديل بيانات فاتورة الميزة الإضافية #{$lockedBilling->id} للعيادة بواسطة Master Admin.",
                    $lockedBilling
                );

                return $lockedBilling;
            }

            $monthsCount = $this->subscriptionMonths($data['months_count'] ?? null);
            $endsAt = $startsAt->copy()->addMonths($monthsCount);

            $originalStartsAt = $lockedBilling->starts_at ? Carbon::parse($lockedBilling->starts_at)->toDateString() : null;
            $originalEndsAt = $lockedBilling->ends_at ? Carbon::parse($lockedBilling->ends_at)->toDateString() : null;
            $periodChanged = $originalStartsAt !== $startsAt->toDateString()
                || $originalEndsAt !== $endsAt->toDateString();

            if ($clinic && $clinic->starts_at && $startsAt->lt(Carbon::parse($clinic->starts_at)->startOfDay())) {
                throw ValidationException::withMessages([
                    'starts_at' => "تاريخ بداية الفاتورة ({$startsAt->format('Y-m-d')}) يجب أن يكون أكبر من أو يساوي تاريخ بداية اشتراك العيادة بالمنصة ({$clinic->starts_at->format('Y-m-d')}).",
                ]);
            }

            if ($clinic && $clinic->ends_at && $endsAt->gt(Carbon::parse($clinic->ends_at)->startOfDay())) {
                throw ValidationException::withMessages([
                    'months_count' => "تاريخ نهاية الفاتورة المحسوب ({$endsAt->format('Y-m-d')}) يتجاوز تاريخ نهاية اشتراك العيادة الكلي بالمنصة ({$clinic->ends_at->format('Y-m-d')}).",
                ]);
            }

            // Only validate interval overlap when the billing period itself changes;
            // historical financial/status corrections remain permitted even if newer invoices exist.
            if ($periodChanged && $lockedBilling->clinic_id !== null) {
                $this->assertNoSubscriptionPeriodOverlap(
                    (int) $lockedBilling->clinic_id,
                    $startsAt,
                    $endsAt,
                    (int) $lockedBilling->id
                );
            }

            $monthlyPrice = (float) $lockedBilling->amount;
            $grossAmount = $monthlyPrice * $monthsCount;

            $discountPercent = ! empty($data['discount_percent']) ? (float) $data['discount_percent'] : 0.0;
            $discountAmount = ! empty($data['discount_amount']) ? (float) $data['discount_amount'] : 0.0;

            // Extract and run discount validation and calculation
            $discountResult = $this->calculateDiscount($grossAmount, $discountPercent, $discountAmount);
            $discountPercent = $discountResult['discount_percent'];
            $discountAmount = $discountResult['discount_amount'];
            $netAmount = $discountResult['net_amount'];

            $lockedBilling->update([
                'amount' => $monthlyPrice,
                'starts_at' => $startsAt->toDateString(),
                'ends_at' => $endsAt->toDateString(),
                'auto_renew' => isset($data['auto_renew']) ? (bool) $data['auto_renew'] : false,
                'months_count' => $monthsCount,
                'discount_percent' => $discountPercent,
                'discount_amount' => $discountAmount,
                'gross_amount' => $grossAmount,
                'net_amount' => $netAmount,
                'payment_status' => $data['payment_status'] ?? $lockedBilling->payment_status,
            ]);

            // Log Activity via Service
            $this->activityLogService->log(
                $lockedBilling->clinic_id,
                'update_subscription_invoice',
                "تم تعديل بيانات الفاتورة #{$lockedBilling->id} للعيادة بواسطة Master Admin.",
                $lockedBilling
            );

            return $lockedBilling;
        });
    }

    /**
     * Renew an existing clinic subscription by creating a new 1-month invoice at current package + active features price without discounts.
     * Supports either a pending renewal request (`request_renewal`) or a confirmed manual collection (`manual_collection`) with audit proof.
     */
    public function renewSubscription(ClinicBilling $billing, array $data = [], ?User $actor = null): ClinicBilling
    {
        if ($billing->isAddon()) {
            throw ValidationException::withMessages([
                'renew' => __('لا يمكن تجديد فاتورة ميزة إضافية تُدفع لمرة واحدة (One-time Add-on).'),
            ]);
        }

        $renewalMode = (string) ($data['renewal_mode'] ?? 'request_renewal');
        if (! in_array($renewalMode, ['request_renewal', 'manual_collection'], true)) {
            throw ValidationException::withMessages([
                'renewal_mode' => __('نوع عملية التجديد المحدد غير صالح.'),
            ]);
        }

        $isManualCollection = $renewalMode === 'manual_collection';
        $paymentReference = isset($data['payment_reference']) ? trim((string) $data['payment_reference']) : null;
        $collectionReason = isset($data['collection_reason']) ? trim((string) $data['collection_reason']) : null;
        $resolvedActor = $actor ?? auth()->user();

        if ($isManualCollection) {
            if (! $resolvedActor || ! $resolvedActor->id) {
                throw ValidationException::withMessages([
                    'renew' => __('تعذر تحديد هوية المنفّذ لتسجيل التحصيل اليدوي المؤكد.'),
                ]);
            }

            if ($paymentReference === null || $paymentReference === '') {
                throw ValidationException::withMessages([
                    'payment_reference' => __('مرجع التحصيل (رقم الإيصال أو التحويل) إجباري عند تسجيل تحصيل يدوي مؤكد.'),
                ]);
            }

            if ($collectionReason === null || $collectionReason === '') {
                throw ValidationException::withMessages([
                    'collection_reason' => __('سبب التحصيل اليدوي إجباري عند تسجيل تحصيل يدوي مؤكد.'),
                ]);
            }
        }

        $clinicId = $billing->clinic_id ? (int) $billing->clinic_id : null;

        return $this->runLockedClinicBillingTransaction($clinicId, function (?Clinic $clinic) use (
            $billing,
            $renewalMode,
            $isManualCollection,
            $paymentReference,
            $collectionReason,
            $resolvedActor
        ): ClinicBilling {
            $lockedBilling = ClinicBilling::query()
                ->whereKey($billing->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBilling->isAddon()) {
                throw ValidationException::withMessages([
                    'renew' => __('لا يمكن تجديد فاتورة ميزة إضافية تُدفع لمرة واحدة (One-time Add-on).'),
                ]);
            }

            if ($lockedBilling->payment_status !== 'paid') {
                throw ValidationException::withMessages([
                    'renew' => __('لا يمكن تجديد فاتورة غير مدفوعة. يرجى تحصيل الفاتورة الحالية أولاً أو إنشاء فاتورة جديدة.'),
                ]);
            }

            $alreadyRenewed = ClinicBilling::subscriptions()
                ->where('renewed_from_billing_id', $lockedBilling->id)
                ->lockForUpdate()
                ->exists();

            if ($alreadyRenewed) {
                throw ValidationException::withMessages([
                    'renew' => __('تم تجديد هذه الفاتورة مسبقاً ولا يمكن تكرار نفس التجديد.'),
                ]);
            }

            $newerInvoiceExists = ClinicBilling::subscriptions()
                ->where('clinic_id', $lockedBilling->clinic_id)
                ->where('id', '!=', $lockedBilling->id)
                ->where(function ($q) use ($lockedBilling): void {
                    if ($lockedBilling->ends_at) {
                        $endDate = $lockedBilling->ends_at->toDateString();
                        $nextDate = $lockedBilling->ends_at->copy()->addDay()->toDateString();
                        $q->where('ends_at', '>=', $nextDate)
                            ->orWhere(function ($q2) use ($lockedBilling, $endDate, $nextDate): void {
                                $q2->where('ends_at', '>=', $endDate)
                                    ->where('ends_at', '<', $nextDate)
                                    ->where('id', '>', $lockedBilling->id);
                            });
                    } else {
                        $q->where('id', '>', $lockedBilling->id);
                    }
                })
                ->lockForUpdate()
                ->exists();

            if ($newerInvoiceExists) {
                throw ValidationException::withMessages([
                    'renew' => __('توجد فاتورة اشتراك أحدث لهذه العيادة بالفعل؛ يرجى التجديد من أحدث فاتورة فقط.'),
                ]);
            }

            if (! $clinic) {
                $clinic = Clinic::findOrFail($lockedBilling->clinic_id);
            }

            // Calculate start date: if previous ends_at is in future, start from it; otherwise start from today
            $currentEnd = Carbon::parse($lockedBilling->ends_at)->startOfDay();
            $today = now()->startOfDay();
            $startsAt = $currentEnd->gt($today) ? $currentEnd->copy() : $today;

            // Renew for exactly 1 month
            $endsAt = $startsAt->copy()->addMonth();

            // Check clinic overall subscription boundary
            if ($clinic->ends_at && $endsAt->gt(Carbon::parse($clinic->ends_at)->startOfDay())) {
                throw ValidationException::withMessages([
                    'renew' => "تاريخ نهاية التجديد ({$endsAt->format('Y-m-d')}) يتجاوز تاريخ نهاية عقد اشتراك العيادة بالمنصة ({$clinic->ends_at->format('Y-m-d')}). يرجى تمديد عقد العيادة من شاشة العيادات أولاً.",
                ]);
            }

            // Prevent concurrent duplicate renewals or renewal overlapping a newer existing invoice
            $this->assertNoSubscriptionPeriodOverlap($clinic->id, $startsAt, $endsAt, null, 'renew');

            // Calculate current monthly price (base package price + active extra addon features, without discounts)
            $details = $this->getClinicPackageDetails($clinic);
            $packageId = $details['package_id'] ?? $lockedBilling->package_id;
            $monthlyPrice = (float) $details['monthly_price'];
            $grossAmount = $monthlyPrice;
            $netAmount = $monthlyPrice; // No discounts on renewal

            $collectedAt = $isManualCollection ? now() : null;

            try {
                $newBilling = ClinicBilling::create([
                    'clinic_id' => $clinic->id,
                    'package_id' => $packageId,
                    'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
                    'renewed_from_billing_id' => $lockedBilling->id,
                    'amount' => $monthlyPrice,
                    'billing_cycle' => 'monthly',
                    'starts_at' => $startsAt->toDateString(),
                    'ends_at' => $endsAt->toDateString(),
                    'auto_renew' => false,
                    'months_count' => 1,
                    'discount_percent' => 0,
                    'discount_amount' => 0,
                    'gross_amount' => $grossAmount,
                    'net_amount' => $netAmount,
                    'payment_status' => $isManualCollection ? 'paid' : 'pending',
                    'payment_reference' => $isManualCollection ? $paymentReference : null,
                    'collection_reason' => $isManualCollection ? $collectionReason : null,
                    'collected_by' => $isManualCollection ? $resolvedActor->id : null,
                    'collected_at' => $collectedAt,
                ]);
            } catch (UniqueConstraintViolationException $e) {
                throw ValidationException::withMessages([
                    'renew' => __('تم تجديد هذه الفاتورة مسبقاً ولا يمكن تكرار نفس التجديد.'),
                ]);
            }

            $action = $isManualCollection
                ? 'renew_subscription_manual_collection'
                : 'request_subscription_renewal';

            $description = $isManualCollection
                ? "تم تجديد اشتراك العيادة '{$clinic->name}' مع تسجيل تحصيل يدوي مؤكد لمدة شهر جديد حتى {$endsAt->toDateString()} بمبلغ {$netAmount} ج.م (مرجع: {$paymentReference} - السبب: {$collectionReason} - المنفّذ: {$resolvedActor->name} #{$resolvedActor->id})."
                : "تم إنشاء طلب تجديد اشتراك العيادة '{$clinic->name}' (فاتورة معلقة) لمدة شهر جديد حتى {$endsAt->toDateString()} بمبلغ {$netAmount} ج.م استناداً للفاتورة #{$lockedBilling->id}.";

            // Log Activity via Service
            $this->activityLogService->log(
                $clinic->id,
                $action,
                $description,
                $newBilling,
                $resolvedActor ? get_class($resolvedActor) : null,
                $resolvedActor?->id,
                metadata: [
                    'renewed_from_billing_id' => $lockedBilling->id,
                    'renewal_mode' => $renewalMode,
                    'payment_status' => $newBilling->payment_status,
                    'payment_reference' => $newBilling->payment_reference,
                    'collection_reason' => $newBilling->collection_reason,
                    'collected_by_id' => $newBilling->collected_by,
                    'collected_by_name' => $isManualCollection ? $resolvedActor->name : null,
                ]
            );

            return $newBilling;
        });
    }

    /**
     * Execute a clinic billing mutation inside a locked central+tenant transaction pair.
     *
     * Locking the clinic row first serializes concurrent billing writes for the same clinic
     * even when no rows exist yet in clinic_billing, preventing gap-lock/TOCTOU races.
     */
    protected function runLockedClinicBillingTransaction(?int $clinicId, callable $callback): mixed
    {
        if ($clinicId !== null) {
            return app(\App\Services\Tenancy\ClinicOperationLock::class)->run(
                $clinicId, fn () => $this->runBillingTransactionWithOperationLock($clinicId, $callback)
            );
        }

        return $this->runBillingTransactionWithOperationLock(null, $callback);
    }

    private function runBillingTransactionWithOperationLock(?int $clinicId, callable $callback): mixed
    {
        if ($clinicId === null) {
            return app(TenantManager::class)->runForClinicId(null, function () use ($callback) {
                $tenantConn = (new ClinicBilling)->getConnectionName();

                return DB::connection($tenantConn)->transaction(fn () => $callback(null));
            });
        }

        $clinicConn = (new Clinic)->getConnectionName();

        return DB::connection($clinicConn)->transaction(function () use ($clinicId, $callback) {
            $lockedClinic = Clinic::query()
                ->select(['id', 'name', 'starts_at', 'ends_at', 'database_name'])
                ->whereKey($clinicId)
                ->lockForUpdate()
                ->firstOrFail();

            return app(TenantManager::class)->runForRequiredClinic((int) $lockedClinic->id, function () use ($lockedClinic, $callback) {
                $tenantConn = (new ClinicBilling)->getConnectionName();

                return DB::connection($tenantConn)->transaction(fn () => $callback($lockedClinic));
            });
        });
    }

    /**
     * Ensure the given half-open billing period [startsAt, endsAt) does not intersect
     * any existing subscription invoice for the clinic.
     */
    public function assertNoSubscriptionPeriodOverlap(
        int $clinicId,
        Carbon $startsAt,
        Carbon $endsAt,
        ?int $excludeBillingId = null,
        string $errorField = 'starts_at'
    ): void {
        $newStart = $startsAt->copy()->startOfDay();
        $newEnd = $endsAt->copy()->startOfDay();

        $existingSubscriptions = ClinicBilling::subscriptions()
            ->where('clinic_id', $clinicId)
            ->when($excludeBillingId !== null, fn ($query) => $query->where('id', '!=', $excludeBillingId))
            ->whereNotNull('starts_at')
            ->whereNotNull('ends_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id', 'starts_at', 'ends_at', 'activation_metadata']);

        foreach ($existingSubscriptions as $existing) {
            // An invoice paid during the trial covers its period from the KYC approval day.
            $existingStart = $existing->effectiveStartsAt() ?? Carbon::parse($existing->starts_at)->startOfDay();
            $existingEnd = $existing->effectiveEndsAt() ?? Carbon::parse($existing->ends_at)->startOfDay();

            if ($existingStart->lt($newEnd) && $existingEnd->gt($newStart)) {
                throw ValidationException::withMessages([
                    $errorField => "فترة الفاتورة ({$newStart->format('Y-m-d')} إلى {$newEnd->format('Y-m-d')}) تتداخل مع فاتورة اشتراك أخرى مسجلة للعيادة ({$existingStart->format('Y-m-d')} إلى {$existingEnd->format('Y-m-d')}).",
                ]);
            }
        }
    }

    /**
     * Delete a subscription invoice.
     */
    public function deleteSubscription(ClinicBilling $billing): bool
    {
        return $this->runLockedClinicBillingTransaction($billing->clinic_id ? (int) $billing->clinic_id : null, function () use ($billing): bool {
            $billing = ClinicBilling::query()->whereKey($billing->id)->lockForUpdate()->firstOrFail();
            $this->assertInvoiceCanBeEdited($billing);
            if ($billing->paymob_transaction_id || \Modules\Payment\Models\ClinicBillingRefundAttempt::withoutGlobalScopes()
                ->where('clinic_billing_id', $billing->id)->exists()) {
                throw ValidationException::withMessages(['payment_status' => __('لا يمكن حذف فاتورة لها معاملة دفع أو سجل استرداد.')]);
            }

            $clinicName = $billing->clinic?->name ?? '-';
            $this->activityLogService->log(
                $billing->clinic_id,
                'delete_subscription_invoice',
                "تم حذف فاتورة الاشتراك #{$billing->id} للعيادة '{$clinicName}'.",
                $billing
            );

            return (bool) $billing->delete();
        });
    }

    /**
     * Update payment status of a subscription invoice.
     */
    public function updatePaymentStatus(ClinicBilling $billing, string $status): ClinicBilling
    {
        return $this->runLockedClinicBillingTransaction($billing->clinic_id ? (int) $billing->clinic_id : null, function () use ($billing, $status): ClinicBilling {
            $billing = ClinicBilling::query()->whereKey($billing->id)->lockForUpdate()->firstOrFail();
            $this->assertInvoiceCanBeEdited($billing);
            if ($billing->paymob_transaction_id && $status !== $billing->payment_status) {
                throw ValidationException::withMessages(['payment_status' => __('لا يمكن تغيير حالة معاملة Paymob يدوياً.')]);
            }
            $billing->update(['payment_status' => $status]);

            $this->activityLogService->log(
                $billing->clinic_id,
                'change_subscription_payment_status',
                "تم تغيير حالة الفاتورة #{$billing->id} إلى '{$status}'.",
                $billing
            );

            return $billing;
        });
    }

    /** Must be called with the invoice row locked, before any manual mutation. */
    public function assertInvoiceCanBeEdited(ClinicBilling $billing): void
    {
        if (in_array($billing->payment_status, ['refund_verifying', 'partially_refunded', 'refunded'], true)
            || (float) $billing->refunded_amount > 0
            || \Modules\Payment\Models\ClinicBillingRefundAttempt::withoutGlobalScopes()
                ->where('clinic_billing_id', $billing->id)
                ->whereIn('status', ['processing', 'verifying', 'succeeded'])->exists()) {
            throw ValidationException::withMessages(['payment_status' => __('لا يمكن تعديل أو حذف فاتورة مرتبطة باسترداد.')]);
        }

        // A pending invoice with an open Paymob checkout can still capture.
        // Manual edits during that window would strand the captured money
        // (amount_mismatch / billing_not_payable with no compensation).
        if ($billing->payment_status === 'pending'
            && $billing->paymob_order_id
            && ! $billing->paymob_transaction_id) {
            throw ValidationException::withMessages([
                'payment_status' => __('لا يمكن تعديل فاتورة مرتبطة بعملية دفع مفتوحة على Paymob؛ انتظر نتيجة الدفع أو استخدم مسار الاسترداد بعد التحصيل.'),
            ]);
        }
    }

    public const EXPIRING_SUBSCRIPTIONS_CACHE_KEY = 'admin_expiring_subscriptions_v1';

    public static function forgetExpiringSubscriptionsCache(): void
    {
        Cache::forget(self::EXPIRING_SUBSCRIPTIONS_CACHE_KEY.':single');
        Cache::forget(self::EXPIRING_SUBSCRIPTIONS_CACHE_KEY.':multi');
    }

    /**
     * Read-only lookup of active clinics whose subscriptions are expired or expiring within 7 days (safe for GET requests).
     */
    public function getExpiringSubscriptions(): array
    {
        $tenantManager = app(TenantManager::class);
        $isMultiDb = $tenantManager->isMultiDatabaseEnabled();
        $cacheKey = self::EXPIRING_SUBSCRIPTIONS_CACHE_KEY.':'.($isMultiDb ? 'multi' : 'single');

        $rows = Cache::remember($cacheKey, 120, function () use ($tenantManager, $isMultiDb): array {
            $thresholdDate = now()->addDays(7);
            $expiring = [];

            Clinic::select(['id', 'slug', 'name', 'doctor_name', 'doctor_phone', 'database_name'])
                ->where('status', 'active')
                ->orderBy('id')
                ->chunkById(100, function ($clinics) use ($thresholdDate, $tenantManager, $isMultiDb, &$expiring): void {
                    $latestBillingEndDates = $this->resolveLatestSubscriptionEndDatesForClinics($clinics, $tenantManager, $isMultiDb);

                    foreach ($clinics as $clinic) {
                        $maxEndsAt = $latestBillingEndDates->get($clinic->id);
                        $endsAtCarbon = $maxEndsAt ? Carbon::parse($maxEndsAt) : null;

                        if (! $endsAtCarbon || $endsAtCarbon->lte($thresholdDate)) {
                            $expiring[] = [
                                'clinic' => [
                                    'id' => (int) $clinic->id,
                                    'slug' => (string) ($clinic->slug ?? ''),
                                    'name' => (string) $clinic->name,
                                    'doctor_name' => $clinic->doctor_name,
                                    'doctor_phone' => $clinic->doctor_phone,
                                    'database_name' => $clinic->database_name,
                                ],
                                'last_billing_ends_at' => $endsAtCarbon?->toDateTimeString(),
                                'days_remaining' => $endsAtCarbon ? now()->diffInDays($endsAtCarbon, false) : 0,
                                'needs_new_invoice' => true,
                            ];
                        }
                    }
                });

            return $expiring;
        });

        return array_map(static function (array $row): array {
            $clinic = (new Clinic())->forceFill($row['clinic']);
            $clinic->exists = true;

            $lastBilling = ! empty($row['last_billing_ends_at'])
                ? (object) ['ends_at' => Carbon::parse($row['last_billing_ends_at'])]
                : null;

            return [
                'clinic' => $clinic,
                'last_billing' => $lastBilling,
                'days_remaining' => $lastBilling ? now()->diffInDays($lastBilling->ends_at, false) : (int) ($row['days_remaining'] ?? 0),
                'needs_new_invoice' => (bool) ($row['needs_new_invoice'] ?? true),
            ];
        }, $rows);
    }

    /**
     * Resolve latest subscription ends_at per clinic for a bounded chunk of clinics.
     *
     * @param  \Illuminate\Support\Collection<int, Clinic>  $clinics
     * @return \Illuminate\Support\Collection<int, mixed>
     */
    private function resolveLatestSubscriptionEndDatesForClinics($clinics, TenantManager $tenantManager, bool $isMultiDb)
    {
        $latestBillingEndDates = collect();

        if ($clinics->isEmpty()) {
            return $latestBillingEndDates;
        }

        if (! $isMultiDb) {
            $clinicIds = $clinics->pluck('id')->all();

            return $this->withEffectiveEndDates(ClinicBilling::subscriptions()
                ->whereIn('clinic_id', $clinicIds)
                ->select('clinic_id', DB::raw('MAX(ends_at) as max_ends_at'))
                ->groupBy('clinic_id')
                ->pluck('max_ends_at', 'clinic_id'), $clinicIds);
        }

        foreach ($clinics->groupBy(fn (Clinic $clinic) => $clinic->getDatabaseName()) as $dbName => $dbClinics) {
            $dbClinicIds = $dbClinics->pluck('id')->all();
            $rows = $tenantManager->runInDatabase((string) $dbName, function () use ($dbClinicIds) {
                return $this->withEffectiveEndDates(ClinicBilling::subscriptions()
                    ->whereIn('clinic_id', $dbClinicIds)
                    ->select('clinic_id', DB::raw('MAX(ends_at) as max_ends_at'))
                    ->groupBy('clinic_id')
                    ->pluck('max_ends_at', 'clinic_id'), $dbClinicIds);
            });
            foreach ($rows as $cId => $maxEnd) {
                $latestBillingEndDates->put($cId, $maxEnd);
            }
        }

        return $latestBillingEndDates;
    }

    /**
     * An invoice paid during the trial runs from the KYC approval day: its real end is in
     * activation_metadata.effective_ends_at, later than its own ends_at. Use it when it is later.
     *
     * @param  \Illuminate\Support\Collection<int|string, mixed>  $maxEnds
     * @param  array<int, int>  $clinicIds
     * @return \Illuminate\Support\Collection<int|string, mixed>
     */
    private function withEffectiveEndDates($maxEnds, array $clinicIds)
    {
        ClinicBilling::subscriptions()
            ->whereIn('clinic_id', $clinicIds)
            ->where('activation_metadata', 'like', '%effective_ends_at%')
            ->get(['id', 'clinic_id', 'ends_at', 'activation_metadata'])
            ->each(function (ClinicBilling $billing) use ($maxEnds): void {
                $effectiveEnd = $billing->effectiveEndsAt();
                $current = $maxEnds->get($billing->clinic_id);
                if ($effectiveEnd && (! $current || $effectiveEnd->gt(Carbon::parse($current)->startOfDay()))) {
                    $maxEnds->put($billing->clinic_id, $effectiveEnd->toDateString());
                }
            });

        return $maxEnds;
    }

    /**
     * Check expiring or expired clinic subscriptions for daily reminder notifications (writes logs and notifications).
     */
    public function checkExpiringSubscriptions(): array
    {
        $thresholdDate = now()->addDays(7);
        $expiringClinics = [];
        $tenantManager = app(TenantManager::class);
        $isMultiDb = $tenantManager->isMultiDatabaseEnabled();
        $today = now()->toDateString();

        Clinic::select(['id', 'slug', 'name', 'doctor_name', 'doctor_phone', 'database_name'])
            ->where('status', 'active')
            ->where(function ($q): void {
                $q->where('is_trial', false)->orWhereNull('is_trial');
            })
            ->orderBy('id')
            ->chunkById(100, function ($clinics) use ($thresholdDate, $tenantManager, $isMultiDb, $today, &$expiringClinics): void {
                $latestBillingEndDates = $this->resolveLatestSubscriptionEndDatesForClinics($clinics, $tenantManager, $isMultiDb);
                $chunkExpiring = [];

                foreach ($clinics as $clinic) {
                    $maxEndsAt = $latestBillingEndDates->get($clinic->id);
                    $lastBilling = $maxEndsAt ? (object) ['ends_at' => Carbon::parse($maxEndsAt)] : null;

                    if (! $lastBilling || $lastBilling->ends_at->lte($thresholdDate)) {
                        $item = [
                            'clinic'             => $clinic,
                            'last_billing'       => $lastBilling,
                            'days_remaining'     => $lastBilling ? now()->diffInDays($lastBilling->ends_at, false) : 0,
                            'needs_new_invoice'  => true,
                        ];
                        $chunkExpiring[] = $item;
                        $expiringClinics[] = $item;
                    }
                }

                if ($chunkExpiring === []) {
                    return;
                }

                $clinicsByDatabase = collect($chunkExpiring)
                    ->groupBy(fn (array $item): string => $item['clinic']->getDatabaseName());

                foreach ($clinicsByDatabase as $databaseName => $items) {
                    $dbClinicIds = $items->map(fn (array $item): int => (int) $item['clinic']->id)->all();

                    $tenantManager->runInDatabase((string) $databaseName, function () use ($items, $dbClinicIds, $today): void {
                        $logs = ActivityLog::whereIn('clinic_id', $dbClinicIds)
                            ->whereIn('action', ['daily_subscription_expiry_reminder', 'subscription_expiry_sms_sent'])
                            ->select(['clinic_id', 'action', 'description', 'created_at'])
                            ->get();

                        $alreadyLoggedClinicIds = $logs
                            ->where('action', 'daily_subscription_expiry_reminder')
                            ->filter(fn (ActivityLog $log): bool => $log->created_at?->toDateString() === $today)
                            ->pluck('clinic_id')
                            ->flip();

                        $smsSentLogsByClinic = $logs
                            ->where('action', 'subscription_expiry_sms_sent')
                            ->groupBy('clinic_id');

                        foreach ($items as $item) {
                            /** @var Clinic $clinic */
                            $clinic = $item['clinic'];
                            $lastBilling = $item['last_billing'];

                            if (! $alreadyLoggedClinicIds->has($clinic->id)) {
                                $this->activityLogService->log(
                                    $clinic->id,
                                    'daily_subscription_expiry_reminder',
                                    "تنبيه يومي: اقتراب/انتهاء اشتراك العيادة '{$clinic->name}' دون تسجيل فاتورة تغطي الفترة التالية.",
                                    $clinic,
                                    'System',
                                    0
                                );

                                $days = $lastBilling ? (int) now()->diffInDays($lastBilling->ends_at, false) : 0;
                                $cycleKey = $lastBilling ? $lastBilling->ends_at->format('Y-m-d') : 'no_billing';
                                $alreadySentSmsForCycle = $smsSentLogsByClinic
                                    ->get($clinic->id, collect())
                                    ->contains(fn (ActivityLog $log): bool => str_contains((string) $log->description, "[cycle:{$cycleKey}]"));

                                try {
                                    if ($days <= 0) {
                                        app(\Modules\Notification\Services\AdminNotificationService::class)->notifySubscriptionExpired($clinic);
                                    } else {
                                        app(\Modules\Notification\Services\AdminNotificationService::class)->notifySubscriptionExpiring($clinic, $days);
                                    }
                                } catch (\Throwable $e) {
                                    \Illuminate\Support\Facades\Log::warning('[AdminNotification] Failed to notify subscription expiry: ' . $e->getMessage());
                                }

                                $this->notifyDoctorOfSubscriptionExpiry($clinic, $days, ! $alreadySentSmsForCycle, $cycleKey);
                            }
                        }
                    });
                }
            });

        return $expiringClinics;
    }

    /**
     * Send a one-time SMS (per subscription cycle) and daily in-app/push notifications
     * to the clinic's doctor owner when the clinic subscription is expiring soon or expired.
     */
    protected function notifyDoctorOfSubscriptionExpiry(
        Clinic $clinic,
        int $daysRemaining,
        bool $sendSms = true,
        string $cycleKey = 'no_billing'
    ): void {
        $isExpired = $daysRemaining <= 0;

        $doctorOwner = null;
        try {
            $doctorOwner = $clinic->doctorOwner();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[SubscriptionAlert] Failed resolving doctor owner: '.$e->getMessage());
        }

        // Written in the doctor's language (SMS, in-app and push).
        $localeGuard = new \App\Support\LocaleGuard(
            $doctorOwner instanceof \Modules\Clinic\Models\ClinicStaff ? $doctorOwner->preferredLocale() : 'ar'
        );
        $clinicName = $clinic->localized('name') ?: $clinic->name;
        $daysText = $daysRemaining === 1 ? __('يوم واحد') : ($daysRemaining === 2 ? __('يومين') : __(':days أيام', ['days' => $daysRemaining]));

        $title = $isExpired
            ? __('تحذير: انتهاء اشتراك العيادة')
            : __('تنبيه: اقتراب انتهاء اشتراك العيادة');

        $message = $isExpired
            ? __('انتهى اشتراك عيادة (:clinic_name). يرجى تجديد الاشتراك وسداد الفاتورة لتجنب إيقاف الخدمة.', ['clinic_name' => $clinicName])
            : __('اشتراك عيادة (:clinic_name) سينتهي خلال :days_text. يرجى التنسيق لتجديد الاشتراك.', ['clinic_name' => $clinicName, 'days_text' => $daysText]);

        if ($sendSms) {
            $doctorPhone = trim((string) ($doctorOwner?->phone ?: $clinic->doctor_phone));
            if ($doctorPhone !== '' && class_exists(\Modules\Auth\Services\OtpSenderService::class)) {
                try {
                    $sent = app(\Modules\Auth\Services\OtpSenderService::class)->sendMessage($doctorPhone, $message, 'sms');
                    if ($sent) {
                        $this->activityLogService->log(
                            $clinic->id,
                            'subscription_expiry_sms_sent',
                            "تم إرسال رسالة SMS لمرة واحدة للطبيب بخصوص انتهاء اشتراك العيادة '{$clinic->name}' [cycle:{$cycleKey}].",
                            $clinic,
                            'System',
                            0
                        );
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('[SubscriptionAlert] Failed sending SMS to doctor: '.$e->getMessage());
                }
            }
        }

        if (! $doctorOwner) {
            return;
        }

        try {
            if (\Illuminate\Support\Facades\Schema::connection((new \App\Models\CentralDatabaseNotification)->getConnectionName())->hasTable('notifications')) {
                $doctorOwner->notifications()->create([
                    'id' => \Illuminate\Support\Str::uuid()->toString(),
                    'type' => 'App\\Notifications\\Staff\\SubscriptionExpiryNotification',
                    'data' => [
                        'type' => 'subscription_alert',
                        'title' => $title,
                        'message' => $message,
                        'clinic_id' => $clinic->id,
                        'days_remaining' => $daysRemaining,
                        'expired' => $isExpired,
                        'action_url' => '/mobile/doctor-admin/overview',
                    ],
                    'read_at' => null,
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[SubscriptionAlert] Failed saving staff database notification: '.$e->getMessage());
        }

        try {
            if (class_exists(\Modules\Notification\Services\PushNotificationService::class)) {
                app(\Modules\Notification\Services\PushNotificationService::class)->sendToUser(
                    $doctorOwner,
                    $title,
                    $message,
                    [
                        'type' => 'subscription_alert',
                        'clinic_id' => (string) $clinic->id,
                        'days_remaining' => (string) $daysRemaining,
                        'expired' => $isExpired ? '1' : '0',
                    ]
                );
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[SubscriptionAlert] Failed sending push notification to doctor: '.$e->getMessage());
        }
    }

    /**
     * Get paginated Patient Paymob Payments (Read-Only View for Master Admin).
     */
    public function getPaginatedPatientPayments(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $tenantManager = app(TenantManager::class);

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $query = Payment::query()
                ->select([
                    'id', 'clinic_id', 'patient_id', 'appointment_id',
                    'transaction_id', 'paymob_order_id', 'payment_method',
                    'amount', 'refunded_amount', 'status', 'refund_reason', 'created_at',
                ])
                ->with([
                    'patient:id,clinic_id,name,phone',
                    'patient.clinic:id,name',
                ]);

            if (! empty($filters['search'])) {
                $search = $filters['search'];
                $matchingClinicIds = Clinic::idsMatchingSearch((string) $search);
                $query->where(function ($q) use ($search, $matchingClinicIds) {
                    $q->where('transaction_id', 'like', "%{$search}%")
                        ->orWhere('paymob_order_id', 'like', "%{$search}%")
                        ->orWhereIn('clinic_id', $matchingClinicIds)
                        ->orWhereHas('patient', function ($pq) use ($search) {
                            $pq->where('name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%");
                        });
                });
            }

            if (! empty($filters['clinic_id'])) {
                $clinicId = $filters['clinic_id'];
                $query->where(function ($q) use ($clinicId) {
                    $q->where('clinic_id', $clinicId)
                        ->orWhereHas('patient', function ($pq) use ($clinicId) {
                            $pq->where('clinic_id', $clinicId);
                        });
                });
            }

            if (! empty($filters['status'])) {
                $query->where('status', $filters['status']);
            }

            return $query->latest('id')->paginate($perPage)->withQueryString();
        }

        $targetDatabases = null;
        if (! empty($filters['clinic_id'])) {
            $targetClinic = Clinic::select(['id', 'database_name'])->find((int) $filters['clinic_id']);
            $targetDatabases = $targetClinic ? [$targetClinic->getDatabaseName()] : [];
        }

        $matchingClinicIds = null;
        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $matchingClinicIds = Clinic::where('name', 'like', "%{$search}%")->pluck('id')->all();
        }

        $payments = $tenantManager->paginateAcrossDatabases(
            queryFactory: function () use ($filters, $matchingClinicIds) {
                $query = Payment::withoutGlobalScopes()
                    ->select([
                        'id', 'clinic_id', 'patient_id', 'appointment_id',
                        'transaction_id', 'paymob_order_id', 'payment_method',
                        'amount', 'refunded_amount', 'status', 'refund_reason', 'created_at',
                    ])
                    ->with(['patient:id,clinic_id,name,phone']);

                if (! empty($filters['search'])) {
                    $search = $filters['search'];
                    $clinicIds = $matchingClinicIds ?? [];
                    $query->where(function ($q) use ($search, $clinicIds): void {
                        $q->where('transaction_id', 'like', "%{$search}%")
                            ->orWhere('paymob_order_id', 'like', "%{$search}%")
                            ->orWhereHas('patient', function ($pq) use ($search, $clinicIds): void {
                                $pq->where('name', 'like', "%{$search}%")
                                    ->orWhere('phone', 'like', "%{$search}%")
                                    ->when($clinicIds !== [], fn ($cq) => $cq->orWhereIn('clinic_id', $clinicIds));
                            });
                    });
                }

                if (! empty($filters['clinic_id'])) {
                    $clinicId = (int) $filters['clinic_id'];
                    $query->where(function ($q) use ($clinicId): void {
                        $q->where('clinic_id', $clinicId)
                            ->orWhereHas('patient', fn ($pq) => $pq->where('clinic_id', $clinicId));
                    });
                }

                if (! empty($filters['status'])) {
                    $query->where('status', $filters['status']);
                }

                return $query;
            },
            perPage: $perPage,
            databases: $targetDatabases,
            orderBy: [['created_at', 'desc'], ['id', 'desc']]
        );

        $pageClinicIds = $payments->getCollection()
            ->map(static fn (Payment $payment): ?int => $payment->patient?->clinic_id)
            ->filter()
            ->unique()
            ->values()
            ->all();
        $clinicsById = $pageClinicIds !== []
            ? Clinic::select(['id', 'name'])->whereIn('id', $pageClinicIds)->get()->keyBy('id')
            : collect();

        foreach ($payments->getCollection() as $payment) {
            if ($payment->patient) {
                $payment->patient->setRelation('clinic', $clinicsById->get($payment->patient->clinic_id));
            }
        }

        return $payments;
    }

    private function subscriptionMonths(mixed $value): int
    {
        if ((! is_int($value) && (! is_string($value) || ! ctype_digit($value))) || (int) $value < 1 || (int) $value > 120) {
            throw ValidationException::withMessages(['months_count' => __('عدد الشهور يجب أن يكون بين 1 و120.')]);
        }

        return (int) $value;
    }

    /** Validate and calculate the discount for an invoice. */
    private function calculateDiscount(float $grossAmount, float $discountPercent, float $discountAmount): array
    {
        if ($discountAmount > $grossAmount || $discountPercent > 100) {
            throw ValidationException::withMessages([
                'discount_amount' => __('لا يمكن أن يتجاوز الخصم إجمالي الفاتورة.'),
            ]);
        }

        if ($discountPercent > 0 && $discountAmount > 0) {
            throw ValidationException::withMessages([
                'discount_percent' => __('لا يمكن إدخال نسبة خصم وقيمة خصم ثابتة معاً. يرجى إدخال أحدهما فقط.'),
            ]);
        }

        if ($discountPercent > 0) {
            $discountAmount = round(($grossAmount * $discountPercent) / 100, 2);
        } elseif ($discountAmount > 0) {
            $discountPercent = $grossAmount > 0 ? round(($discountAmount / $grossAmount) * 100, 2) : 0;
        }

        $netAmount = max(0, round($grossAmount - $discountAmount, 2));

        return [
            'discount_percent' => $discountPercent,
            'discount_amount' => $discountAmount,
            'net_amount' => $netAmount,
        ];
    }
}
