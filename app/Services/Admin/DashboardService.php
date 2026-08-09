<?php

namespace App\Services\Admin;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\ClinicBilling;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Get dashboard statistics with database caching.
     *
     * @param bool $forceRefresh
     * @return array
     */
    public function getStats(bool $forceRefresh = false): array
    {
        $cacheKey = 'admin_dashboard_stats';

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        // Cache the dashboard stats for 10 minutes (600 seconds)
        return Cache::remember($cacheKey, 600, function () {
            return [
                'clinics' => [
                    'total' => Clinic::count(),
                    'active' => Clinic::where('subscription_status', 'active')->count(),
                    'suspended' => Clinic::where('subscription_status', 'suspended')->count(),
                    'inactive' => Clinic::where('subscription_status', 'inactive')->count(),
                ],
                'staff_and_patients' => [
                    'doctors' => ClinicStaff::where('role', 'doctor')->count(),
                    'secretaries' => ClinicStaff::where('role', 'secretary')->count(),
                    'patients' => Patient::count(),
                ],
                'revenues' => [
                    'monthly' => ClinicBilling::where('status', 'paid')
                        ->whereMonth('paid_at', now()->month)
                        ->whereYear('paid_at', now()->year)
                        ->sum('amount'),
                    'annual' => ClinicBilling::where('status', 'paid')
                        ->whereYear('paid_at', now()->year)
                        ->sum('amount'),
                ],
                'overdue_clinics_count' => ClinicBilling::where('status', 'overdue')
                    ->distinct('clinic_id')
                    ->count('clinic_id'),
                'chart_data' => $this->getClinicGrowthData(),
            ];
        });
    }

    /**
     * Get clinic registration growth month-by-month for the current year.
     *
     * @return array
     */
    protected function getClinicGrowthData(): array
    {
        $currentYear = now()->year;

        // Fetch counts grouped by month
        $monthlyCounts = Clinic::select(
            DB::raw('MONTH(created_at) as month'),
            DB::raw('COUNT(*) as count')
        )
            ->whereYear('created_at', $currentYear)
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('count', 'month')
            ->toArray();

        // Initialize 12 months array with 0 count
        $growth = [];
        for ($month = 1; $month <= 12; $month++) {
            $growth[] = $monthlyCounts[$month] ?? 0;
        }

        return $growth;
    }
}
