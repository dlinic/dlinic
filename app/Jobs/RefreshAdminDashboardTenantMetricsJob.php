<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Admin\DashboardService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Notification\Services\PlatformBroadcastService;

/**
 * Aggregates cross-tenant dashboard counters outside the admin HTTP request.
 */
class RefreshAdminDashboardTenantMetricsJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct()
    {
        $this->onQueue(\App\Support\Queues::BACKGROUND);
    }

    public int $tries = 2;

    /** @var array<int, int> */
    public array $backoff = [15];

    public int $uniqueFor = 300;

    public function uniqueId(): string
    {
        return 'admin_dashboard_tenant_metrics';
    }

    public function handle(DashboardService $dashboardService, PlatformBroadcastService $broadcastService): void
    {
        $dashboardService->refreshTenantMetricsSnapshot();
        $broadcastService->refreshTokenCountsSnapshot();
    }
}
