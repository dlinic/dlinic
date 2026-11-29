<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\Clinic;
use App\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * BelongsToTenant
 * ────────────────
 * Drop-in trait for any Eloquent model that has a `clinic_id` column.
 *
 * It provides two automatic behaviours:
 *
 * 1. **Global Scope (READ protection)**: Every SELECT query on this model
 *    is automatically filtered by `WHERE clinic_id = <current tenant>`.
 *
 * 2. **Auto-inject on CREATE (WRITE protection)**: When creating a new
 *    record without an explicit clinic_id, the current tenant's ID is
 *    injected automatically.
 *
 * Usage:
 *   class Appointment extends Model {
 *       use BelongsToTenant;
 *   }
 *
 * To bypass scoping (e.g. for Super Admin), use:
 *   app(TenantManager::class)->enableCentralBypass();
 *
 * Or for a single query:
 *   Appointment::withoutGlobalScope(TenantScope::class)->get();
 */
trait BelongsToTenant
{
    /**
     * Boot the trait: register global scope and model event listener.
     */
    public static function bootBelongsToTenant(): void
    {
        // 1. Apply global scope for all read operations
        static::addGlobalScope(new TenantScope);

        // 2. Auto-inject clinic_id on creating
        static::creating(function ($model) {
            if (empty($model->clinic_id) && tenant_id()) {
                $model->clinic_id = tenant_id();
            }
        });
    }

    /**
     * Relationship: Model belongs to Clinic (tenant).
     *
     * Only defined if the model doesn't already have a clinic() relationship.
     */
    public function tenantClinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class, 'clinic_id');
    }

    /**
     * Set the connection name for tenant models.
     *
     * When multi_database is disabled (all clinics share one DB),
     * return null to use the default connection (mysql on device).
     * When multi_database is enabled, route to the 'tenant' connection.
     */
    public function getConnectionName(): ?string
    {
        if (config('tenancy.simulate_multi_database_in_tests', false)) {
            return config('tenancy.tenant_connection', 'tenant');
        }

        if (app()->runningUnitTests()) {
            return null;
        }

        if (config('database.default') === 'sqlite') {
            return null;
        }

        // Single-database mode: use the default connection (no separate tenant connection)
        if (! config('tenancy.multi_database', true)) {
            return null;
        }

        return config('tenancy.tenant_connection', 'tenant');
    }

    /**
     * Resolve route-bound tenant models across isolated clinic databases during central bypass.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        $tenantManager = app(\App\Services\Tenancy\TenantManager::class);

        if (! $tenantManager->isCentralBypass() || ! $tenantManager->isMultiDatabaseEnabled()) {
            return parent::resolveRouteBinding($value, $field);
        }

        $column = $field ?? $this->getRouteKeyName();
        $requestedClinicId = request()?->query('clinic_id') ?? request()?->input('clinic_id');

        if ($requestedClinicId !== null && $requestedClinicId !== '' && is_numeric($requestedClinicId)) {
            return $tenantManager->runForClinicId((int) $requestedClinicId, function () use ($column, $value, $requestedClinicId) {
                return static::withoutGlobalScopes()
                    ->where($column, $value)
                    ->where('clinic_id', (int) $requestedClinicId)
                    ->first();
            });
        }

        $foundInDefault = static::withoutGlobalScopes()->where($column, $value)->first();
        if ($foundInDefault) {
            return $foundInDefault;
        }

        $defaultDb = $tenantManager->getDefaultTenantDatabaseName();
        foreach ($tenantManager->getDistinctDatabases() as $databaseName) {
            if ($databaseName === $defaultDb) {
                continue;
            }

            $found = $tenantManager->runInDatabase($databaseName, function () use ($column, $value) {
                return static::withoutGlobalScopes()->where($column, $value)->first();
            });

            if ($found) {
                return $found;
            }
        }

        return null;
    }
}
