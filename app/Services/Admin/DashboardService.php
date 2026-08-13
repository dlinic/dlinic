<?php

namespace App\Services\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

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
                'users' => [
                    'total' => User::count(),
                ],
                'clinics' => [
                    'total' => 0,
                    'active' => 0,
                    'suspended' => 0,
                    'inactive' => 0,
                ],
                'staff_and_patients' => [
                    'doctors' => 0,
                    'secretaries' => 0,
                    'patients' => 0,
                ],
                'revenues' => [
                    'monthly' => 0.00,
                    'annual' => 0.00,
                ],
                'overdue_clinics_count' => 0,
                'chart_data' => array_fill(0, 12, 0),
            ];
        });
    }
}
