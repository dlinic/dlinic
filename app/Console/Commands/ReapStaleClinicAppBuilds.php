<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\Clinic\Services\ClinicAppService;

/**
 * Reverts white-label apps stuck in the "building" state, so a lost
 * dispatch or a dead build worker never locks a clinic out of rebuilding.
 */
class ReapStaleClinicAppBuilds extends Command
{
    protected $signature = 'clinic-apps:reap-stale-builds {--hours=2 : Revert builds older than this many hours}';

    protected $description = 'Revert white-label apps stuck in building state back to draft';

    public function handle(ClinicAppService $appService): int
    {
        $hours = (int) $this->option('hours');

        $reverted = $appService->reapStaleBuilds($hours);

        if ($reverted > 0) {
            $this->info("Reverted {$reverted} stale build(s) back to draft.");
        } else {
            $this->info('No stale builds found.');
        }

        return self::SUCCESS;
    }
}
