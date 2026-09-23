<?php

namespace Database\Seeders;

use App\Models\Clinic;
use App\Models\Specialty;
use Illuminate\Database\Seeder;

/**
 * CentralTenantSeeder
 * ────────────────────
 * Ensures central tenant configuration is present if needed.
 */
class CentralTenantSeeder extends Seeder
{
    public function run(): void
    {
        $existing = Clinic::where('is_central_tenant', true)->first();
        if ($existing) {
            $this->command?->info("Central tenant already exists (ID: {$existing->id}, Slug: {$existing->slug}). Skipping creation.");
            return;
        }

        $slug = config('tenancy.central_tenant_slug', 'dlinic');
        $specialty = Specialty::first();

        if (! $specialty) {
            $this->command?->warn('No specialties found. Please run SpecialtyTableSeeder first.');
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

        $this->command?->info("Central tenant '{$clinic->slug}' ready (ID: {$clinic->id}) on database '{$clinic->database_name}'.");
    }
}
