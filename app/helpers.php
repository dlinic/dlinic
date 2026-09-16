<?php

declare(strict_types=1);

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;

if (! function_exists('tenant')) {
    /**
     * Get the currently active tenant (Clinic model).
     *
     * @return Clinic|null
     */
    function tenant(): ?Clinic
    {
        return app(TenantManager::class)->getTenant();
    }
}

if (! function_exists('tenant_id')) {
    /**
     * Get the currently active tenant's ID.
     *
     * @return int|null
     */
    function tenant_id(): ?int
    {
        return app(TenantManager::class)->getTenantId();
    }
}

if (! function_exists('is_hub_mode')) {
    /**
     * Is the application running in Hub (shared platform) mode?
     */
    function is_hub_mode(): bool
    {
        return app(TenantManager::class)->isHubMode();
    }
}

if (! function_exists('is_dedicated_mode')) {
    /**
     * Is the application running in Dedicated (white-label) mode?
     */
    function is_dedicated_mode(): bool
    {
        return app(TenantManager::class)->isDedicatedMode();
    }
}
