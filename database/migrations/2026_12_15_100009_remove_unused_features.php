<?php

use App\Services\Tenancy\TenantManager;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Remove the 5 unused/deprecated feature catalog rows:
 * discount-coupons, whatsapp-notifications, clinic-store, white-label-app, health-tracker.
 * Cleans up package_feature, clinic_features across all clinic databases, and features.
 */
return new class extends Migration
{
    private const KEYS = [
        'discount-coupons',
        'whatsapp-notifications',
        'clinic-store',
        'white-label-app',
        'health-tracker',
    ];

    public function up(): void
    {
        $centralConnection = config('tenancy.central_connection', 'mysql');
        $central = DB::connection($centralConnection);

        if (! $central->getSchemaBuilder()->hasTable('features')) {
            return;
        }

        $featureIds = $central->table('features')
            ->whereIn('key', self::KEYS)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($featureIds === []) {
            return;
        }

        if ($central->getSchemaBuilder()->hasTable('package_feature')) {
            $central->table('package_feature')->whereIn('feature_id', $featureIds)->delete();
        }

        if ($central->getSchemaBuilder()->hasTable('permissions')) {
            $central->table('permissions')->whereIn('feature_id', $featureIds)->update(['feature_id' => null]);
        }

        if ($central->getSchemaBuilder()->hasTable('clinic_features')) {
            $central->table('clinic_features')->whereIn('feature_id', $featureIds)->delete();
        }

        $tenants = app(TenantManager::class);
        foreach ($tenants->getDistinctDatabases() as $database) {
            try {
                $tenants->runInDatabase((string) $database, function () use ($tenants, $featureIds): void {
                    $connection = DB::connection($tenants->getTenantConnectionName());
                    if ($connection->getSchemaBuilder()->hasTable('clinic_features')) {
                        $connection->table('clinic_features')->whereIn('feature_id', $featureIds)->delete();
                    }
                });
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $central->table('features')->whereIn('id', $featureIds)->delete();
    }

    public function down(): void
    {
        // Unused features are permanently removed from the catalog.
    }
};
