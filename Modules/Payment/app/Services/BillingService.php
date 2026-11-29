<?php

namespace Modules\Payment\Services;

use App\Models\ActivityLog;
use App\Models\Clinic;
use Modules\Payment\Models\ClinicBilling;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\Package;
use Modules\Payment\Models\Payment;
use App\Services\ActivityLogService;
use App\Services\Tenancy\TenantManager;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as ConcreteLengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingService
{
    protected ActivityLogService $activityLogService;

    public function __construct(ActivityLogService $activityLogService)
    {
        $this->activityLogService = $activityLogService;
    }

    /**
     * Get paginated clinic subscriptions & invoices.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getPaginatedSubscriptions(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $tenantManager = app(TenantManager::class);

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $query = ClinicBilling::query()
                ->select([
                    'id', 'clinic_id', 'package_id', 'feature_id', 'invoice_type',
                    'billing_cycle', 'months_count', 'starts_at', 'ends_at',
                    'amount', 'gross_amount', 'discount_percent', 'discount_amount',
                    'net_amount', 'payment_status', 'created_at',
                ])
                ->with([
                    'clinic:id,name,slug',
                    'package:id,name',
                    'feature:id,name',
                ]);

            if (! empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->whereHas('clinic', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                           ->orWhere('doctor_name', 'like', "%{$search}%");
                    })->orWhereHas('package', function ($pq) use ($search) {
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
                $query->whereDate('starts_at', '>=', $filters['from_date']);
            }
            if (! empty($filters['to_date'])) {
                $query->whereDate('starts_at', '<=', $filters['to_date']);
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

        $clinicsById = Clinic::select(['id', 'name', 'slug'])->get()->keyBy('id');
        $packagesById = Package::select(['id', 'name'])->get()->keyBy('id');
        $featuresById = \Modules\Clinic\Models\Feature::select(['id', 'name'])->get()->keyBy('id');

        return $tenantManager->paginateAcrossDatabases(
            queryFactory: function () use ($filters, $matchingClinicIds, $matchingPackageIds, $matchingFeatureIds) {
                $query = ClinicBilling::withoutGlobalScopes()
                    ->select([
                        'id', 'clinic_id', 'package_id', 'feature_id', 'invoice_type',
                        'billing_cycle', 'months_count', 'starts_at', 'ends_at',
                        'amount', 'gross_amount', 'discount_percent', 'discount_amount',
                        'net_amount', 'payment_status', 'created_at',
                    ]);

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
                    $query->whereDate('starts_at', '>=', $filters['from_date']);
                }
                if (! empty($filters['to_date'])) {
                    $query->whereDate('starts_at', '<=', $filters['to_date']);
                }

                return $query;
            },
            perPage: $perPage,
            databases: $targetDatabases,
            orderBy: [['created_at', 'desc'], ['id', 'desc']],
            hydrator: static function (ClinicBilling $sub) use ($clinicsById, $packagesById, $featuresById): void {
                $sub->setRelation('clinic', $clinicsById->get($sub->clinic_id));
                $sub->setRelation('package', $packagesById->get($sub->package_id));
                $sub->setRelation('feature', $featuresById->get($sub->feature_id));
            }
        );
    }

    /**
     * Get clinic current package and active features price breakdown for invoice calculation.
     * Only extra Add-on features (NOT included in the package) are added to the package base price.
     *
     * @param Clinic $clinic
     * @return array
     */
    public function getClinicPackageDetails(Clinic $clinic): array
    {
        return app(TenantManager::class)->runInDatabase($clinic->getDatabaseName(), function () use ($clinic): array {
            $package = $clinic->currentPackage();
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
                        'id'                     => $cf->feature->id,
                        'name'                   => $cf->feature->name,
                        'price'                  => $featurePrice,
                        'price_type'             => $cf->feature->price_type,
                        'is_included_in_package' => $isIncludedInPackage,
                        'is_one_time'            => $isOneTime,
                    ];
                }
            }

            $monthlyPrice = $packageBasePrice + $activeFeaturesSum;

            // Last subscription billing invoice for date overlap check (exclude one-time add-on invoices)
            $lastBilling = ClinicBilling::subscriptions()
                ->select(['id', 'clinic_id', 'ends_at'])
                ->where('clinic_id', $clinic->id)
                ->latest('ends_at')
                ->first();
            $lastBillingEndsAt = $lastBilling && $lastBilling->ends_at ? $lastBilling->ends_at->format('Y-m-d') : null;

            return [
                'clinic_id'            => $clinic->id,
                'clinic_name'          => $clinic->name,
                'clinic_starts_at'     => $clinic->starts_at ? $clinic->starts_at->format('Y-m-d') : null,
                'clinic_ends_at'       => $clinic->ends_at ? $clinic->ends_at->format('Y-m-d') : null,
                'package_id'           => $package ? $package->id : null,
                'package_name'         => $package ? $package->name : 'باقة افتراضية',
                'package_base_price'   => $packageBasePrice,
                'active_features'      => $featuresList,
                'active_features_sum'  => $activeFeaturesSum,
                'monthly_price'        => $monthlyPrice,
                'billing_cycle'        => $package ? $package->billing_cycle : 'monthly',
                'last_billing_ends_at' => $lastBillingEndsAt,
            ];
        });
    }

    /**
     * Store a new subscription invoice for a clinic.
     *
     * @param array $data
     * @return ClinicBilling
     */
    public function storeSubscription(array $data): ClinicBilling
    {
        $clinic = Clinic::select(['id', 'name', 'starts_at', 'ends_at', 'database_name'])->findOrFail($data['clinic_id']);

        return app(TenantManager::class)->runInDatabase($clinic->getDatabaseName(), function () use ($clinic, $data): ClinicBilling {
            $tenantConn = (new ClinicBilling())->getConnectionName();

            return DB::connection($tenantConn)->transaction(function () use ($clinic, $data) {
                $details = $this->getClinicPackageDetails($clinic);

                $packageId = $data['package_id'] ?? $details['package_id'];
                $package = Package::select(['id', 'name', 'price', 'billing_cycle'])->findOrFail($packageId);

                $startsAt = Carbon::parse($data['starts_at']);
                $monthsCount = max(1, (int) $data['months_count']);
                $endsAt = (clone $startsAt)->addMonths($monthsCount);

                // Clinic Subscription Range Validation: Invoice dates MUST fall within clinic's starts_at and ends_at
                if ($clinic->starts_at && $startsAt->lt(Carbon::parse($clinic->starts_at))) {
                    throw ValidationException::withMessages([
                        'starts_at' => "تاريخ بداية الفاتورة ({$startsAt->format('Y-m-d')}) لا يمكن أن يسبق تاريخ بداية اشتراك العيادة بالمنصة ({$clinic->starts_at->format('Y-m-d')}).",
                    ]);
                }

                if ($clinic->ends_at && $endsAt->gt(Carbon::parse($clinic->ends_at))) {
                    throw ValidationException::withMessages([
                        'months_count' => "تاريخ نهاية الفاتورة المحسوب ({$endsAt->format('Y-m-d')}) يتجاوز تاريخ نهاية اشتراك العيادة الكلي بالمنصة ({$clinic->ends_at->format('Y-m-d')}).",
                    ]);
                }

                // Date Overlap Validation Rule: New ends_at must not be <= last subscription invoice ends_at
                $lastBilling = ClinicBilling::subscriptions()
                    ->where('clinic_id', $clinic->id)
                    ->latest('ends_at')
                    ->first();
                if ($lastBilling && $lastBilling->ends_at && $endsAt->lte(Carbon::parse($lastBilling->ends_at))) {
                    throw ValidationException::withMessages([
                        'starts_at' => "تاريخ نهاية الفاتورة الجديد ({$endsAt->format('Y-m-d')}) يجب ألا يسبق أو يطابق تاريخ نهاية آخر فاتورة مسجلة للعيادة ({$lastBilling->ends_at->format('Y-m-d')}).",
                    ]);
                }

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
                    'clinic_id'        => $clinic->id,
                    'package_id'       => $package->id,
                    'invoice_type'     => ClinicBilling::TYPE_SUBSCRIPTION,
                    'amount'           => $monthlyPrice,
                    'billing_cycle'    => $package->billing_cycle ?? 'monthly',
                    'starts_at'        => $startsAt->toDateString(),
                    'ends_at'          => $endsAt->toDateString(),
                    'auto_renew'       => isset($data['auto_renew']) ? (bool) $data['auto_renew'] : false,
                    'months_count'     => $monthsCount,
                    'discount_percent' => $discountPercent,
                    'discount_amount'  => $discountAmount,
                    'gross_amount'     => $grossAmount,
                    'net_amount'       => $netAmount,
                    'payment_status'   => $data['payment_status'] ?? 'pending',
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
        });
    }

    /**
     * Update an existing subscription invoice.
     *
     * @param ClinicBilling $billing
     * @param array $data
     * @return ClinicBilling
     */
    public function updateSubscription(ClinicBilling $billing, array $data): ClinicBilling
    {
        return app(TenantManager::class)->runForClinicId($billing->clinic_id ? (int) $billing->clinic_id : null, function () use ($billing, $data): ClinicBilling {
            $tenantConn = (new ClinicBilling())->getConnectionName();

            return DB::connection($tenantConn)->transaction(function () use ($billing, $data) {
            $startsAt = Carbon::parse($data['starts_at']);
            $clinic = $billing->clinic;

            $discountPercent = !empty($data['discount_percent']) ? (float)$data['discount_percent'] : 0.0;
            $discountAmount = !empty($data['discount_amount']) ? (float)$data['discount_amount'] : 0.0;

            if ($billing->isAddon()) {
                $unitPrice = isset($data['amount']) ? (float)$data['amount'] : (float)$billing->amount;
                $grossAmount = $unitPrice;
                $discountResult = $this->calculateDiscount($grossAmount, $discountPercent, $discountAmount);

                $billing->update([
                    'amount'           => $unitPrice,
                    'starts_at'        => $startsAt->toDateString(),
                    'ends_at'          => null,
                    'auto_renew'       => false,
                    'months_count'     => 0,
                    'discount_percent' => $discountResult['discount_percent'],
                    'discount_amount'  => $discountResult['discount_amount'],
                    'gross_amount'     => $grossAmount,
                    'net_amount'       => $discountResult['net_amount'],
                    'payment_status'   => $data['payment_status'] ?? $billing->payment_status,
                ]);

                $this->activityLogService->log(
                    $billing->clinic_id,
                    'update_subscription_invoice',
                    "تم تعديل بيانات فاتورة الميزة الإضافية #{$billing->id} للعيادة بواسطة Master Admin.",
                    $billing
                );

                return $billing;
            }

            $monthsCount = max(1, (int)$data['months_count']);
            $endsAt = (clone $startsAt)->addMonths($monthsCount);

            if ($clinic && $clinic->starts_at && $startsAt->lt(Carbon::parse($clinic->starts_at))) {
                throw ValidationException::withMessages([
                    'starts_at' => "تاريخ بداية الفاتورة ({$startsAt->format('Y-m-d')}) يجب أن يكون أكبر من أو يساوي تاريخ بداية اشتراك العيادة بالمنصة ({$clinic->starts_at->format('Y-m-d')}).",
                ]);
            }

            if ($clinic && $clinic->ends_at && $endsAt->gt(Carbon::parse($clinic->ends_at))) {
                throw ValidationException::withMessages([
                    'months_count' => "تاريخ نهاية الفاتورة المحسوب ({$endsAt->format('Y-m-d')}) يتجاوز تاريخ نهاية اشتراك العيادة الكلي بالمنصة ({$clinic->ends_at->format('Y-m-d')}).",
                ]);
            }

            // Date Overlap Validation Rule for Update (excluding itself and add-on invoices)
            $previousBilling = ClinicBilling::subscriptions()
                ->where('clinic_id', $billing->clinic_id)
                ->where('id', '!=', $billing->id)
                ->latest('ends_at')
                ->first();
            if ($previousBilling && $previousBilling->ends_at && $endsAt->lte(Carbon::parse($previousBilling->ends_at))) {
                throw ValidationException::withMessages([
                    'starts_at' => "تاريخ نهاية الفاتورة الجديد ({$endsAt->format('Y-m-d')}) يجب ألا يسبق أو يطابق تاريخ نهاية فاتورة سابقة للعيادة ({$previousBilling->ends_at->format('Y-m-d')}).",
                ]);
            }

            $monthlyPrice = (float)$data['amount'];
            $grossAmount = $monthlyPrice * $monthsCount;

            $discountPercent = !empty($data['discount_percent']) ? (float)$data['discount_percent'] : 0.0;
            $discountAmount = !empty($data['discount_amount']) ? (float)$data['discount_amount'] : 0.0;

            // Extract and run discount validation and calculation
            $discountResult = $this->calculateDiscount($grossAmount, $discountPercent, $discountAmount);
            $discountPercent = $discountResult['discount_percent'];
            $discountAmount = $discountResult['discount_amount'];
            $netAmount = $discountResult['net_amount'];

            $billing->update([
                'amount'           => $monthlyPrice,
                'starts_at'        => $startsAt->toDateString(),
                'ends_at'          => $endsAt->toDateString(),
                'auto_renew'       => isset($data['auto_renew']) ? (bool)$data['auto_renew'] : false,
                'months_count'     => $monthsCount,
                'discount_percent' => $discountPercent,
                'discount_amount'  => $discountAmount,
                'gross_amount'     => $grossAmount,
                'net_amount'       => $netAmount,
                'payment_status'   => $data['payment_status'] ?? $billing->payment_status,
            ]);

            // Log Activity via Service
            $this->activityLogService->log(
                $billing->clinic_id,
                'update_subscription_invoice',
                "تم تعديل بيانات الفاتورة #{$billing->id} للعيادة بواسطة Master Admin.",
                $billing
            );

            return $billing;
            });
        });
    }

    /**
     * Renew an existing clinic subscription by creating a new 1-month invoice at current package + active features price without discounts.
     *
     * @param ClinicBilling $billing
     * @return ClinicBilling
     */
    public function renewSubscription(ClinicBilling $billing): ClinicBilling
    {
        if ($billing->isAddon()) {
            throw ValidationException::withMessages([
                'renew' => 'لا يمكن تجديد فاتورة ميزة إضافية تُدفع لمرة واحدة (One-time Add-on).',
            ]);
        }

        return app(TenantManager::class)->runForClinicId($billing->clinic_id ? (int) $billing->clinic_id : null, function () use ($billing): ClinicBilling {
            $tenantConn = (new ClinicBilling())->getConnectionName();

            return DB::connection($tenantConn)->transaction(function () use ($billing) {
                $clinic = $billing->clinic;
                if (! $clinic) {
                    $clinic = Clinic::findOrFail($billing->clinic_id);
                }

                // Calculate start date: if previous ends_at is in future, start from it; otherwise start from today
                $currentEnd = Carbon::parse($billing->ends_at);
                $startsAt = $currentEnd->isFuture() ? $currentEnd : now();

                // Renew for exactly 1 month
                $monthsCount = 1;
                $endsAt = (clone $startsAt)->addMonth();

                // Check clinic overall subscription boundary
                if ($clinic->ends_at && $endsAt->gt(Carbon::parse($clinic->ends_at))) {
                    throw ValidationException::withMessages([
                        'renew' => "تاريخ نهاية التجديد ({$endsAt->format('Y-m-d')}) يتجاوز تاريخ نهاية عقد اشتراك العيادة بالمنصة ({$clinic->ends_at->format('Y-m-d')}). يرجى تمديد عقد العيادة من شاشة العيادات أولاً.",
                    ]);
                }

                // Calculate current monthly price (base package price + active extra addon features, without discounts)
                $details = $this->getClinicPackageDetails($clinic);
                $packageId = $details['package_id'] ?? $billing->package_id;
                $monthlyPrice = (float) $details['monthly_price'];
                $grossAmount = $monthlyPrice;
                $netAmount = $monthlyPrice; // No discounts on auto renew

                $newBilling = ClinicBilling::create([
                    'clinic_id'        => $clinic->id,
                    'package_id'       => $packageId,
                    'invoice_type'     => ClinicBilling::TYPE_SUBSCRIPTION,
                    'amount'           => $monthlyPrice,
                    'billing_cycle'    => 'monthly',
                    'starts_at'        => $startsAt->toDateString(),
                    'ends_at'          => $endsAt->toDateString(),
                    'auto_renew'       => true,
                    'months_count'     => 1,
                    'discount_percent' => 0,
                    'discount_amount'  => 0,
                    'gross_amount'     => $grossAmount,
                    'net_amount'       => $netAmount,
                    'payment_status'   => 'paid',
                ]);

                // Log Activity via Service
                $this->activityLogService->log(
                    $clinic->id,
                    'renew_subscription_invoice',
                    "تم تجديد اشتراك العيادة '{$clinic->name}' تلقائياً لمدة شهر جديد حتى {$endsAt->toDateString()} بمبلغ {$netAmount} ج.م بدون خصومات.",
                    $newBilling
                );

                return $newBilling;
            });
        });
    }

    /**
     * Delete a subscription invoice.
     *
     * @param ClinicBilling $billing
     * @return bool
     */
    public function deleteSubscription(ClinicBilling $billing): bool
    {
        return app(TenantManager::class)->runForClinicId($billing->clinic_id ? (int) $billing->clinic_id : null, function () use ($billing): bool {
            $this->activityLogService->log(
                $billing->clinic_id,
                'delete_subscription_invoice',
                "تم حذف فاتورة الاشتراك #{$billing->id} للعيادة '{$billing->clinic->name}'.",
                $billing
            );

            return (bool) $billing->delete();
        });
    }

    /**
     * Update payment status of a subscription invoice.
     *
     * @param ClinicBilling $billing
     * @param string $status
     * @return ClinicBilling
     */
    public function updatePaymentStatus(ClinicBilling $billing, string $status): ClinicBilling
    {
        return app(TenantManager::class)->runForClinicId($billing->clinic_id ? (int) $billing->clinic_id : null, function () use ($billing, $status): ClinicBilling {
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

    /**
     * Read-only lookup of active clinics whose subscriptions are expired or expiring within 7 days (safe for GET requests).
     *
     * @return array
     */
    public function getExpiringSubscriptions(): array
    {
        $thresholdDate = now()->addDays(7);
        $expiringClinics = [];

        $clinics = Clinic::select(['id', 'slug', 'name', 'database_name'])
            ->where('status', 'active')
            ->get();

        if ($clinics->isEmpty()) {
            return [];
        }

        $tenantManager = app(TenantManager::class);
        $latestBillingEndDates = collect();

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $clinicIds = $clinics->pluck('id');
            $latestBillingEndDates = ClinicBilling::subscriptions()
                ->whereIn('clinic_id', $clinicIds)
                ->select('clinic_id', DB::raw('MAX(ends_at) as max_ends_at'))
                ->groupBy('clinic_id')
                ->pluck('max_ends_at', 'clinic_id');
        } else {
            foreach ($clinics->groupBy(fn (Clinic $clinic) => $clinic->getDatabaseName()) as $dbName => $dbClinics) {
                $dbClinicIds = $dbClinics->pluck('id')->all();
                $rows = $tenantManager->runInDatabase((string) $dbName, function () use ($dbClinicIds) {
                    return ClinicBilling::subscriptions()
                        ->whereIn('clinic_id', $dbClinicIds)
                        ->select('clinic_id', DB::raw('MAX(ends_at) as max_ends_at'))
                        ->groupBy('clinic_id')
                        ->pluck('max_ends_at', 'clinic_id');
                });
                foreach ($rows as $cId => $maxEnd) {
                    $latestBillingEndDates->put($cId, $maxEnd);
                }
            }
        }

        foreach ($clinics as $clinic) {
            $maxEndsAt = $latestBillingEndDates->get($clinic->id);
            $lastBilling = $maxEndsAt ? (object) ['ends_at' => Carbon::parse($maxEndsAt)] : null;

            if (! $lastBilling || $lastBilling->ends_at->lte($thresholdDate)) {
                $expiringClinics[] = [
                    'clinic'             => $clinic,
                    'last_billing'       => $lastBilling,
                    'days_remaining'     => $lastBilling ? now()->diffInDays($lastBilling->ends_at, false) : 0,
                    'needs_new_invoice'  => true,
                ];
            }
        }

        return $expiringClinics;
    }

    /**
     * Check expiring or expired clinic subscriptions for daily reminder notifications (writes logs and notifications).
     *
     * @return array
     */
    public function checkExpiringSubscriptions(): array
    {
        $expiringClinics = $this->getExpiringSubscriptions();

        if ($expiringClinics === []) {
            return [];
        }

        $tenantManager = app(TenantManager::class);
        $today = now()->toDateString();

        $clinicsByDatabase = collect($expiringClinics)
            ->groupBy(fn (array $item): string => $item['clinic']->getDatabaseName());

        foreach ($clinicsByDatabase as $databaseName => $items) {
            $dbClinicIds = $items->map(fn (array $item): int => (int) $item['clinic']->id)->all();

            $tenantManager->runInDatabase((string) $databaseName, function () use ($items, $dbClinicIds, $today): void {
                $alreadyLoggedClinicIds = ActivityLog::whereIn('clinic_id', $dbClinicIds)
                    ->where('action', 'daily_subscription_expiry_reminder')
                    ->whereDate('created_at', $today)
                    ->pluck('clinic_id')
                    ->flip();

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

                        try {
                            $days = $lastBilling ? (int) now()->diffInDays($lastBilling->ends_at, false) : 0;
                            if ($days <= 0) {
                                app(\Modules\Notification\Services\AdminNotificationService::class)->notifySubscriptionExpired($clinic);
                            } else {
                                app(\Modules\Notification\Services\AdminNotificationService::class)->notifySubscriptionExpiring($clinic, $days);
                            }
                        } catch (\Throwable $e) {
                            \Illuminate\Support\Facades\Log::warning('[AdminNotification] Failed to notify subscription expiry: ' . $e->getMessage());
                        }
                    }
                }
            });
        }

        return $expiringClinics;
    }

    /**
     * Get paginated Patient Paymob Payments (Read-Only View for Master Admin).
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getPaginatedPatientPayments(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $tenantManager = app(TenantManager::class);

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $query = Payment::query()
                ->select([
                    'id', 'clinic_id', 'patient_id', 'appointment_id',
                    'transaction_id', 'paymob_order_id', 'payment_method',
                    'amount', 'status', 'refund_reason', 'created_at',
                ])
                ->with([
                    'patient:id,clinic_id,name,phone',
                    'patient.clinic:id,name',
                ]);

            if (! empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->where('transaction_id', 'like', "%{$search}%")
                      ->orWhere('paymob_order_id', 'like', "%{$search}%")
                      ->orWhereHas('patient', function ($pq) use ($search) {
                          $pq->where('name', 'like', "%{$search}%")
                             ->orWhere('phone', 'like', "%{$search}%")
                             ->orWhereHas('clinic', function ($cq) use ($search) {
                                 $cq->where('name', 'like', "%{$search}%");
                             });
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

        $clinicsById = Clinic::select(['id', 'name'])->get()->keyBy('id');
        $matchingClinicIds = null;
        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $matchingClinicIds = Clinic::where('name', 'like', "%{$search}%")->pluck('id')->all();
        }

        return $tenantManager->paginateAcrossDatabases(
            queryFactory: function () use ($filters, $matchingClinicIds) {
                $query = Payment::withoutGlobalScopes()
                    ->select([
                        'id', 'clinic_id', 'patient_id', 'appointment_id',
                        'transaction_id', 'paymob_order_id', 'payment_method',
                        'amount', 'status', 'refund_reason', 'created_at',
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
            orderBy: [['created_at', 'desc'], ['id', 'desc']],
            hydrator: static function (Payment $payment) use ($clinicsById): void {
                if ($payment->patient) {
                    $payment->patient->setRelation('clinic', $clinicsById->get($payment->patient->clinic_id));
                }
            }
        );
    }

    /**
     * Validate and calculate discount for subscription.
     *
     * @param float $grossAmount
     * @param float $discountPercent
     * @param float $discountAmount
     * @return array
     * @throws ValidationException
     */
    private function calculateDiscount(float $grossAmount, float $discountPercent, float $discountAmount): array
    {
        if ($discountPercent > 0 && $discountAmount > 0) {
            throw ValidationException::withMessages([
                'discount_percent' => 'لا يمكن إدخال نسبة خصم وقيمة خصم ثابتة معاً. يرجى إدخال أحدهما فقط.',
            ]);
        }

        if ($discountPercent > 0) {
            $discountAmount = round(($grossAmount * $discountPercent) / 100, 2);
        } else if ($discountAmount > 0) {
            $discountPercent = $grossAmount > 0 ? round(($discountAmount / $grossAmount) * 100, 2) : 0;
        }

        $netAmount = max(0, round($grossAmount - $discountAmount, 2));

        return [
            'discount_percent' => $discountPercent,
            'discount_amount'  => $discountAmount,
            'net_amount'       => $netAmount,
        ];
    }
}
