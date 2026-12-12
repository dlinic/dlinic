<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Mobile\StaleNotificationCleaner;
use App\Services\Tenancy\TenantManager;
use Illuminate\Console\Command;

class PruneStaleNotifications extends Command
{
    protected $signature = 'notifications:prune-stale';

    protected $description = 'Delete patient notifications whose item (video, story, prescription, ...) was deleted';

    public function handle(StaleNotificationCleaner $cleaner, TenantManager $tenantManager): int
    {
        $removed = 0;
        $report = $tenantManager->forEachDatabaseWithReport(function () use ($cleaner, &$removed): void {
            $removed += $cleaner->prune();
        });

        foreach ($report['failed'] as $database => $error) {
            $this->warn("Database {$database}: {$error}");
        }

        $this->info("Removed {$removed} notifications that pointed at deleted items.");

        return self::SUCCESS;
    }
}
