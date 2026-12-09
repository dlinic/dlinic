<?php

namespace App\Support;

use App\Services\Tenancy\TenantManager;
use Illuminate\Support\Facades\Schema;

/**
 * Table existence that works with split databases.
 *
 * Production keeps platform tables (clinics, features, users) in the central
 * database and clinic data (staff, branches, appointments, chats) in the tenant
 * one, and the default connection switches to the tenant once a clinic is set.
 * A plain Schema::hasTable() therefore reports a central table as missing on
 * clinic requests and a tenant table as missing on the rest.
 */
final class TableCheck
{
    /** @var array<string, bool> */
    private static array $memo = [];

    public static function exists(string $table): bool
    {
        $key = config('database.default').'|'.$table;

        return self::$memo[$key] ??= self::lookup($table);
    }

    public static function flush(): void
    {
        self::$memo = [];
    }

    private static function lookup(string $table): bool
    {
        $manager = app(TenantManager::class);
        $connections = array_unique(array_filter([
            config('database.default'),
            $manager->getCentralConnectionName(),
            $manager->getTenantConnectionName(),
        ]));

        foreach ($connections as $connection) {
            try {
                if (config("database.connections.{$connection}") && Schema::connection($connection)->hasTable($table)) {
                    return true;
                }
            } catch (\Throwable) {
            }
        }

        return false;
    }
}
