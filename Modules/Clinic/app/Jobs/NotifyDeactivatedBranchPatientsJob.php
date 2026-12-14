<?php

declare(strict_types=1);

namespace Modules\Clinic\Jobs;

use App\Services\Tenancy\TenantManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Clinic\Models\Branch;
use Modules\Clinic\Services\BranchService;

class NotifyDeactivatedBranchPatientsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30];

    public int $timeout = 120;

    public function __construct(
        public readonly int $clinicId,
        public readonly int $branchId,
    ) {
        $this->onQueue(\App\Support\Queues::NOTIFICATIONS);
    }

    public function handle(TenantManager $tenantManager, BranchService $branchService): void
    {
        $tenantManager->runForClinicId($this->clinicId, function () use ($branchService): void {
            $branch = Branch::withoutGlobalScopes()
                ->where('clinic_id', $this->clinicId)
                ->find($this->branchId);

            if (! $branch) {
                return;
            }

            $branchService->notifyPatientsForDeactivatedBranch($branch);
        });
    }
}
