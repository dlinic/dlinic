<?php

namespace Modules\Payment\Observers;

use Illuminate\Support\Facades\Cache;
use Modules\Payment\Models\ClinicBilling;
use Modules\Payment\Services\BillingService;

class ClinicBillingObserver
{
    /**
     * Handle the ClinicBilling "saved" event.
     */
    public function saved(ClinicBilling $billing): void
    {
        $this->clearCache();
    }

    /**
     * Handle the ClinicBilling "deleted" event.
     */
    public function deleted(ClinicBilling $billing): void
    {
        $this->clearCache();
    }

    protected function clearCache(): void
    {
        Cache::forget('admin_dashboard_stats_v5');
        Cache::forget('admin_dashboard_tenant_metrics_v1');
        BillingService::forgetExpiringSubscriptionsCache();
    }
}
