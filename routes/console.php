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
