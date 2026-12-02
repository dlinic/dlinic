<?php

declare(strict_types=1);

namespace Modules\Clinic\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Clinic\Services\ClinicAppService;

/**
 * BuildClinicAppJob
 * -----------------
 * Executes long-running white-label mobile app builds outside HTTP requests
 * and outside database transactions so database locks and connections are never held.
 */
class BuildClinicAppJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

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
    }

    public function failed(\Throwable $exception): void
    {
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
