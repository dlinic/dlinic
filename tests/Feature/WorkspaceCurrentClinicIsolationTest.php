<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regression test for the cross-clinic workspace metadata leak (M1):
 * staff of clinic A must not read clinic B's profile/branches by
 * passing ?clinic_id= to /api/v1/workspace/current.
 */
class WorkspaceCurrentClinicIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_cannot_read_another_clinics_workspace_metadata(): void
    {
        $specialty = Specialty::create(['name' => 'باطنة', 'is_active' => true]);

        $clinicA = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الأمانة الأولى',
            'doctor_name' => 'د. أسامة فتحي',
            'doctor_phone' => '01012345001',
            'slug' => 'workspace-clinic-a',
            'primary_color' => '#0284c7',
            'status' => 'active',
        ]);

        $clinicB = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الضحية الثانية',
            'doctor_name' => 'د. منى شاكر',
            'doctor_phone' => '01012345002',
            'doctor_email' => 'victim@workspace.test',
            'slug' => 'workspace-clinic-b',
            'primary_color' => '#0d9488',
            'status' => 'active',
        ]);

        $role = Role::create([
            'clinic_id' => $clinicA->id,
            'name' => 'سكرتيرة',
            'is_default' => false,
        ]);

        $secretary = ClinicStaff::create([
            'clinic_id' => $clinicA->id,
            'role_id' => $role->id,
            'staff_type' => 'secretary',
            'name' => 'سكرتيرة العيادة الأولى',
            'phone' => '01012345009',
            'email' => 'secretary@workspace.test',
            'password' => bcrypt('Secret123!'),
            'is_active' => true,
        ]);

        $token = $secretary->createToken('workspace_token', ['guard:staff'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/workspace/current?clinic_id='.$clinicB->id);

        $response->assertOk();

        // The response must describe the caller's own clinic, never clinic B.
        $this->assertSame($clinicA->id, (int) $response->json('data.clinic.id'), $response->getContent());
        $response->assertJsonMissing(['name' => 'عيادة الضحية الثانية']);
        $response->assertJsonMissing(['doctor_name' => 'د. منى شاكر']);
    }
}
