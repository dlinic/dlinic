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
    ->name('health-heartbeat')->everyMinute();
// Workers for the notifications and background queues (the supervisor worker keeps
// "default": payments, OTP, booking messages). Each runs ~50s and is started again
// every minute, so a slow broadcast or a video compression never delays a payment.
Schedule::command('queue:work --queue='.\App\Support\Queues::NOTIFICATIONS.' --sleep=2 --tries=3 --max-time=50')
    ->name('queue-worker-notifications')->everyMinute()->withoutOverlapping(10)->runInBackground();
Schedule::command('queue:work --queue='.\App\Support\Queues::BACKGROUND.' --sleep=3 --tries=3 --max-time=50 --timeout=1800')
    ->name('queue-worker-background')->everyMinute()->withoutOverlapping(60)->runInBackground();
// Nightly database backup (14 days kept; BACKUP_PATH / BACKUP_DISK in .env).
Schedule::command('db:backup')->dailyAt('03:30')->onOneServer()->withoutOverlapping(120);
// Nightly copy of uploaded files (R2 + local) and the app key files, next to the database backups.
Schedule::command('files:backup')->dailyAt('03:50')->onOneServer()->withoutOverlapping(120);

Schedule::command('sanctum:prune-expired --hours=24')->daily()->onOneServer()->withoutOverlapping(30);
Schedule::command('subscriptions:check-expiring')->daily()->onOneServer()->withoutOverlapping(60);
Schedule::command('contracts:check-expiring')->daily()->onOneServer()->withoutOverlapping(60);
Schedule::command('clinic-stories:delete-expired')->hourly()->onOneServer()->withoutOverlapping(30);
Schedule::command('notifications:prune-stale')->daily()->onOneServer()->withoutOverlapping(60);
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
