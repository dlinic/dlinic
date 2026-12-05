<?php

declare(strict_types=1);

namespace Modules\Clinic\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Modules\Clinic\Services\ClinicAppService;
use Modules\Clinic\Exceptions\BuildLockBusyException;

/**
 * BuildClinicAppJob
 * -----------------
 * Executes long-running white-label mobile app builds outside HTTP requests
 * and outside database transactions so database locks and connections are never held.
 */
class BuildClinicAppJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // Lock contention releases the job; do not exhaust attempts while waiting.
    public int $tries = 0;

    public int $timeout;

    public bool $failOnTimeout = true;

    public function __construct(
        public int $clinicAppId,
        public int $buildNumber,
        public string $targetPlatform = 'both',
        public array $configJsonPayload = [],
        public ?int $clinicId = null,
        public ?int $causerId = null,
        public ?string $causerType = null,
        public int $rescheduleAttempt = 0,
    ) {
        $platformTimeout = max(60, (int) config('clinicapps.platform_build_timeout', 1800));
        $multiplier = $this->targetPlatform === 'both' ? 2 : 1;
        $this->timeout = ($platformTimeout * $multiplier) + 300;
    }

    public function handle(ClinicAppService $clinicAppService): void
    {
        $lock = null;
        if (! config('clinicapps.allow_parallel_builds', false)) {
            $lock = Cache::lock('clinic_app_build_runner', $this->timeout + 300);
            if (! $lock->get()) {
                $this->release(30);
                return;
            }
        }
        try {
            try {
                $clinicAppService->processQueuedRealBuild(
                    $this->clinicAppId,
                    $this->buildNumber,
                    $this->targetPlatform,
                    $this->configJsonPayload,
                    $this->clinicId,
                    $this->causerId,
                    $this->causerType,
                    $this->rescheduleAttempt,
                );
            } catch (BuildLockBusyException) {
                $this->release(30);
            }
        } finally {
            $lock?->release();
        }
    }

    public function failed(\Throwable $exception): void
    {
        if ($this->clinicId && array_key_exists('clinic_id', $this->configJsonPayload)
            && (int) $this->configJsonPayload['clinic_id'] !== $this->clinicId) {
            return;
        }
        app(ClinicAppService::class)->handleQueuedBuildFailure(
            $this->clinicAppId,
            $this->buildNumber,
            $exception,
            $this->clinicId,
            $this->causerId,
            $this->causerType,
        );
    }
}
