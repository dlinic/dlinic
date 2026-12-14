<?php

use App\Services\Tenancy\TenantManager;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The clinic store was removed: its feature row goes, with the packages that listed it
 * and every clinic's switch for it (in each clinic database). Bills are left alone.
 */
return new class extends Migration
{
    private const KEY = 'clinic-store';

    public function up(): void
    {
        $central = DB::connection('mysql');
        if (! $central->getSchemaBuilder()->hasTable('features')) {
            return;
        }
        $featureId = $central->table('features')->where('key', self::KEY)->value('id');
        if (! $featureId) {
            return;
        }

        if ($central->getSchemaBuilder()->hasTable('package_feature')) {
            $central->table('package_feature')->where('feature_id', $featureId)->delete();
        }

        $tenants = app(TenantManager::class);
        foreach ($tenants->getDistinctDatabases() as $database) {
            try {
                $tenants->runInDatabase((string) $database, function () use ($tenants, $featureId) {
                    $connection = DB::connection($tenants->getTenantConnectionName());
                    if ($connection->getSchemaBuilder()->hasTable('clinic_features')) {
                        $connection->table('clinic_features')->where('feature_id', $featureId)->delete();
                    }
                });
            } catch (\Throwable $e) {
                // A clinic database that is not reachable keeps an unused switch; nothing reads it.
                report($e);
            }
        }

        $central->table('features')->where('id', $featureId)->delete();
    }

    public function down(): void
    {
        // The store is gone for good.
    }
};
