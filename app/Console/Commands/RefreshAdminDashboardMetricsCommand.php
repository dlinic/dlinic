<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Admin\DashboardService;
use Illuminate\Console\Command;
use Modules\Notification\Services\PlatformBroadcastService;

class RefreshAdminDashboardMetricsCommand extends Command
{
    protected $signature = 'admin:refresh-dashboard-metrics';

    protected $description = 'Refresh cached cross-tenant super-admin dashboard metrics in the background.';

    public function handle(DashboardService $dashboardService, PlatformBroadcastService $broadcastService): int
    {
        $dashboardService->refreshTenantMetricsSnapshot();
        $broadcastService->refreshTokenCountsSnapshot();
        $this->info('Admin dashboard tenant metrics snapshot refreshed.');

        return self::SUCCESS;
    }
}
