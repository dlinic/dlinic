<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Modules\Clinic\Models\ClinicPolicy;

class ClinicPoliciesSeeder extends Seeder
{
    /**
     * Seed default single-record policy/info pages (terms, refund, privacy, contact, about)
     * for every clinic without overwriting existing clinic customizations.
     */
    public function run(): void
    {
        $clinics = Clinic::query()->get();
        if ($clinics->isEmpty()) {
            return;
        }

        $tenantManager = app(TenantManager::class);
        $useMultiDb = (bool) config('tenancy.multi_database', true)
            && ! app()->runningUnitTests()
            && config('database.default') !== 'sqlite';

        foreach ($clinics as $clinic) {
            if ($useMultiDb && $clinic->getDatabaseName()) {
                $tenantManager->setTenant($clinic);
                $tenantManager->switchDatabase($clinic->getDatabaseName());
            } else {
                $tenantManager->setTenant($clinic);
            }

            $connection = (new ClinicPolicy())->getConnectionName();
            if (! Schema::connection($connection)->hasTable('clinic_policies')) {
                continue;
            }

            ClinicPolicy::seedDefaultsForClinic($clinic);
        }

        if ($useMultiDb) {
            $tenantManager->switchCentral();
        }
    }
}
