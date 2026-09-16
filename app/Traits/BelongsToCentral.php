<?php

declare(strict_types=1);

namespace App\Traits;

/**
 * Trait BelongsToCentral
 * ───────────────────────
 * Forces the model to query the central platform database in production/local,
 * while seamlessly using the default connection during unit/feature testing.
 */
trait BelongsToCentral
{
    public function getConnectionName(): ?string
    {
        if (app()->runningUnitTests()) {
            return null;
        }

        return config('tenancy.central_connection', 'central');
    }
}
