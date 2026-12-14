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
        // Package switches paid to start today take effect first.
        app(\Modules\Payment\Services\PlatformBillingActivationService::class)->applyDueScheduledSwitches();
        // Paid since it was stopped: back on before anything else.
        $lifecycle->reactivateRenewed();
        // Daily reminders while the subscription is ending (and the notice on its last day)...
        $billingService->checkExpiringSubscriptions();
        // ...then the clinic stops on the day its paid subscription ends.
        $lifecycle->suspendExpired();
    }
}
