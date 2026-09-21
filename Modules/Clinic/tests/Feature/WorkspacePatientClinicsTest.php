<?php

namespace Modules\Clinic\Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use App\Models\PatientGlobalProfile;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WorkspacePatientClinicsTest extends TestCase
{
    use RefreshDatabase;

    protected Specialty $specialty;
    protected Clinic $clinicA;
    protected Clinic $clinicB;
    protected Clinic $clinicC;
    protected Clinic $suspendedClinic;
    protected PatientGlobalProfile $globalProfile;
    protected Patient $patientRecordA;
    protected Patient $patientRecordB;
    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->specialty = Specialty::create([
            'name' => 'طب الأسنان',
            'is_active' => true,
        ]);

        $this->clinicA = Clinic::create([
            'specialty_id'  => $this->specialty->id,
            'name'          => 'عيادة الأمل',
            'doctor_name'   => 'د. أحمد',
            'doctor_phone'  => '01000000001',
            'primary_color' => '#1A56DB',
            'slug'          => 'clinic-amal',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        $this->clinicB = Clinic::create([
            'specialty_id'  => $this->specialty->id,
            'name'          => 'عيادة النور',
            'doctor_name'   => 'د. طارق',
            'doctor_phone'  => '01000000002',
            'primary_color' => '#0E9F6E',
            'slug'          => 'clinic-noor',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        $this->clinicC = Clinic::create([
            'specialty_id'  => $this->specialty->id,
            'name'          => 'عيادة الشفاء',
            'doctor_name'   => 'د. سارة',
            'doctor_phone'  => '01000000003',
            'primary_color' => '#F59E0B',
            'slug'          => 'clinic-shifa',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        $this->suspendedClinic = Clinic::create([
            'specialty_id'  => $this->specialty->id,
            'name'          => 'عيادة موقوفة',
            'doctor_name'   => 'د. موقوف',
            'doctor_phone'  => '01000000004',
            'primary_color' => '#EF4444',
            'slug'          => 'clinic-suspended',
            'status'        => 'suspended',
            'app_type'      => 'workspace',
        ]);

        $this->globalProfile = PatientGlobalProfile::create([
            'phone'    => '01099998888',
            'name'     => 'محمود حسن',
            'password' => Hash::make('password123'),
        ]);

        // Patient joined clinic A and clinic B
        $this->patientRecordA = Patient::create([
            'clinic_id'         => $this->clinicA->id,
            'phone'             => '01099998888',
            'name'              => 'محمود حسن',
            'password'          => $this->globalProfile->password,
            'global_profile_id' => $this->globalProfile->id,
        ]);

        $this->patientRecordB = Patient::create([
            'clinic_id'         => $this->clinicB->id,
            'phone'             => '01099998888',
            'name'              => 'محمود حسن',
            'password'          => $this->globalProfile->password,
            'global_profile_id' => $this->globalProfile->id,
        ]);

        $this->token = $this->patientRecordA->createToken('patient_token', [
            'guard:patient',
            "clinic:{$this->clinicA->id}",
            "clinic:{$this->clinicB->id}",
        ])->plainTextToken;
    }

    public function test_unauthenticated_user_cannot_access_my_clinics(): void
    {
        $response = $this->getJson('/api/v1/workspace/my-clinics');
        $response->assertStatus(401);
    }

    public function test_patient_can_list_their_joined_workspace_clinics(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/v1/workspace/my-clinics');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonCount(2, 'data');

        $data = $response->json('data');

        $clinicIds = collect($data)->pluck('clinic_id')->all();
        $this->assertContains($this->clinicA->id, $clinicIds);
        $this->assertContains($this->clinicB->id, $clinicIds);
        $this->assertNotContains($this->clinicC->id, $clinicIds);

        // Verify current clinic flag
        $clinicAData = collect($data)->firstWhere('clinic_id', $this->clinicA->id);
        $this->assertTrue($clinicAData['is_current']);

        $clinicBData = collect($data)->firstWhere('clinic_id', $this->clinicB->id);
        $this->assertFalse($clinicBData['is_current']);
    }

    public function test_patient_can_switch_to_another_joined_workspace_clinic(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/workspace/switch', [
                'clinic_id' => $this->clinicB->id,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'clinic' => [
                    'id'   => $this->clinicB->id,
                    'name' => 'عيادة النور',
                ],
                'patient' => [
                    'clinic_id' => $this->clinicB->id,
                    'name'      => 'محمود حسن',
                ],
            ]);
    }

    public function test_patient_cannot_switch_to_a_clinic_they_have_not_joined(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/workspace/switch', [
                'clinic_id' => $this->clinicC->id,
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_patient_cannot_switch_to_a_suspended_clinic(): void
    {
        // Join suspended clinic
        Patient::create([
            'clinic_id'         => $this->suspendedClinic->id,
            'phone'             => '01099998888',
            'name'              => 'محمود حسن',
            'password'          => $this->globalProfile->password,
            'global_profile_id' => $this->globalProfile->id,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/workspace/switch', [
                'clinic_id' => $this->suspendedClinic->id,
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_patient_can_get_current_active_workspace_clinic_and_doctor(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/v1/workspace/current');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'clinic' => [
                        'id'          => $this->clinicA->id,
                        'name'        => 'عيادة الأمل',
                        'doctor_name' => 'د. أحمد',
                    ],
                    'patient' => [
                        'id'          => $this->patientRecordA->id,
                        'name'        => 'محمود حسن',
                        'file_number' => (string) $this->patientRecordA->id,
                    ],
                    'upcoming_appointment' => null,
                ],
            ]);
    }

    public function test_patient_can_get_current_workspace_with_header_override(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->withHeader('X-Clinic-ID', (string) $this->clinicB->id)
            ->getJson('/api/v1/workspace/current');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'clinic' => [
                        'id'          => $this->clinicB->id,
                        'name'        => 'عيادة النور',
                        'doctor_name' => 'د. طارق',
                    ],
                    'patient' => [
                        'id'          => $this->patientRecordB->id,
                        'clinic_id'   => $this->clinicB->id,
                    ],
                ],
            ]);
    }

    public function test_patient_current_workspace_returns_upcoming_appointment(): void
    {
        $branch = \App\Models\Branch::create([
            'clinic_id' => $this->clinicA->id,
            'name'      => 'فرع المعادي',
            'address'   => 'شارع النصر، المعادي',
            'phone'     => '01000000001',
            'is_active' => true,
        ]);

        \App\Models\Appointment::create([
            'clinic_id'        => $this->clinicA->id,
            'branch_id'        => $branch->id,
            'patient_id'       => $this->patientRecordA->id,
            'appointment_date' => now()->addDays(2)->toDateString(),
            'start_time'       => '18:00',
            'end_time'         => '18:30',
            'status'           => 'confirmed',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/v1/workspace/current');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'upcoming_appointment' => [
                        'date'        => now()->addDays(2)->toDateString(),
                        'status'      => 'confirmed',
                        'branch_name' => 'فرع المعادي',
                    ],
                ],
            ]);
    }

    public function test_after_switching_current_clinic_returns_the_switched_clinic_without_header(): void
    {
        // 1. Initially current clinic is clinic A
        $res1 = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/v1/workspace/current');
        $res1->assertStatus(200);
        $this->assertEquals($this->clinicA->id, $res1->json('data.clinic.id'));
        $this->assertEquals($this->patientRecordA->id, $res1->json('data.patient.id'));

        // 2. Switch to clinic B
        $resSwitch = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/workspace/switch', [
                'clinic_id' => $this->clinicB->id,
            ]);
        $resSwitch->assertStatus(200);

        // 3. Call current clinic again WITHOUT sending X-Clinic-ID header -> MUST return clinic B!
        $res2 = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/v1/workspace/current');
        $res2->assertStatus(200);
        $this->assertEquals($this->clinicB->id, $res2->json('data.clinic.id'));
        $this->assertEquals($this->patientRecordB->id, $res2->json('data.patient.id'));

        // 4. Verify that my-clinics now marks clinic B as is_current: true!
        $resList = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/v1/workspace/my-clinics');
        $resList->assertStatus(200);

        $clinicAItem = collect($resList->json('data'))->firstWhere('clinic_id', $this->clinicA->id);
        $clinicBItem = collect($resList->json('data'))->firstWhere('clinic_id', $this->clinicB->id);
        $this->assertFalse($clinicAItem['is_current']);
        $this->assertTrue($clinicBItem['is_current']);
    }
}
