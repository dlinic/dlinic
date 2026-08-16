<?php

namespace App\Observers;

use App\Models\ClinicBilling;
use Illuminate\Support\Facades\Cache;

class ClinicBillingObserver
{
    /**
     * Handle the ClinicBilling "saved" event.
     */
    public function saved(ClinicBilling $billing): void
    {
        Cache::forget('admin_dashboard_stats_v5');
    }

    /**
     * Handle the ClinicBilling "deleted" event.
     */
    public function deleted(ClinicBilling $billing): void
    {
        Cache::forget('admin_dashboard_stats_v5');
    }
}
