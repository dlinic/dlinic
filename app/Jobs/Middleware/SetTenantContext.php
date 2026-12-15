<?php

declare(strict_types=1);

namespace App\Jobs\Middleware;

use App\Services\Tenancy\TenantManager;
use Closure;

/**
 * Ensures queued jobs that carry a `clinicId` or `clinic_id` property execute
 * with the matching tenant context active, and cleanly restores the previous
 * TenantManager state afterwards so worker processes never leak tenant state.
 */
class SetTenantContext
{
    public function __construct(
        private readonly ?int $clinicId = null,
    ) {}

    public function handle(object $job, Closure $next): mixed
    {
        $clinicId = $this->clinicId
            ?? (isset($job->clinicId) && is_numeric($job->clinicId) ? (int) $job->clinicId : null)
            ?? (isset($job->clinic_id) && is_numeric($job->clinic_id) ? (int) $job->clinic_id : null);

        if ($clinicId === null || $clinicId <= 0) {
            return $next($job);
        }

        $tenantManager = app(TenantManager::class);
        $previousTenant = $tenantManager->getTenant();
        $previousCentralBypass = $tenantManager->isCentralBypass();

        return $tenantManager->runForClinicIdShared($clinicId, function () use ($tenantManager, $clinicId, $previousTenant, $previousCentralBypass, $job, $next) {
            try {
                $clinic = \App\Models\Clinic::find($clinicId);
                if ($clinic) {
                    $tenantManager->disableCentralBypass();
                    $tenantManager->setTenant($clinic);
                }

                return $next($job);
            } finally {
                $tenantManager->forget();
                if ($previousTenant) {
                    $tenantManager->setTenant($previousTenant);
                }
                if ($previousCentralBypass) {
                    $tenantManager->enableCentralBypass();
                }
            }
        });
    }
}
