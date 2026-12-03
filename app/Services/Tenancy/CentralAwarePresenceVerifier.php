<?php

declare(strict_types=1);

namespace App\Services\Tenancy;

use Illuminate\Validation\DatabasePresenceVerifier;

/**
 * Routes unqualified validation rules (exists/unique without an explicit connection)
 * for central/system tables to the central database connection when multi-database
 * tenancy is active, preventing "Table '<tenant_db>.clinics' doesn't exist" errors.
 */
class CentralAwarePresenceVerifier extends DatabasePresenceVerifier
{
    /**
     * Get a query builder for the given table.
     *
     * @param  string  $table
     * @return \Illuminate\Database\Query\Builder
     */
    protected function table($table)
    {
        if ($this->connection === null && $this->shouldUseCentralConnection((string) $table)) {
            $centralConnection = app(TenantManager::class)->getCentralConnectionName();

            return $this->db->connection($centralConnection)->table($table)->useWritePdo();
        }

        return parent::table($table);
    }

    protected function shouldUseCentralConnection(string $table): bool
    {
        $normalized = trim($table, " \t\n\r\0\x0B`");
        if ($normalized === '' || str_contains($normalized, '.')) {
            return false;
        }

        $tenantManager = app(TenantManager::class);
        if (! $tenantManager->isMultiDatabaseEnabled()) {
            return false;
        }

        $centralTables = array_merge(
            ['clinics'],
            (array) config('tenancy.system_tables', [])
        );

        return in_array($normalized, $centralTables, true);
    }
}
