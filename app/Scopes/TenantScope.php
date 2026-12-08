<?php

declare(strict_types=1);

namespace App\Scopes;

use App\Services\Tenancy\TenantManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * TenantScope
 * ───────────
 * Global scope that automatically adds `WHERE clinic_id = ?` to every
 * query on models that use the BelongsToTenant trait.
 *
 * Security invariant (fail closed):
 *  - When central bypass is explicitly enabled (Super Admin / cross-tenant job),
 *    the scope does not restrict the query.
 *  - When a tenant is resolved, rows are restricted to `clinic_id = tenant_id`.
 *  - When NO tenant is resolved and central bypass is NOT enabled, the query
 *    fails closed (`WHERE 1 = 0`) so cross-tenant PHI can never leak silently.
 */
class TenantScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        $manager = app(TenantManager::class);

        if ($manager->isCentralBypass()) {
            return;
        }

        $tenantId = $manager->getEffectiveTenantId();
        if ($tenantId !== null) {
            $builder->where(
                $model->qualifyColumn('clinic_id'),
                $tenantId
            );

            return;
        }

        $builder->whereRaw('1 = 0');
    }
}
