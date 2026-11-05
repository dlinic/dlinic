<?php

namespace Tests\Feature\Seeders;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use Database\Seeders\ClinicFlowBaselineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ClinicFlowBaselineSeederFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('specialties')) {
            $this->artisan('migrate', ['--force' => true]);
        }
        if (! Schema::hasTable('patients')) {
            $this->artisan('migrate', ['--path' => 'database/migrations/tenant', '--force' => true]);
        }
    }

    public function test_baseline_seed_is_idempotent_and_has_minimum_graph(): void
    {
        $this->seed(ClinicFlowBaselineSeeder::class);
        $first = [Clinic::count(), ClinicStaff::withoutGlobalScopes()->where('staff_type', 'doctor')->count(), Patient::withoutGlobalScopes()->count()];
        $this->seed(ClinicFlowBaselineSeeder::class);
        $second = [Clinic::count(), ClinicStaff::withoutGlobalScopes()->where('staff_type', 'doctor')->count(), Patient::withoutGlobalScopes()->count()];
        $this->assertSame($first, $second);
        $this->assertGreaterThanOrEqual(3, $first[0]);
        $this->assertGreaterThanOrEqual(3, $first[1]);
        $this->assertGreaterThanOrEqual(4, $first[2]);
    }
}
