<?php

namespace Modules\Payment\Services;

use App\Models\ActivityLog;
use App\Models\Clinic;
use Modules\Payment\Models\ClinicBilling;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\Package;
use Modules\Payment\Models\Payment;
use App\Services\ActivityLogService;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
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
        $query = ClinicBilling::query()
            ->select([
                'id', 'clinic_id', 'package_id', 'months_count',
                'starts_at', 'ends_at', 'amount', 'gross_amount',
                'discount_percent', 'discount_amount', 'net_amount',
                'payment_status', 'created_at',
            ])
            ->with([
                'clinic:id,name,slug',
                'package:id,name',
            ]);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->whereHas('clinic', function ($cq) use ($search) {
                    $cq->where('name', 'like', "%{$search}%")
                       ->orWhere('doctor_name', 'like', "%{$search}%");
                })->orWhereHas('package', function ($pq) use ($search) {
                    $pq->where('name', 'like', "%{$search}%");
                });
            });
        }

        if (!empty($filters['clinic_id'])) {
            $query->where('clinic_id', $filters['clinic_id']);
        }

        if (!empty($filters['package_id'])) {
            $query->where('package_id', $filters['package_id']);
        }

        if (!empty($filters['billing_cycle'])) {
            $query->where('billing_cycle', $filters['billing_cycle']);
        }

        if (!empty($filters['payment_status'])) {
            $query->where('payment_status', $filters['payment_status']);
        }

        if (!empty($filters['from_date'])) {
            $query->whereDate('starts_at', '>=', $filters['from_date']);
        }

        if (!empty($filters['to_date'])) {
            $query->whereDate('starts_at', '<=', $filters['to_date']);
        }

        return $query->latest('id')->paginate($perPage)->withQueryString();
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
        $package = $clinic->currentPackage();
        if (!$package) {
            $package = Package::where('is_active', true)->first();
        }

        if ($package) {
            $package->load('features');
            $packageFeatureIds = $package->features->pluck('id')->toArray();
            $packageBasePrice = (float)$package->price;
        } else {
            $packageFeatureIds = [];
            $packageBasePrice = 0.0;
        }

        // Currently enabled features in clinic_features
        $activeClinicFeatures = ClinicFeature::where('clinic_id', $clinic->id)
            ->where('is_enabled', true)
            ->with('feature')
            ->get();

        $activeFeaturesSum = 0.0;
        $featuresList = [];

        foreach ($activeClinicFeatures as $cf) {
            if ($cf->feature) {
                $isIncludedInPackage = in_array($cf->feature_id, $packageFeatureIds);
                $featurePrice = (float)$cf->price;

                // Add to sum ONLY if feature is an extra Add-on (not included in base package)
                if (!$isIncludedInPackage) {
                    $activeFeaturesSum += $featurePrice;
                }

                $featuresList[] = [
                    'id'                     => $cf->feature->id,
                    'name'                   => $cf->feature->name,
                    'price'                  => $featurePrice,
                    'is_included_in_package' => $isIncludedInPackage,
                ];
            }
        }

        $monthlyPrice = $packageBasePrice + $activeFeaturesSum;

        // Last billing invoice for date overlap check
        $lastBilling = ClinicBilling::where('clinic_id', $clinic->id)->latest('ends_at')->first();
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
    }

    /**
     * Store a new subscription invoice for a clinic.
     *
     * @param array $data
     * @return ClinicBilling
     */
    public function storeSubscription(array $data): ClinicBilling
    {
        return DB::transaction(function () use ($data) {
            $clinic = Clinic::findOrFail($data['clinic_id']);
            $details = $this->getClinicPackageDetails($clinic);

            $packageId = $data['package_id'] ?? $details['package_id'];
            $package = Package::findOrFail($packageId);

            $startsAt = Carbon::parse($data['starts_at']);
            $monthsCount = max(1, (int)$data['months_count']);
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

            // Date Overlap Validation Rule: New ends_at must not be <= last invoice ends_at
            $lastBilling = ClinicBilling::where('clinic_id', $clinic->id)->latest('ends_at')->first();
            if ($lastBilling && $lastBilling->ends_at && $endsAt->lte(Carbon::parse($lastBilling->ends_at))) {
                throw ValidationException::withMessages([
                    'starts_at' => "تاريخ نهاية الفاتورة الجديد ({$endsAt->format('Y-m-d')}) يجب ألا يسبق أو يطابق تاريخ نهاية آخر فاتورة مسجلة للعيادة ({$lastBilling->ends_at->format('Y-m-d')}).",
                ]);
            }

            // Calculation
            $monthlyPrice = $details['monthly_price'];
            $grossAmount = $monthlyPrice * $monthsCount;

            $discountPercent = !empty($data['discount_percent']) ? (float)$data['discount_percent'] : 0.0;
            $discountAmount = !empty($data['discount_amount']) ? (float)$data['discount_amount'] : 0.0;

            // Extract and run discount validation and calculation
            $discountResult = $this->calculateDiscount($grossAmount, $discountPercent, $discountAmount);
            $discountPercent = $discountResult['discount_percent'];
            $discountAmount = $discountResult['discount_amount'];
            $netAmount = $discountResult['net_amount'];

            $billingData = [
                'clinic_id'        => $clinic->id,
                'package_id'       => $package->id,
                'amount'           => $monthlyPrice,
                'billing_cycle'    => $package->billing_cycle ?? 'monthly',
                'starts_at'        => $startsAt->toDateString(),
                'ends_at'          => $endsAt->toDateString(),
                'auto_renew'       => isset($data['auto_renew']) ? (bool)$data['auto_renew'] : false,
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
        return DB::transaction(function () use ($billing, $data) {
            $startsAt = Carbon::parse($data['starts_at']);
            $monthsCount = max(1, (int)$data['months_count']);
            $endsAt = (clone $startsAt)->addMonths($monthsCount);

            $clinic = $billing->clinic;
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

            // Date Overlap Validation Rule for Update (excluding itself)
            $previousBilling = ClinicBilling::where('clinic_id', $billing->clinic_id)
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
    }

    /**
     * Renew an existing clinic subscription by creating a new 1-month invoice at current package + active features price without discounts.
     *
     * @param ClinicBilling $billing
     * @return ClinicBilling
     */
    public function renewSubscription(ClinicBilling $billing): ClinicBilling
    {
        return DB::transaction(function () use ($billing) {
            $clinic = $billing->clinic;
            if (!$clinic) {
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
    }

    /**
     * Delete a subscription invoice.
     *
     * @param ClinicBilling $billing
     * @return bool
     */
    public function deleteSubscription(ClinicBilling $billing): bool
    {
        // Log Activity via Service
        $this->activityLogService->log(
            $billing->clinic_id,
            'delete_subscription_invoice',
            "تم حذف فاتورة الاشتراك #{$billing->id} للعيادة '{$billing->clinic->name}'.",
            $billing
        );

        return (bool) $billing->delete();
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
        $billing->update(['payment_status' => $status]);

        // Log Activity via Service
        $this->activityLogService->log(
            $billing->clinic_id,
            'change_subscription_payment_status',
            "تم تغيير حالة الفاتورة #{$billing->id} إلى '{$status}'.",
            $billing
        );

        return $billing;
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

        $clinics = Clinic::select(['id', 'slug', 'name'])
            ->where('status', 'active')
            ->get();

        if ($clinics->isEmpty()) {
            return [];
        }

        $clinicIds = $clinics->pluck('id');
        $latestBillingEndDates = ClinicBilling::whereIn('clinic_id', $clinicIds)
            ->select('clinic_id', DB::raw('MAX(ends_at) as max_ends_at'))
            ->groupBy('clinic_id')
            ->pluck('max_ends_at', 'clinic_id');

        foreach ($clinics as $clinic) {
            $maxEndsAt = $latestBillingEndDates->get($clinic->id);
            $lastBilling = $maxEndsAt ? (object) ['ends_at' => Carbon::parse($maxEndsAt)] : null;

            // If no billing exists or last billing ends within 7 days (or already past)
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

        $clinicIds = collect($expiringClinics)->pluck('clinic.id');
        $loggedClinicIds = ActivityLog::whereIn('clinic_id', $clinicIds)
            ->where('action', 'daily_subscription_expiry_reminder')
            ->whereDate('created_at', now()->toDateString())
            ->pluck('clinic_id')
            ->flip();

        foreach ($expiringClinics as $item) {
            $clinic = $item['clinic'];
            $lastBilling = $item['last_billing'];

            if (! $loggedClinicIds->has($clinic->id)) {
                $this->activityLogService->log(
                    $clinic->id,
                    'daily_subscription_expiry_reminder',
                    "تنبيه يومي: اقتراب/انتهاء اشتراك العيادة '{$clinic->name}' دون تسجيل فاتورة تغطي الفترة التالية.",
                    $clinic,
                    'System',
                    0
                );

                // Notify Admins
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

        if (!empty($filters['search'])) {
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

        if (!empty($filters['clinic_id'])) {
            $clinicId = $filters['clinic_id'];
            $query->where(function ($q) use ($clinicId) {
                $q->where('clinic_id', $clinicId)
                  ->orWhereHas('patient', function ($pq) use ($clinicId) {
                      $pq->where('clinic_id', $clinicId);
                  });
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->latest('id')->paginate($perPage)->withQueryString();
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
