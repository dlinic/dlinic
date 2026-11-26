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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DashboardService
{
    /**
     * Get comprehensive master dashboard statistics with database caching.
     *
     * @param bool $forceRefresh
     * @return array
     */
    public function getStats(bool $forceRefresh = false): array
    {
        $cacheKey = 'admin_dashboard_stats_v5';

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, 300, function () {
            $now = now();
            $currentYear = $now->year;
            $currentMonth = $now->month;

            // 1. Clinics Metrics
            $totalClinics = Clinic::count();
            $activeClinics = Clinic::where('status', 'active')->count();
            $suspendedClinics = Clinic::where('status', 'suspended')->count();

            // Overdue clinics: ends_at < today
            $overdueClinicsCount = Clinic::whereNotNull('ends_at')
                ->where('ends_at', '<', $now->toDateString())
                ->count();

            // 2. Financials & Billing Metrics
            $totalRevenue = (float) ClinicBilling::where('payment_status', 'paid')->sum('net_amount');
            if ($totalRevenue == 0) {
                $totalRevenue = (float) ClinicBilling::where('payment_status', 'paid')->sum('amount');
            }

            $monthlyRevenue = (float) ClinicBilling::where('payment_status', 'paid')
                ->whereYear('created_at', $currentYear)
                ->whereMonth('created_at', $currentMonth)
                ->sum('net_amount');
            if ($monthlyRevenue == 0) {
                $monthlyRevenue = (float) ClinicBilling::where('payment_status', 'paid')
                    ->whereYear('created_at', $currentYear)
                    ->whereMonth('created_at', $currentMonth)
                    ->sum('amount');
            }

            $annualRevenue = (float) ClinicBilling::where('payment_status', 'paid')
                ->whereYear('created_at', $currentYear)
                ->sum('net_amount');
            if ($annualRevenue == 0) {
                $annualRevenue = (float) ClinicBilling::where('payment_status', 'paid')
                    ->whereYear('created_at', $currentYear)
                    ->sum('amount');
            }

            $unpaidInvoicesCount = ClinicBilling::whereIn('payment_status', ['pending', 'failed'])->count();
            $unpaidInvoicesAmount = (float) ClinicBilling::whereIn('payment_status', ['pending', 'failed'])->sum('net_amount');

            $avgRevenuePerClinic = $totalClinics > 0 ? round($totalRevenue / $totalClinics, 2) : 0;

            // 3. Platform Reach & Staff/Patients
            $totalMasterUsers = User::count();
            $totalStaff = 0;
            $totalDoctors = 0;
            $totalSecretaries = 0;
            $totalPatients = 0;
            $totalAppointments = 0;

            if (config('tenancy.multi_database') && config('database.default') !== 'sqlite') {
                $clinicsByDatabase = Clinic::select(['id', 'database_name'])
                    ->get()
                    ->groupBy(fn (Clinic $clinic) => $clinic->getDatabaseName());
                $tenantManager = app(\App\Services\Tenancy\TenantManager::class);
                foreach ($clinicsByDatabase as $databaseName => $databaseClinics) {
                    try {
                        $tenantManager->switchDatabase((string) $databaseName);
                        $totalStaff += ClinicStaff::count();
                        $totalDoctors += ClinicStaff::where('staff_type', 'doctor')->count();
                        $totalSecretaries += ClinicStaff::where('staff_type', 'secretary')->count();
                        $totalPatients += Patient::count();
                        $totalAppointments += Appointment::count();
                    } catch (\Throwable $exception) {
                        Log::error('Unable to aggregate dashboard metrics from tenant database.', [
                            'database' => $databaseName,
                            'clinic_ids' => $databaseClinics->pluck('id')->all(),
                            'exception' => $exception->getMessage(),
                        ]);
                    } finally {
                        $tenantManager->switchCentral();
                    }
                }
                $tenantManager->enableCentralBypass();
                $tenantManager->switchCentral();
            } else {
                $totalStaff = ClinicStaff::count();
                $totalDoctors = ClinicStaff::where('staff_type', 'doctor')->count();
                $totalSecretaries = ClinicStaff::where('staff_type', 'secretary')->count();
                $totalPatients = Patient::count();
                $totalAppointments = Appointment::count();
            }

            // 4. White-label Build Factory Metrics (Section 1.6)
            $totalApps = ClinicApp::count();
            $publishedApps = ClinicApp::where('status', 'published')->count();
            $inReviewApps = ClinicApp::whereIn('status', ['submitted', 'in_review'])->count();
            $buildingApps = ClinicApp::where('status', 'building')->count();
            $draftApps = ClinicApp::where('status', 'draft')->count();
            $readyApps = ClinicApp::where('status', 'ready')->count();
            $rejectedApps = ClinicApp::where('status', 'rejected')->count();
            $totalBuildsTriggered = (int) ClinicApp::sum('build_number');

            // 5. Feature Flags Metrics (Section 1.5)
            $totalActiveAddons = ClinicFeature::where('is_enabled', true)->count();
            $mostPopularAddon = Feature::select(['id', 'name'])
                ->withCount(['clinicFeatures' => function ($q) {
                    $q->where('is_enabled', true);
                }])
                ->orderBy('clinic_features_count', 'desc')
                ->first();

            // 6. Packages Distribution
            $mostPopularPackage = Package::select(['id', 'name'])
                ->withCount('billings')
                ->orderBy('billings_count', 'desc')
                ->first();

            // 7. Monthly Revenue Chart (12 Months)
            $isSqlite = DB::connection()->getDriverName() === 'sqlite';
            $monthSql = $isSqlite ? "CAST(strftime('%m', created_at) AS INTEGER) as month" : 'MONTH(created_at) as month';

            $monthlyRevenueChart = array_fill(0, 12, 0);
            $monthlyBillingData = ClinicBilling::where('payment_status', 'paid')
                ->whereYear('created_at', $currentYear)
                ->select(
                    DB::raw($monthSql),
                    DB::raw('SUM(net_amount) as total')
                )
                ->groupBy('month')
                ->pluck('total', 'month')
                ->toArray();

            for ($m = 1; $m <= 12; $m++) {
                $monthlyRevenueChart[$m - 1] = isset($monthlyBillingData[$m]) ? (float)$monthlyBillingData[$m] : 0;
            }

            // 8. Monthly Clinic Growth Chart (12 Months)
            $monthlyClinicGrowthChart = array_fill(0, 12, 0);
            $monthlyClinicData = Clinic::whereYear('created_at', $currentYear)
                ->select(
                    DB::raw($monthSql),
                    DB::raw('COUNT(id) as total')
                )
                ->groupBy('month')
                ->pluck('total', 'month')
                ->toArray();

            for ($m = 1; $m <= 12; $m++) {
                $monthlyClinicGrowthChart[$m - 1] = isset($monthlyClinicData[$m]) ? (int)$monthlyClinicData[$m] : 0;
            }

            // 9. Recent Activity Logs & Overdue Clinics Table
            $recentActivities = ActivityLog::select(['id', 'clinic_id', 'action', 'description', 'created_at'])
                ->with(['clinic:id,name'])
                ->latest()
                ->take(6)
                ->get();

            $overdueClinicsList = Clinic::select(['id', 'slug', 'name', 'ends_at'])
                ->with([
                    'activeSubscription' => fn ($q) => $q->select([
                        'clinic_billing.id',
                        'clinic_billing.clinic_id',
                        'clinic_billing.package_id',
                    ])->with('package:id,name'),
                ])
                ->whereNotNull('ends_at')
                ->where('ends_at', '<', $now->toDateString())
                ->orderBy('ends_at', 'asc')
                ->take(5)
                ->get();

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
                    'total_builds' => $totalBuildsTriggered,
                ],
                'features' => [
                    'total_addons' => $totalActiveAddons,
                    'popular_addon' => $mostPopularAddon ? $mostPopularAddon->name : 'لا يوجد',
                ],
                'packages' => [
                    'popular_package' => $mostPopularPackage ? $mostPopularPackage->name : 'لا يوجد',
                    'popular_package_count' => $mostPopularPackage ? $mostPopularPackage->billings_count : 0,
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
                    ],
                ],
                'recent_activities' => $recentActivities,
                'overdue_clinics_list' => $overdueClinicsList,
            ];
        });
    }
}
