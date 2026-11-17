<?php

namespace Modules\Auth\Models;

use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

class PersonalAccessToken extends SanctumPersonalAccessToken
{
    /**
     * Find the token instance matching the given token across connections.
     *
     * In a multi-tenant / multi-database architecture, tokens may reside
     * in the active tenant database or central database.
     *
     * @param  string  $token
     * @return static|null
     */
    public static function findToken($token)
    {
        // 1. Try current default connection
        $found = parent::findToken($token);
        if ($found) {
            return $found;
        }

        // 2. If running on central/mysql, and tenant connection exists, try tenant database
        if (config('tenancy.multi_database') && !app()->runningUnitTests()) {
            $defaultConn = \Illuminate\Support\Facades\DB::getDefaultConnection();
            $tenantConn = config('tenancy.tenant_connection', 'tenant');
            $centralConn = config('tenancy.central_connection', 'central');

            if ($defaultConn !== $tenantConn && config("database.connections.{$tenantConn}")) {
                try {
                    $query = static::on($tenantConn);
                    $found = self::lookupTokenOnQuery($query, $token);
                    if ($found) {
                        return $found;
                    }
                } catch (\Throwable) {
                    // Ignore if tenant connection or table is unavailable
                }
            }

            if ($defaultConn !== $centralConn && config("database.connections.{$centralConn}")) {
                try {
                    $query = static::on($centralConn);
                    $found = self::lookupTokenOnQuery($query, $token);
                    if ($found) {
                        return $found;
                    }
                } catch (\Throwable) {
                    // Ignore if central connection or table is unavailable
                }
            }
        }

        return null;
    }

    /**
     * Get the tokenable model relationship without TenantScope restrictions.
     */
    public function tokenable()
    {
        $relation = $this->morphTo('tokenable');
        if (class_exists(\App\Scopes\TenantScope::class)) {
            $relation->withoutGlobalScope(\App\Scopes\TenantScope::class);
        }
        return $relation;
    }

    /**
     * Helper to lookup token hash on a specific model query.
     */
    protected static function lookupTokenOnQuery($query, string $token): ?self
    {
        if (strpos($token, '|') === false) {
            return $query->where('token', hash('sha256', $token))->first();
        }

        [$id, $plainToken] = explode('|', $token, 2);

        $instance = $query->find($id);

        if ($instance && hash_equals($instance->token, hash('sha256', $plainToken))) {
            return $instance;
        }

        return null;
    }
}
