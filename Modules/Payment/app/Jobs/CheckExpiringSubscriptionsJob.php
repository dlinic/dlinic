<?php

declare(strict_types=1);

namespace Modules\Payment\Jobs;

use App\Services\Admin\BillingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CheckExpiringSubscriptionsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 300;

    public function handle(BillingService $billingService): void
    {
        $lifecycle = app(\Modules\Payment\Services\SubscriptionLifecycleService::class);
        $trialLifecycle = app(\Modules\Payment\Services\TrialLifecycleService::class);
        // Package switches paid to start today take effect first.
        app(\Modules\Payment\Services\PlatformBillingActivationService::class)->applyDueScheduledSwitches();
        // Paid since it was stopped: back on before anything else (respecting awaiting_kyc_activation guard).
        $lifecycle->reactivateRenewed();
        // Daily trial reminders (Day 3 through Day 7) and auto-suspension of ended trials.
        $trialLifecycle->suspendEndedTrials();
        $trialLifecycle->sendDailyReminders();
        // Ended trials that never subscribed: archived after 90 days, deleted after 180 (warned a week before each).
        app(\Modules\Payment\Services\TrialCleanupService::class)->run();
        // Daily reminders while the paid subscription is ending (and the notice on its last day)...
        $billingService->checkExpiringSubscriptions();
        // ...then the clinic stops on the day its paid subscription ends.
        $lifecycle->suspendExpired();
    }
}
