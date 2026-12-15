<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

Artisan::command('clinicflows:seed', function () {
    if (app()->environment('production')) {
        $this->error('Clinic flow fixtures are disabled in production.');

        return 1;
    }

    $this->call('db:seed', ['--class' => \Database\Seeders\ClinicFlowBaselineSeeder::class]);
    $this->info('Clinic flow baseline seeded idempotently.');

    return 0;
})->purpose('Seed the deterministic patient/doctor clinic flow fixture');

// Heartbeat read by /health: proves the scheduler is still running.
Schedule::call(fn () => \Illuminate\Support\Facades\Cache::put(\App\Http\Controllers\HealthCheckController::SCHEDULER_HEARTBEAT_KEY, now()->timestamp, 600))
    ->name('health-heartbeat')->everyMinute()->onOneServer()->withoutOverlapping(5);
// Queue workers run under supervisor on the server (/etc/supervisor/conf.d/dlinic.conf):
// dlinic-queue (default: payments, OTP, booking messages), dlinic-queue-notifications and
// dlinic-queue-background (--timeout=600, under retry_after 660 in config/queue.php), so a slow
// broadcast or a video compression never delays a payment. Deploys restart them (queue:restart).
// Nightly database backup (14 days kept; BACKUP_PATH / BACKUP_DISK in .env).
Schedule::command('db:backup')->dailyAt('03:30')->onOneServer()->withoutOverlapping(120);
// Nightly copy of uploaded files (R2 + local) and the app key files, next to the database backups.
Schedule::command('files:backup')->dailyAt('03:50')->onOneServer()->withoutOverlapping(120);

Schedule::command('sanctum:prune-expired --hours=24')->daily()->onOneServer()->withoutOverlapping(30);
// Failed queue jobs are kept 30 days (long enough to look into and retry), then removed.
Schedule::command('queue:prune-failed --hours=720')->daily()->onOneServer()->withoutOverlapping(30);
Schedule::command('subscriptions:check-expiring')->daily()->onOneServer()->withoutOverlapping(60);
Schedule::command('contracts:check-expiring')->daily()->onOneServer()->withoutOverlapping(60);
Schedule::command('clinic-stories:delete-expired')->hourly()->onOneServer()->withoutOverlapping(30);
Schedule::command('notifications:prune-stale')->daily()->onOneServer()->withoutOverlapping(60);
// Expired login codes, past slot holds and old call signals (they only matter for a short time).
Schedule::command('db:prune-transient')->dailyAt('04:15')->onOneServer()->withoutOverlapping(60);
Schedule::command('family:remind-national-ids')->dailyAt('18:00')->onOneServer()->withoutOverlapping(30);
Schedule::command('clinic-videos:delete-expired')->daily()->onOneServer()->withoutOverlapping(60);
Schedule::command('chat-attachments:delete-expired')->daily()->onOneServer()->withoutOverlapping(60);
Schedule::command('appointments:cancel-expired-payments')->everyFiveMinutes()->onOneServer()->withoutOverlapping(15);
Schedule::command('appointments:send-payment-reminders')->everyFifteenMinutes()->onOneServer()->withoutOverlapping(30);
Schedule::command('appointments:send-attendance-reminders')->hourly()->onOneServer()->withoutOverlapping(30);
Schedule::command('payments:reconcile')->everyFifteenMinutes()->onOneServer()->withoutOverlapping(30);
Schedule::command('admin:refresh-dashboard-metrics')->everyFiveMinutes()->onOneServer()->withoutOverlapping(15);
Schedule::call(fn () => app(\Modules\Clinic\Services\ClinicAppService::class)->recoverStaleBuilds())
    ->name('clinic-app-build-recovery')->everyFiveMinutes()->onOneServer()->withoutOverlapping();
Schedule::call(fn () => app(\Modules\Clinic\Services\ClinicAppService::class)->pruneOldBuildArtifacts())
    ->name('clinic-app-artifact-retention')->daily()->onOneServer()->withoutOverlapping();
Schedule::call(fn () => app(\Modules\Clinic\Services\ClinicAppService::class)->pruneAbandonedBuildWorkspaces())
    ->name('clinic-app-workspace-cleanup')->daily()->onOneServer()->withoutOverlapping();
Schedule::command('model:prune', ['--model' => [\App\Models\AdminSession::class]])->daily()->onOneServer()->withoutOverlapping(60);
Schedule::call(fn () => app(\App\Services\Admin\TelescopeRetentionService::class)->pruneIfEnabled())
    ->name('telescope-retention-cleanup')->daily()->onOneServer()->withoutOverlapping();
