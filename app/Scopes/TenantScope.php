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
 * The scope is skipped when:
 *  1. No tenant has been resolved for the current request.
 *  2. Central bypass is enabled (Super Admin viewing all clinics).
 */
class TenantScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        $manager = app(TenantManager::class);

        if ($manager->hasTenant() && ! $manager->isCentralBypass()) {
            $builder->where(
                $model->qualifyColumn('clinic_id'),
                $manager->getTenantId()
            );
        }
    }
}
