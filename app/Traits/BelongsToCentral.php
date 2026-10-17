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

        try {
            $centralConn = (string) config('tenancy.central_connection', 'central');
            $centralDriver = config("database.connections.{$centralConn}.driver");
            $defaultDriver = config('database.connections.'.config('database.default').'.driver');

            if ($centralDriver === 'sqlite' || $defaultDriver === 'sqlite' || config('database.default') === 'sqlite') {
                return null;
            }

            if (\Illuminate\Support\Facades\DB::connection()->getDriverName() === 'sqlite') {
                return null;
            }
        } catch (\Throwable $e) {
            return null;
        }

        return config('tenancy.central_connection', 'central');
    }
}
