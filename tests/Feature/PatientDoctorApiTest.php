<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Branch;
use App\Models\ClinicStaff;
use App\Models\DoctorAward;
use App\Models\DoctorCertificate;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\ScheduleException;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PatientDoctorApiTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected Branch $branch;
    protected ClinicStaff $doctor;
    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name'      => 'أمراض القلب والأوعية الدموية',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'مركز نبض الحياة للقلب',
            'doctor_name'   => 'أ.د. حازم السعدني',
            'doctor_phone'  => '01012349999',
            'primary_color' => '#0875D1',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'الفرع الرئيسي',
            'phone'     => '01012349999',
            'address'   => 'شارع التحرير، الدقي',
            'status'    => 'active',
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'الطبيب المالك',
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id'            => $this->clinic->id,
            'role_id'              => $doctorRole->id,
            'staff_type'           => 'doctor',
            'name'                 => 'أ.د. حازم السعدني',
            'title'                => 'استشاري أول قسطرة وجراحة القلب',
            'specialty'            => 'أمراض وقسطرة القلب والأوعية الدموية',
            'experience_years'     => 20,
            'featured_certificate' => 'الزمالة البريطانية لأمراض القلب (FRCP)',
            'bio'                  => 'استشاري أول قسطرة الشرايين التاجية وعلاج قصور عضلة القلب مع خبرة واسعة في كبرى المراكز الطبية.',
            'avatar'               => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=400',
            'phone'                => '01012349999',
            'email'                => 'dr.hazem@clinic.com',
            'password'             => bcrypt('secret123'),
            'is_active'            => true,
        ]);

        // Add 4 certificates (to verify only 2 are returned)
        $this->doctor->certificates()->createMany([
            [
                'clinic_id'   => $this->clinic->id,
                'name'        => 'بكالوريوس الطب والجراحة العامة',
                'institution' => 'جامعة القاهرة',
                'year'        => 2004,
            ],
            [
                'clinic_id'   => $this->clinic->id,
                'name'        => 'ماجستير أمراض القلب والأوعية الدموية',
                'institution' => 'جامعة عين شمس',
                'year'        => 2009,
            ],
            [
                'clinic_id'   => $this->clinic->id,
                'name'        => 'دكتوراه أمراض القلب والقسطرة',
                'institution' => 'جامعة القاهرة',
                'year'        => 2015,
            ],
            [
                'clinic_id'   => $this->clinic->id,
                'name'        => 'الزمالة الملكية البريطانية لأطباء القلب (FRCP)',
                'institution' => 'الكلية الملكية بلندن',
                'year'        => 2019,
            ],
        ]);

        // Add regular schedule for Wednesday (day 3 / wednesday) from 16:00 to 22:00
        Schedule::create([
            'clinic_id'       => $this->clinic->id,
            'branch_id'       => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week'     => 'wednesday',
            'start_time'      => '16:00:00',
            'end_time'        => '22:00:00',
            'slot_duration'   => 30,
            'is_active'       => true,
        ]);

        // Patient belonging to this clinic
        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'أحمد محمود',
            'phone'     => '01123456780',
            'password'  => bcrypt('secret123'),
        ]);
    }

    /**
     * Test authenticated patient retrieves their clinic doctor profile with required fields.
     */
    public function test_authenticated_patient_can_get_doctor_profile_with_required_structure(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/doctor');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'id'                   => $this->doctor->id,
                    'name'                 => 'أ.د. حازم السعدني',
                    'title'                => 'استشاري أول قسطرة وجراحة القلب',
                    'specialty'            => 'أمراض وقسطرة القلب والأوعية الدموية',
                    'experience_years'     => 20,
                    'featured_certificate' => 'الزمالة البريطانية لأمراض القلب (FRCP)',
                    'bio'                  => $this->doctor->bio,
                    'avatar'               => $this->doctor->avatar,
                ],
            ]);

        $this->assertArrayHasKey('is_available_now', $response->json('data'));
        $this->assertArrayHasKey('today_schedule', $response->json('data'));
        $this->assertArrayHasKey('certificates', $response->json('data'));
    }

    /**
     * Test exactly 2 certificates are returned in the response (the latest two).
     */
    public function test_patient_receives_only_two_certificates(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/doctor');

        $response->assertStatus(200);

        $certs = $response->json('data.certificates');
        $this->assertCount(2, $certs);

        // Highest years first (2019, 2015)
        $this->assertEquals(2019, $certs[0]['year']);
        $this->assertEquals('الزمالة الملكية البريطانية لأطباء القلب (FRCP)', $certs[0]['name']);
        $this->assertEquals(2015, $certs[1]['year']);
        $this->assertEquals('دكتوراه أمراض القلب والقسطرة', $certs[1]['name']);
    }

    /**
     * Test doctor availability is true during scheduled hours.
     */
    public function test_doctor_availability_is_true_during_working_hours(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        // Wednesday at 18:00 (within 16:00 - 22:00)
        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/doctor?simulated_time=2026-09-23+18:00:00');

        $response->assertStatus(200);
        $this->assertTrue($response->json('data.is_available_now'));
        $this->assertSame('available', $response->json('data.availability_status'));
    }

    /**
     * Test doctor availability is false outside working hours.
     */
    public function test_doctor_availability_is_false_outside_working_hours(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        // Wednesday at 03:00 AM (outside 16:00 - 22:00)
        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/doctor?simulated_time=2026-09-23+03:00:00');

        $response->assertStatus(200);
        $this->assertFalse($response->json('data.is_available_now'));
        $this->assertSame('off_duty', $response->json('data.availability_status'));
    }

    /**
     * Test doctor availability is false when closed by schedule exception.
     */
    public function test_doctor_availability_is_false_on_closed_exception(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        ScheduleException::create([
            'clinic_id'       => $this->clinic->id,
            'branch_id'       => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'date'            => '2026-09-23',
            'is_closed'       => true,
            'reason'          => 'مؤتمر طبي دولي',
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/doctor?simulated_time=2026-09-23+18:00:00');

        $response->assertStatus(200);
        $this->assertFalse($response->json('data.is_available_now'));
        $this->assertSame('closed', $response->json('data.availability_status'));
        $this->assertSame('مؤتمر طبي دولي', $response->json('data.today_schedule.reason'));
    }

    /**
     * Test authenticated patient retrieves all doctor certificates scoped by X-Clinic-ID.
     */
    public function test_authenticated_patient_can_get_doctor_certificates_scoped_to_clinic(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/doctor/certificates');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('clinic.id', $this->clinic->id)
            ->assertJsonPath('doctor.id', $this->doctor->id)
            ->assertJsonPath('count', 4)
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('data.0.year', 2019)
            ->assertJsonPath('data.0.name', 'الزمالة الملكية البريطانية لأطباء القلب (FRCP)')
            ->assertJsonPath('data.1.year', 2015)
            ->assertJsonPath('data.2.year', 2009)
            ->assertJsonPath('data.3.year', 2004);

        // Also test the alias route
        $aliasResponse = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/doctor-certificates');

        $aliasResponse->assertOk()
            ->assertJsonPath('count', 4);
    }

    /**
     * Test authenticated patient retrieves all doctor awards scoped by X-Clinic-ID.
     */
    public function test_authenticated_patient_can_get_doctor_awards_scoped_to_clinic(): void
    {
        $this->doctor->awards()->createMany([
            [
                'clinic_id'    => $this->clinic->id,
                'title'        => 'جائزة التميز الطبي العربي في قسطرة الشرايين',
                'organization' => 'اتحاد الأطباء العرب',
                'year'         => 2023,
            ],
            [
                'clinic_id'    => $this->clinic->id,
                'title'        => 'وسام الاستحقاق في الأبحاث الإكلينيكية للقلب',
                'organization' => 'الجمعية المصرية لأمراض القلب',
                'year'         => 2021,
            ],
        ]);

        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/doctor/awards');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('clinic.id', $this->clinic->id)
            ->assertJsonPath('doctor.id', $this->doctor->id)
            ->assertJsonPath('count', 2)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.year', 2023)
            ->assertJsonPath('data.0.title', 'جائزة التميز الطبي العربي في قسطرة الشرايين')
            ->assertJsonPath('data.1.year', 2021);

        // Also test the alias route
        $aliasResponse = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/doctor-awards');

        $aliasResponse->assertOk()
            ->assertJsonPath('count', 2);
    }

    /**
     * Test unauthenticated request is rejected with 401.
     */
    public function test_unauthenticated_request_to_certificates_is_rejected(): void
    {
        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/doctor/certificates');

        $response->assertStatus(401);
    }
}
