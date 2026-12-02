<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\PlatformSetting;
use App\Services\ActivityLogService;
use Illuminate\Console\Command;

class PlatformWriteLockCommand extends Command
{
    protected $signature = 'platform:write-lock
        {action : on, off, or status}
        {--reason=migration : Reason recorded for audit logs}';

    protected $description = 'Manage the platform migration write-lock for HTTP mutations and background jobs';

    public function handle(ActivityLogService $activityLogService): int
    {
        $action = strtolower(trim((string) $this->argument('action')));
        $reason = (string) $this->option('reason');

        if ($action === 'status') {
            $locked = PlatformSetting::isWriteLocked();
            $this->line('Write lock: '.($locked ? 'ON ('.PlatformSetting::getWriteLockReason().')' : 'OFF'));

            return self::SUCCESS;
        }

        if (! in_array($action, ['on', 'off'], true)) {
            $this->error('Invalid action. Use: on, off, or status.');

            return self::FAILURE;
        }

        $enable = $action === 'on';
        $previous = PlatformSetting::isWriteLocked();

        PlatformSetting::setWriteLock($enable, $reason);

        $activityLogService->log(
            clinicId: null,
            action: $enable ? 'platform.write_lock.enabled' : 'platform.write_lock.disabled',
            description: $enable ? "Platform write-lock enabled ({$reason})" : 'Platform write-lock disabled',
            result: 'success',
            metadata: ['reason' => $reason, 'source' => 'artisan'],
            oldValues: ['platform_write_lock' => $previous],
            newValues: ['platform_write_lock' => $enable],
        );

        $this->info($enable ? "Platform write-lock enabled ({$reason})." : 'Platform write-lock disabled.');

        return self::SUCCESS;
    }
}
