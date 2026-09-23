<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\Specialty;
use App\Services\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MultiDatabaseTenancyTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        DB::setDefaultConnection(config('database.default'));
        parent::tearDown();
    }

    public function test_central_models_can_be_queried(): void
    {
        $specialty = Specialty::create([
            'name' => 'طب وجراحة العيون',
            'slug' => 'ophthalmology',
            'is_active' => true,
        ]);

        $clinic = Clinic::create([
            'name' => 'عيادة النور',
            'slug' => 'al-noor',
            'doctor_name' => 'د. محمد',
            'doctor_phone' => '01000000000',
            'specialty_id' => $specialty->id,
            'primary_color' => '#10B981',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('clinics', ['slug' => 'al-noor']);
        $this->assertDatabaseHas('specialties', ['slug' => 'ophthalmology']);
    }

    public function test_tenant_manager_switches_context_and_resolves_database_name(): void
    {
        $specialty = Specialty::create([
            'name' => 'جلدية',
            'slug' => 'dermatology',
            'is_active' => true,
        ]);

        $clinic = Clinic::create([
            'name' => 'عيادة الشفاء',
            'slug' => 'el-shifaa',
            'doctor_name' => 'د. هاني',
            'doctor_phone' => '01111111111',
            'specialty_id' => $specialty->id,
            'primary_color' => '#3B82F6',
            'status' => 'active',
        ]);

        $tenantManager = app(TenantManager::class);
        $tenantManager->setTenant($clinic);

        $this->assertTrue($tenantManager->hasTenant());
        $this->assertEquals($clinic->id, $tenantManager->getTenantId());
        $this->assertEquals(config('tenancy.default_tenant_database', 'dlinic_app'), $clinic->getDatabaseName());

        // When custom database_name is set
        $clinic->database_name = 'dlinic_clinic_el-shifaa';
        $this->assertEquals('dlinic_clinic_el-shifaa', $clinic->getDatabaseName());

        $tenantManager->switchCentral();
        $this->assertNotEmpty(DB::getDefaultConnection());
    }

    public function test_artisan_tenants_migrate_runs_successfully(): void
    {
        $specialty = Specialty::create([
            'name' => 'أسنان',
            'slug' => 'dentistry',
            'is_active' => true,
        ]);

        $clinic = Clinic::create([
            'name' => 'عيادة الابتسامة',
            'slug' => 'smile-clinic',
            'doctor_name' => 'د. سارة',
            'doctor_phone' => '01222222222',
            'specialty_id' => $specialty->id,
            'primary_color' => '#F59E0B',
            'status' => 'active',
        ]);

        $this->artisan('tenants:migrate', ['--clinic' => (string) $clinic->id])
            ->assertExitCode(0);
    }
}
