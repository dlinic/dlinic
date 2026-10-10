<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PatientMedicalHistoryApiTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name'      => 'طب عام',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'عيادة الأمل التخصصية',
            'doctor_name'   => 'د. أحمد',
            'doctor_phone'  => '01011112222',
            'primary_color' => '#10B981',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'أحمد محمد',
            'phone'     => '01223456789',
            'notes'     => [
                'blood_type'         => 'O+',
                'chronic_conditions' => ['السكري', 'ارتفاع ضغط الدم'],
                'allergies'          => 'حساسية من البنسلين',
                'emergency_contact'  => [
                    'relation' => 'الزوج / محمد',
                    'phone'    => '01223456789',
                ],
                'updated_at'         => '2026-09-21 18:11:40',
            ],
        ]);
    }

    /**
     * 1. فحص طلب بدون تسجيل دخول يعود بـ 401
     */
    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->withHeader('Accept', 'application/json')
            ->get('/api/v1/patient/medical-history');

        $response->assertStatus(401);
    }

    /**
     * 2. عرض السجل الطبي كاملاً (GET)
     */
    public function test_patient_can_get_complete_medical_history(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/medical-history');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'patient'            => [
                        'name'       => 'أحمد محمد',
                        'blood_type' => 'O+',
                    ],
                    'chronic_conditions' => ['السكري', 'ارتفاع ضغط الدم'],
                    'allergies'          => ['حساسية من البنسلين'],
                    'emergency_contact'  => [
                        'relation' => 'الزوج / محمد',
                        'phone'    => '01223456789',
                    ],
                    'counts'             => [
                        'all'                => 3,
                        'chronic_conditions' => 2,
                        'allergies'          => 1,
                    ],
                ],
            ]);
    }

    /**
     * 3. فحص الفلترة على الأمراض المزمنة فقط (?filter=chronic)
     */
    public function test_patient_can_filter_chronic_conditions_only(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/medical-history?filter=chronic');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'filter'  => 'chronic',
                'data'    => [
                    'chronic_conditions' => ['السكري', 'ارتفاع ضغط الدم'],
                ],
            ])
            ->assertJsonMissingPath('data.allergies');
    }

    /**
     * 4. فحص الفلترة على الحساسية فقط (?filter=allergies)
     */
    public function test_patient_can_filter_allergies_only(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/medical-history?filter=allergies');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'filter'  => 'allergies',
                'data'    => [
                    'allergies' => ['حساسية من البنسلين'],
                ],
            ])
            ->assertJsonMissingPath('data.chronic_conditions');
    }

    /**
     * 5. إضافة مرض مزمن جديد من الـ Popup (POST /records)
     */
    public function test_patient_can_add_chronic_condition_record(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/patient/medical-history/records', [
                'type' => 'chronic_conditions',
                'name' => 'الربو الشعبي',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'record'  => [
                    'type' => 'chronic_conditions',
                    'name' => 'الربو الشعبي',
                ],
            ]);

        $this->patient->refresh();
        $this->assertContains('الربو الشعبي', $this->patient->notes['chronic_conditions']);
    }

    /**
     * 6. إضافة حساسية جديدة من الـ Popup (POST /records)
     */
    public function test_patient_can_add_allergy_record(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/patient/medical-history/records', [
                'type' => 'allergies',
                'name' => 'حساسية من الأسبرين',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'record'  => [
                    'type' => 'allergies',
                    'name' => 'حساسية من الأسبرين',
                ],
            ]);

        $this->patient->refresh();
        $this->assertContains('حساسية من الأسبرين', $this->patient->notes['allergies']);
    }

    /**
     * 7. حذف سجل طبي (DELETE /records)
     */
    public function test_patient_can_delete_medical_record(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->deleteJson('/api/v1/patient/medical-history/records', [
                'type' => 'chronic_conditions',
                'name' => 'السكري',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->patient->refresh();
        $this->assertNotContains('السكري', $this->patient->notes['chronic_conditions']);
    }

    /**
     * 8. تحديث السجل الطبي بالكامل (PUT /)
     */
    public function test_patient_can_update_entire_medical_history(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->putJson('/api/v1/patient/medical-history', [
                'blood_type'         => 'A+',
                'chronic_conditions' => ['ضغط الدم'],
                'allergies'          => 'حساسية اللاكتوز',
                'emergency_contact'  => [
                    'relation' => 'الأخ / خالد',
                    'phone'    => '01012345678',
                ],
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'notes'   => [
                    'blood_type'         => 'A+',
                    'chronic_conditions' => ['ضغط الدم'],
                    'allergies'          => 'حساسية اللاكتوز',
                    'emergency_contact'  => [
                        'relation' => 'الأخ / خالد',
                        'phone'    => '01012345678',
                    ],
                ],
            ]);

        $this->patient->refresh();
        $this->assertEquals('A+', $this->patient->notes['blood_type']);
    }
}
