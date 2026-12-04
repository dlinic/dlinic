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

Schedule::command('subscriptions:check-expiring')->daily();
Schedule::command('contracts:check-expiring')->daily();
Schedule::command('clinic-stories:delete-expired')->hourly();
Schedule::command('clinic-videos:delete-expired')->daily();
Schedule::command('chat-attachments:delete-expired')->daily();
Schedule::command('appointments:cancel-expired-payments')->everyFiveMinutes();
Schedule::command('appointments:send-payment-reminders')->everyFifteenMinutes();
Schedule::command('appointments:send-attendance-reminders')->hourly();
Schedule::command('payments:reconcile')->everyFifteenMinutes();
Schedule::command('clinic-apps:reap-stale-builds')->hourly();
Schedule::command('admin:refresh-dashboard-metrics')->everyFiveMinutes();
Schedule::command('model:prune', ['--model' => [\App\Models\AdminSession::class]])->daily();
Schedule::call(fn () => app(\App\Services\Admin\TelescopeRetentionService::class)->pruneIfEnabled())
    ->name('telescope-retention-cleanup')->daily()->withoutOverlapping();
