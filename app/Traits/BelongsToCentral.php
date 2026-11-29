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
        if (app()->runningUnitTests() && ! config('tenancy.simulate_multi_database_in_tests', false)) {
            return null;
        }

        try {
            $centralConn = (string) config('tenancy.central_connection', 'central');
            if (config("database.connections.{$centralConn}")) {
                return $centralConn;
            }
        } catch (\Throwable $e) {
            return null;
        }

        return config('tenancy.central_connection', 'central');
    }
}
