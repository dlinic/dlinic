<?php

namespace App\Services\Admin;

use App\Models\ActivityLog;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicBilling;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Package;
use App\Models\Patient;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DashboardService
{
    /** Query only the sections this operator is permitted to view. */
    public function getAuthorizedCards(User $user): array
    {
        $tenantMetrics = null;
        $getTenantMetrics = function () use (&$tenantMetrics): array {
            if ($tenantMetrics === null) {
                $tenantMetrics = $this->usesMultiDatabaseTenancy()
                    ? $this->getCachedTenantMetrics()
                    : $this->queryActiveDatabaseTenantMetrics();
            }

            return $tenantMetrics;
        };

        $sections = [
            ['admin.clinics.index', __('admin.menu.clinics'), fn () => Clinic::count()],
            ['admin.packages.index', __('admin.menu.packages'), fn () => Package::count()],
            ['admin.features.index', __('admin.menu.features'), fn () => Feature::count()],
            ['admin.clinic-apps.index', __('admin.menu.clinic_apps'), fn () => (int) ($getTenantMetrics()['total_apps'] ?? 0)],
            ['admin.subscriptions.index', __('admin.menu.subscriptions'), fn () => (int) ($getTenantMetrics()['total_billings'] ?? 0)],
        ];
        $cards = [];
        foreach ($sections as [$route, $label, $count]) {
            if (\App\Support\AdminAccess::routeAllowed($user, $route)) {
                $cards[] = ['route' => $route, 'label' => $label, 'count' => $count()];
            }
        }

        return $cards;
    }

    private const STATS_CACHE_KEY = 'admin_dashboard_stats_v5';

    private const TENANT_METRICS_CACHE_KEY = 'admin_dashboard_tenant_metrics_v1';

    /**
     * Get comprehensive master dashboard statistics with database caching.
     *
     * @param bool $forceRefresh
     * @return array
     */
    public function getStats(bool $forceRefresh = false): array
    {
        $refreshLockKey = self::TENANT_METRICS_CACHE_KEY.':refreshing';

        if ($forceRefresh) {
            Cache::forget(self::STATS_CACHE_KEY);

            if ($this->usesMultiDatabaseTenancy() && Cache::add($refreshLockKey, 1, 60)) {
                \App\Jobs\RefreshAdminDashboardTenantMetricsJob::dispatch();
            }
        }

        $cached = Cache::get(self::STATS_CACHE_KEY);
        if (is_array($cached) && ($cached['snapshot_meta']['status'] ?? 'complete') !== 'pending') {
            return $this->hydrateStatsPayload($cached);
        }

        $stats = $this->buildStatsPayload();

        // Never cache transient pending/unavailable snapshots for 5 minutes; otherwise
        // ?refresh=1 pins an empty dashboard even after the background job finishes.
        if (($stats['snapshot_meta']['status'] ?? 'complete') !== 'pending'
            && (bool) ($stats['snapshot_meta']['is_available'] ?? true)) {
            Cache::put(self::STATS_CACHE_KEY, $stats, 300);
        } else {
            Cache::forget(self::STATS_CACHE_KEY);
        }

        return $this->hydrateStatsPayload($stats);
    }

    /**
     * Build plain-array dashboard statistics payload suitable for cache serialization.
     *
     * @return array<string, mixed>
     */
    private function buildStatsPayload(): array
    {
        $now = now();

        // 1. Clinics Metrics (Central - single aggregate scan)
        $clinicAgg = Clinic::query()
            ->selectRaw(
                "COUNT(*) as total_clinics,
                 SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_clinics,
                 SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END) as suspended_clinics,
                 SUM(CASE WHEN ends_at IS NOT NULL AND ends_at < ? THEN 1 ELSE 0 END) as overdue_clinics",
                [$now->toDateString()]
            )
            ->first();

        $totalClinics = (int) ($clinicAgg->total_clinics ?? 0);
        $activeClinics = (int) ($clinicAgg->active_clinics ?? 0);
        $suspendedClinics = (int) ($clinicAgg->suspended_clinics ?? 0);
        $overdueClinicsCount = (int) ($clinicAgg->overdue_clinics ?? 0);

        // 2. Cross-Tenant Metrics (Billing, Staff/Patients/Appointments, Apps, Features, Package Counts)
        $totalMasterUsers = User::count();
        $tenantMetrics = $this->usesMultiDatabaseTenancy()
            ? $this->getCachedTenantMetrics()
            : $this->queryActiveDatabaseTenantMetrics();

        $totalRevenue = (float) ($tenantMetrics['total_revenue'] ?? 0);
        $monthlyRevenue = (float) ($tenantMetrics['monthly_revenue'] ?? 0);
        $annualRevenue = (float) ($tenantMetrics['annual_revenue'] ?? 0);
        $unpaidInvoicesCount = (int) ($tenantMetrics['unpaid_invoices_count'] ?? 0);
        $unpaidInvoicesAmount = (float) ($tenantMetrics['unpaid_invoices_amount'] ?? 0);
        $avgRevenuePerClinic = $totalClinics > 0 ? round($totalRevenue / $totalClinics, 2) : 0;

        $totalStaff = (int) ($tenantMetrics['total_staff'] ?? 0);
        $totalDoctors = (int) ($tenantMetrics['total_doctors'] ?? 0);
        $totalSecretaries = (int) ($tenantMetrics['total_secretaries'] ?? 0);
        $totalPatients = (int) ($tenantMetrics['total_patients'] ?? 0);
        $totalAppointments = (int) ($tenantMetrics['total_appointments'] ?? 0);

        // 3. White-label Build Factory Metrics (Section 1.6)
        $totalApps = (int) ($tenantMetrics['total_apps'] ?? 0);
        $publishedApps = (int) ($tenantMetrics['published_apps'] ?? 0);
        $inReviewApps = (int) ($tenantMetrics['in_review_apps'] ?? 0);
        $buildingApps = (int) ($tenantMetrics['building_apps'] ?? 0);
        $draftApps = (int) ($tenantMetrics['draft_apps'] ?? 0);
        $readyApps = (int) ($tenantMetrics['ready_apps'] ?? 0);
        $rejectedApps = (int) ($tenantMetrics['rejected_apps'] ?? 0);
        $failedApps = (int) ($tenantMetrics['failed_apps'] ?? 0);
        $totalBuildsTriggered = (int) ($tenantMetrics['total_builds'] ?? 0);

        // 4. Feature Flags Metrics (Section 1.5)
        $totalActiveAddons = (int) ($tenantMetrics['total_addons'] ?? 0);
        $mostPopularAddonName = $this->resolveMostPopularModelName(
            Feature::class,
            $tenantMetrics['feature_addon_counts'] ?? []
        );

        // 5. Packages Distribution
        [$mostPopularPackageName, $mostPopularPackageCount] = $this->resolveMostPopularModelWithCount(
            Package::class,
            $tenantMetrics['package_billing_counts'] ?? []
        );

        // 6. Monthly Revenue Chart (12 Months)
        $monthlyRevenueChart = array_values(array_map(
            'floatval',
            $tenantMetrics['monthly_revenue_chart'] ?? array_fill(0, 12, 0.0)
        ));

        // 7. Monthly Clinic Growth Chart (12 Months - Central)
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $monthSql = $isSqlite ? "CAST(strftime('%m', created_at) AS INTEGER) as month" : 'MONTH(created_at) as month';

        $yearStart = $now->copy()->startOfYear();
        $yearEnd = $now->copy()->endOfYear();

        $monthlyClinicGrowthChart = array_fill(0, 12, 0);
        $monthlyClinicData = Clinic::whereBetween('created_at', [$yearStart, $yearEnd])
            ->select(
                DB::raw($monthSql),
                DB::raw('COUNT(id) as total')
            )
            ->groupBy('month')
            ->pluck('total', 'month')
            ->toArray();

        for ($m = 1; $m <= 12; $m++) {
            $monthlyClinicGrowthChart[$m - 1] = isset($monthlyClinicData[$m]) ? (int) $monthlyClinicData[$m] : 0;
        }

        // 8. Recent Activity Logs (Central) & Overdue Clinics Table (serialized as plain arrays)
        $recentActivities = ActivityLog::select(['id', 'clinic_id', 'action', 'description', 'created_at'])
            ->with(['clinic:id,name'])
            ->latest()
            ->take(6)
            ->get()
            ->map(static fn (ActivityLog $log): array => [
                'id' => (int) $log->id,
                'clinic_id' => $log->clinic_id !== null ? (int) $log->clinic_id : null,
                'clinic_name' => $log->clinic?->name,
                'action' => (string) $log->action,
                'description' => $log->description,
                'created_at' => $log->created_at?->toIso8601String(),
            ])
            ->all();

        $overdueClinicsList = $this->getOverdueClinicsList($now->toDateString())
            ->map(static fn (Clinic $clinic): array => [
                'id' => (int) $clinic->id,
                'slug' => (string) ($clinic->slug ?? ''),
                'name' => (string) $clinic->name,
                'ends_at' => $clinic->ends_at?->toDateString(),
                'active_subscription' => $clinic->activeSubscription ? [
                    'id' => (int) $clinic->activeSubscription->id,
                    'clinic_id' => (int) $clinic->activeSubscription->clinic_id,
                    'package_id' => $clinic->activeSubscription->package_id !== null ? (int) $clinic->activeSubscription->package_id : null,
                    'package_name' => $clinic->activeSubscription->package?->name,
                ] : null,
            ])
            ->all();

        return [
            'clinics' => [
                'total' => $totalClinics,
                'active' => $activeClinics,
                'suspended' => $suspendedClinics,
                'overdue' => $overdueClinicsCount,
            ],
            'revenues' => [
                'total' => $totalRevenue,
                'monthly' => $monthlyRevenue,
                'annual' => $annualRevenue,
                'unpaid_count' => $unpaidInvoicesCount,
                'unpaid_amount' => $unpaidInvoicesAmount,
                'arpu' => $avgRevenuePerClinic,
            ],
            'users_and_staff' => [
                'master_users' => $totalMasterUsers,
                'total_staff' => $totalStaff,
                'doctors' => $totalDoctors,
                'secretaries' => $totalSecretaries,
                'patients' => $totalPatients,
                'appointments' => $totalAppointments,
            ],
            'apps' => [
                'total' => $totalApps,
                'published' => $publishedApps,
                'in_review' => $inReviewApps,
                'building' => $buildingApps,
                'draft' => $draftApps,
                'ready' => $readyApps,
                'rejected' => $rejectedApps,
                'failed' => $failedApps,
                'total_builds' => $totalBuildsTriggered,
            ],
            'features' => [
                'total_addons' => $totalActiveAddons,
                'popular_addon' => $mostPopularAddonName,
            ],
            'packages' => [
                'popular_package' => $mostPopularPackageName,
                'popular_package_count' => $mostPopularPackageCount,
            ],
            'charts' => [
                'revenue_monthly' => $monthlyRevenueChart,
                'clinic_growth' => $monthlyClinicGrowthChart,
                'app_status_distribution' => [
                    $publishedApps,
                    $inReviewApps,
                    $readyApps,
                    $buildingApps,
                    $draftApps,
                    $rejectedApps,
                    $failedApps,
                ],
            ],
            'recent_activities' => $recentActivities,
            'overdue_clinics_list' => $overdueClinicsList,
            'snapshot_meta' => [
                'status' => (string) ($tenantMetrics['snapshot_status'] ?? 'complete'),
                'is_available' => (bool) ($tenantMetrics['is_available'] ?? true),
                'updated_at' => $tenantMetrics['snapshot_updated_at'] ?? null,
                'databases_total' => (int) ($tenantMetrics['databases_total'] ?? 0),
                'databases_succeeded' => (int) ($tenantMetrics['databases_succeeded'] ?? 0),
                'databases_failed' => (int) ($tenantMetrics['databases_failed'] ?? 0),
                'failed_databases' => array_keys((array) ($tenantMetrics['failed_databases'] ?? [])),
            ],
        ];
    }

    /**
     * Hydrate cached plain-array dashboard lists into lightweight non-queried model collections for views/callers.
     *
     * @param  array<string, mixed>  $stats
     * @return array<string, mixed>
     */
    private function hydrateStatsPayload(array $stats): array
    {
        $recentRaw = $stats['recent_activities'] ?? [];
        if (is_array($recentRaw)) {
            $stats['recent_activities'] = collect($recentRaw)->map(static function ($row): ActivityLog {
                if ($row instanceof ActivityLog) {
                    return $row;
                }

                $row = (array) $row;
                $log = (new ActivityLog())->forceFill([
                    'id' => $row['id'] ?? null,
                    'clinic_id' => $row['clinic_id'] ?? null,
                    'action' => $row['action'] ?? '',
                    'description' => $row['description'] ?? null,
                    'created_at' => ! empty($row['created_at']) ? Carbon::parse($row['created_at']) : null,
                ]);
                $log->exists = true;

                $clinic = ! empty($row['clinic_name'])
                    ? (new Clinic())->forceFill([
                        'id' => $row['clinic_id'] ?? null,
                        'name' => $row['clinic_name'],
                    ])
                    : null;
                $log->setRelation('clinic', $clinic);

                return $log;
            });
        }

        $overdueRaw = $stats['overdue_clinics_list'] ?? [];
        if (is_array($overdueRaw)) {
            $stats['overdue_clinics_list'] = collect($overdueRaw)->map(static function ($row): Clinic {
                if ($row instanceof Clinic) {
                    return $row;
                }

                $row = (array) $row;
                $clinic = (new Clinic())->forceFill([
                    'id' => $row['id'] ?? null,
                    'slug' => $row['slug'] ?? '',
                    'name' => $row['name'] ?? '',
                    'ends_at' => $row['ends_at'] ?? null,
                ]);
                $clinic->exists = true;

                $subData = $row['active_subscription'] ?? null;
                $subscription = null;
                if (is_array($subData)) {
                    $subscription = (new ClinicBilling())->forceFill([
                        'id' => $subData['id'] ?? null,
                        'clinic_id' => $subData['clinic_id'] ?? null,
                        'package_id' => $subData['package_id'] ?? null,
                    ]);
                    $subscription->exists = true;

                    $package = ! empty($subData['package_name'])
                        ? (new Package())->forceFill([
                            'id' => $subData['package_id'] ?? null,
                            'name' => $subData['package_name'],
                        ])
                        : null;
                    $subscription->setRelation('package', $package);
                }

                $clinic->setRelation('activeSubscription', $subscription);

                return $clinic;
            });
        }

        return $stats;
    }

    /**
     * Aggregate cross-tenant staff, patient, appointment, billing, app, and feature metrics into the cached snapshot.
     *
     * @return array<string, mixed>
     */
    public function refreshTenantMetricsSnapshot(): array
    {
        $totals = $this->defaultTenantMetrics();
        $updatedAt = now()->toIso8601String();

        try {
            if (! $this->usesMultiDatabaseTenancy()) {
                $totals = array_merge($totals, $this->queryActiveDatabaseTenantMetrics());
                $totals['snapshot_status'] = 'complete';
                $totals['is_available'] = true;
                $totals['snapshot_updated_at'] = $updatedAt;
                $totals['databases_total'] = 1;
                $totals['databases_succeeded'] = 1;
                $totals['databases_failed'] = 0;
                $totals['failed_databases'] = [];

                Cache::put(self::TENANT_METRICS_CACHE_KEY, $totals, now()->addHours(24));
                Cache::forget(self::STATS_CACHE_KEY);

                return $totals;
            }

            $tenantManager = app(\App\Services\Tenancy\TenantManager::class);
            $report = $tenantManager->forEachDatabaseWithReport(function () use (&$totals): void {
                $dbMetrics = $this->queryActiveDatabaseTenantMetrics();
                $this->mergeTenantMetrics($totals, $dbMetrics);
            });

            $succeededCount = count($report['succeeded']);
            $failedCount = count($report['failed']);
            $totalCount = (int) $report['total'];

            $snapshotStatus = 'complete';
            if ($totalCount > 0 && $succeededCount === 0 && $failedCount > 0) {
                $snapshotStatus = 'unavailable';
            } elseif ($failedCount > 0) {
                $snapshotStatus = 'partial';
            }

            $totals['snapshot_status'] = $snapshotStatus;
            $totals['is_available'] = $snapshotStatus !== 'unavailable';
            $totals['snapshot_updated_at'] = $updatedAt;
            $totals['databases_total'] = $totalCount;
            $totals['databases_succeeded'] = $succeededCount;
            $totals['databases_failed'] = $failedCount;
            $totals['failed_databases'] = $report['failed'];

            Cache::put(self::TENANT_METRICS_CACHE_KEY, $totals, now()->addHours(24));
            Cache::forget(self::STATS_CACHE_KEY);

            return $totals;
        } finally {
            Cache::forget(self::TENANT_METRICS_CACHE_KEY.':refreshing');
        }
    }

    protected function usesMultiDatabaseTenancy(): bool
    {
        return app(\App\Services\Tenancy\TenantManager::class)->isMultiDatabaseEnabled();
    }

    /**
     * Read cached cross-tenant metrics or dispatch a background refresh without blocking HTTP requests.
     *
     * @return array<string, mixed>
     */
    protected function getCachedTenantMetrics(): array
    {
        $cached = Cache::get(self::TENANT_METRICS_CACHE_KEY);
        if (is_array($cached)) {
            return array_merge($this->defaultTenantMetrics(), $cached);
        }

        if (Cache::add(self::TENANT_METRICS_CACHE_KEY.':refreshing', 1, 60)) {
            \App\Jobs\RefreshAdminDashboardTenantMetricsJob::dispatch();
        }

        $populated = Cache::get(self::TENANT_METRICS_CACHE_KEY);
        if (is_array($populated)) {
            return array_merge($this->defaultTenantMetrics(), $populated);
        }

        return array_merge($this->defaultTenantMetrics(), [
            'snapshot_status' => 'pending',
            'is_available' => false,
            'snapshot_updated_at' => null,
        ]);
    }

    /**
     * Default empty structure for the cross-tenant metrics snapshot.
     *
     * @return array<string, mixed>
     */
    protected function defaultTenantMetrics(): array
    {
        return [
            'snapshot_status' => 'unavailable',
            'is_available' => false,
            'snapshot_updated_at' => null,
            'databases_total' => 0,
            'databases_succeeded' => 0,
            'databases_failed' => 0,
            'failed_databases' => [],
            'total_staff' => 0,
            'total_doctors' => 0,
            'total_secretaries' => 0,
            'total_patients' => 0,
            'total_appointments' => 0,
            'total_revenue' => 0.0,
            'monthly_revenue' => 0.0,
            'annual_revenue' => 0.0,
            'unpaid_invoices_count' => 0,
            'unpaid_invoices_amount' => 0.0,
            'total_billings' => 0,
            'monthly_revenue_chart' => array_fill(0, 12, 0.0),
            'total_apps' => 0,
            'published_apps' => 0,
            'in_review_apps' => 0,
            'building_apps' => 0,
            'draft_apps' => 0,
            'ready_apps' => 0,
            'rejected_apps' => 0,
            'failed_apps' => 0,
            'total_builds' => 0,
            'total_addons' => 0,
            'feature_addon_counts' => [],
            'package_billing_counts' => [],
        ];
    }

    /**
     * Merge one tenant database's metrics into the cross-tenant totals array.
     *
     * @param  array<string, mixed>  $totals
     * @param  array<string, mixed>  $dbMetrics
     */
    protected function mergeTenantMetrics(array &$totals, array $dbMetrics): void
    {
        $intKeys = [
            'total_staff',
            'total_doctors',
            'total_secretaries',
            'total_patients',
            'total_appointments',
            'unpaid_invoices_count',
            'total_billings',
            'total_apps',
            'published_apps',
            'in_review_apps',
            'building_apps',
            'draft_apps',
            'ready_apps',
            'rejected_apps',
            'failed_apps',
            'total_builds',
            'total_addons',
        ];
        foreach ($intKeys as $key) {
            $totals[$key] += (int) ($dbMetrics[$key] ?? 0);
        }

        $floatKeys = [
            'total_revenue',
            'monthly_revenue',
            'annual_revenue',
            'unpaid_invoices_amount',
        ];
        foreach ($floatKeys as $key) {
            $totals[$key] += (float) ($dbMetrics[$key] ?? 0);
        }

        for ($i = 0; $i < 12; $i++) {
            $totals['monthly_revenue_chart'][$i] += (float) ($dbMetrics['monthly_revenue_chart'][$i] ?? 0);
        }

        foreach ($dbMetrics['feature_addon_counts'] ?? [] as $featureId => $count) {
            $totals['feature_addon_counts'][$featureId] = ($totals['feature_addon_counts'][$featureId] ?? 0) + (int) $count;
        }

        foreach ($dbMetrics['package_billing_counts'] ?? [] as $packageId => $count) {
            $totals['package_billing_counts'][$packageId] = ($totals['package_billing_counts'][$packageId] ?? 0) + (int) $count;
        }
    }

    /**
     * Query staff, patient, appointment, billing, app, and feature totals for the currently active tenant connection.
     *
     * @return array<string, mixed>
     */
    protected function queryActiveDatabaseTenantMetrics(): array
    {
        $now = now();
        $currentYear = $now->year;
        $currentMonth = $now->month;

        $staffAgg = ClinicStaff::withoutGlobalScopes()
            ->selectRaw(
                'COUNT(*) as total_staff, SUM(CASE WHEN staff_type = ? THEN 1 ELSE 0 END) as total_doctors, SUM(CASE WHEN staff_type = ? THEN 1 ELSE 0 END) as total_secretaries',
                ['doctor', 'secretary']
            )
            ->first();

        $effectiveAmountSql = 'CASE WHEN net_amount > 0 THEN net_amount WHEN gross_amount = 0 AND discount_amount = 0 AND discount_percent = 0 THEN amount ELSE net_amount END';

        $billingAgg = ClinicBilling::withoutGlobalScopes()
            ->selectRaw(
                "COUNT(*) as total_billings,
                 COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN ({$effectiveAmountSql}) ELSE 0 END), 0) as total_revenue,
                 SUM(CASE WHEN payment_status IN ('pending', 'failed') THEN 1 ELSE 0 END) as unpaid_count,
                 COALESCE(SUM(CASE WHEN payment_status IN ('pending', 'failed') THEN ({$effectiveAmountSql}) ELSE 0 END), 0) as unpaid_amount"
            )
            ->first();

        $totalRevenue = (float) ($billingAgg->total_revenue ?? 0);
        $totalBillings = (int) ($billingAgg->total_billings ?? 0);
        $unpaidAgg = (object) [
            'unpaid_count' => (int) ($billingAgg->unpaid_count ?? 0),
            'unpaid_amount' => (float) ($billingAgg->unpaid_amount ?? 0),
        ];

        $billingConnection = (new ClinicBilling())->getConnection();
        $isSqlite = $billingConnection->getDriverName() === 'sqlite';
        $monthSql = $isSqlite
            ? "CAST(strftime('%m', created_at) AS INTEGER) as month"
            : 'MONTH(created_at) as month';

        $yearStart = $now->copy()->startOfYear();
        $yearEnd = $now->copy()->endOfYear();

        $monthlyBillingData = ClinicBilling::withoutGlobalScopes()
            ->where('payment_status', 'paid')
            ->whereBetween('created_at', [$yearStart, $yearEnd])
            ->select(
                DB::raw($monthSql),
                DB::raw("SUM({$effectiveAmountSql}) as total")
            )
            ->groupBy('month')
            ->pluck('total', 'month')
            ->toArray();

        $monthlyRevenueChart = array_fill(0, 12, 0.0);
        for ($m = 1; $m <= 12; $m++) {
            $monthlyRevenueChart[$m - 1] = isset($monthlyBillingData[$m]) ? (float) $monthlyBillingData[$m] : 0.0;
        }

        $monthlyRevenue = $monthlyRevenueChart[$currentMonth - 1];
        $annualRevenue = array_sum($monthlyRevenueChart);

        $packageBillingCounts = ClinicBilling::withoutGlobalScopes()
            ->whereNotNull('package_id')
            ->selectRaw('package_id, COUNT(*) as total')
            ->groupBy('package_id')
            ->pluck('total', 'package_id')
            ->map(fn ($count): int => (int) $count)
            ->all();

        $appAgg = ClinicApp::withoutGlobalScopes()
            ->selectRaw(
                "COUNT(*) as total_apps,
                 SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published_apps,
                 SUM(CASE WHEN status IN ('submitted', 'in_review') THEN 1 ELSE 0 END) as in_review_apps,
                 SUM(CASE WHEN status = 'building' THEN 1 ELSE 0 END) as building_apps,
                 SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft_apps,
                 SUM(CASE WHEN status = 'ready' THEN 1 ELSE 0 END) as ready_apps,
                 SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_apps,
                 SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_apps,
                 COALESCE(SUM(build_number), 0) as total_builds"
            )
            ->first();

        $featureCountsRaw = ClinicFeature::withoutGlobalScopes()
            ->where('is_enabled', true)
            ->selectRaw('feature_id, COUNT(*) as total')
            ->groupBy('feature_id')
            ->pluck('total', 'feature_id');

        $totalActiveAddons = (int) $featureCountsRaw->sum();

        $featureAddonCounts = $featureCountsRaw
            ->filter(static fn ($total, $featureId): bool => $featureId !== null && $featureId !== '')
            ->map(static fn ($count): int => (int) $count)
            ->all();

        return [
            'total_staff' => (int) ($staffAgg->total_staff ?? 0),
            'total_doctors' => (int) ($staffAgg->total_doctors ?? 0),
            'total_secretaries' => (int) ($staffAgg->total_secretaries ?? 0),
            'total_patients' => (int) Patient::withoutGlobalScopes()->count(),
            'total_appointments' => (int) Appointment::withoutGlobalScopes()->count(),
            'total_revenue' => $totalRevenue,
            'monthly_revenue' => $monthlyRevenue,
            'annual_revenue' => $annualRevenue,
            'unpaid_invoices_count' => (int) ($unpaidAgg->unpaid_count ?? 0),
            'unpaid_invoices_amount' => (float) ($unpaidAgg->unpaid_amount ?? 0),
            'total_billings' => $totalBillings,
            'monthly_revenue_chart' => $monthlyRevenueChart,
            'total_apps' => (int) ($appAgg->total_apps ?? 0),
            'published_apps' => (int) ($appAgg->published_apps ?? 0),
            'in_review_apps' => (int) ($appAgg->in_review_apps ?? 0),
            'building_apps' => (int) ($appAgg->building_apps ?? 0),
            'draft_apps' => (int) ($appAgg->draft_apps ?? 0),
            'ready_apps' => (int) ($appAgg->ready_apps ?? 0),
            'rejected_apps' => (int) ($appAgg->rejected_apps ?? 0),
            'failed_apps' => (int) ($appAgg->failed_apps ?? 0),
            'total_builds' => (int) ($appAgg->total_builds ?? 0),
            'total_addons' => $totalActiveAddons,
            'feature_addon_counts' => $featureAddonCounts,
            'package_billing_counts' => $packageBillingCounts,
        ];
    }

    /**
     * Resolve the most popular central model name from cross-tenant ID => count totals.
     *
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $modelClass
     * @param  array<int|string, int>  $countsById
     */
    protected function resolveMostPopularModelName(string $modelClass, array $countsById): string
    {
        [$name] = $this->resolveMostPopularModelWithCount($modelClass, $countsById);

        return $name;
    }

    /**
     * Resolve the most popular central model name and count from cross-tenant ID => count totals.
     *
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $modelClass
     * @param  array<int|string, int>  $countsById
     * @return array{0: string, 1: int}
     */
    protected function resolveMostPopularModelWithCount(string $modelClass, array $countsById): array
    {
        if (! empty($countsById)) {
            arsort($countsById);
            $existingNames = $modelClass::whereIn('id', array_keys($countsById))
                ->pluck('name', 'id');

            foreach ($countsById as $id => $count) {
                if ($existingNames->has($id)) {
                    return [(string) $existingNames->get($id), (int) $count];
                }
            }
        }

        $fallback = $modelClass::select(['id', 'name'])->first();

        return [$fallback ? (string) $fallback->name : __('dashboard.no_popular_addon'), 0];
    }

    /**
     * Load overdue clinics along with each clinic's activeSubscription from its respective database.
     */
    protected function getOverdueClinicsList(string $today)
    {
        if (! $this->usesMultiDatabaseTenancy()) {
            return Clinic::select(['id', 'slug', 'name', 'ends_at'])
                ->with([
                    'activeSubscription' => fn ($q) => $q->select([
                        'clinic_billing.id',
                        'clinic_billing.clinic_id',
                        'clinic_billing.package_id',
                    ])->with('package:id,name'),
                ])
                ->whereNotNull('ends_at')
                ->where('ends_at', '<', $today)
                ->orderBy('ends_at', 'asc')
                ->take(5)
                ->get();
        }

        $clinics = Clinic::select(['id', 'slug', 'name', 'ends_at', 'database_name'])
            ->whereNotNull('ends_at')
            ->where('ends_at', '<', $today)
            ->orderBy('ends_at', 'asc')
            ->take(5)
            ->get();

        if ($clinics->isEmpty()) {
            return $clinics;
        }

        $tenantManager = app(\App\Services\Tenancy\TenantManager::class);
        $subscriptionsByClinicId = [];

        foreach ($clinics->groupBy(fn (Clinic $clinic): string => $clinic->getDatabaseName()) as $databaseName => $dbClinics) {
            $clinicIds = $dbClinics->pluck('id')->all();

            try {
                $rows = $tenantManager->runInDatabase((string) $databaseName, function () use ($clinicIds) {
                    return ClinicBilling::withoutGlobalScopes()
                        ->select(['id', 'clinic_id', 'package_id'])
                        ->whereIn('id', function ($sub) use ($clinicIds): void {
                            $sub->selectRaw('MAX(id)')
                                ->from('clinic_billing')
                                ->whereIn('clinic_id', $clinicIds)
                                ->where(function ($q): void {
                                    $q->where('invoice_type', ClinicBilling::TYPE_SUBSCRIPTION)
                                        ->orWhereNull('invoice_type');
                                })
                                ->groupBy('clinic_id');
                        })
                        ->get();
                });

                foreach ($rows as $row) {
                    $subscriptionsByClinicId[(int) $row->clinic_id] = $row;
                }
            } catch (\Throwable $exception) {
                Log::warning('Unable to load overdue clinic subscriptions from tenant database.', [
                    'database' => $databaseName,
                    'clinic_ids' => $clinicIds,
                    'exception' => $exception->getMessage(),
                ]);
            }
        }

        $packageIds = collect($subscriptionsByClinicId)
            ->pluck('package_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $packagesById = $packageIds !== []
            ? Package::select(['id', 'name'])->whereIn('id', $packageIds)->get()->keyBy('id')
            : collect();

        foreach ($clinics as $clinic) {
            $subscription = $subscriptionsByClinicId[(int) $clinic->id] ?? null;
            if ($subscription !== null) {
                $subscription->setRelation('package', $packagesById->get($subscription->package_id));
            }
            $clinic->setRelation('activeSubscription', $subscription);
        }

        return $clinics;
    }
}
