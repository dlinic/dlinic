<?php

namespace Database\Seeders;

use App\Models\Clinic;
use App\Models\Specialty;
use Illuminate\Database\Seeder;

/**
 * CentralTenantSeeder
 * ────────────────────
 * Creates or updates the central platform tenant ('dlinic').
 *
 * This clinic represents the Dlinic Hub itself — the shared platform
 * where all workspace clinics live by default. In dedicated (white-label)
 * mode, this seeder is still safe to run; the central tenant simply
 * won't be used as the active tenant.
 *
 * Must run AFTER: SpecialtyTableSeeder (needs at least one specialty).
 * Must run BEFORE: ClinicSeeder (other clinics may reference system data).
 */
class CentralTenantSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $slug = config('tenancy.central_tenant_slug', 'dlinic');
        $specialty = Specialty::first();

        if (! $specialty) {
            $this->command->warn('No specialties found. Please run SpecialtyTableSeeder first.');
            return;
        }

        $clinic = Clinic::updateOrCreate(
            ['slug' => $slug],
            [
                'name'               => 'Dlinic Platform',
                'doctor_name'        => 'System',
                'doctor_phone'       => '0000000000',
                'specialty_id'       => $specialty->id,
                'primary_color'      => '#2563EB',
                'status'             => 'active',
                'app_type'           => 'workspace',
                'is_central_tenant'  => true,
                'database_name'      => config('tenancy.default_tenant_database', 'dlinic_app'),
            ]
        );

        $this->command->info("Central tenant '{$clinic->slug}' ready (ID: {$clinic->id}) on database '{$clinic->database_name}'.");

        // Provision and migrate the central tenant database (dlinic_app)
        app(\App\Services\Tenancy\TenantManager::class)->provisionTenantDatabase($clinic, fresh: true);
        app(\App\Services\Tenancy\TenantManager::class)->switchCentral();
    }
}
