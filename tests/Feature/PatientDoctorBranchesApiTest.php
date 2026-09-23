<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Branch;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\ScheduleException;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PatientDoctorBranchesApiTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected Branch $branch1;
    protected Branch $branch2;
    protected ClinicStaff $doctor;
    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name'      => 'طب الأطفال',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'عيادة الأمل للأطفال',
            'doctor_name'   => 'د. سارة مصطفى',
            'doctor_phone'  => '01234567890',
            'primary_color' => '#D81B60',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        $this->branch1 = Branch::create([
            'clinic_id'       => $this->clinic->id,
            'name'            => 'فرع الدقي',
            'phone'           => '0237612345',
            'address'         => 'شارع مصدق، الدقي',
            'google_maps_url' => 'https://maps.google.com/?q=dokki',
            'latitude'        => 30.0444,
            'longitude'       => 31.2357,
            'status'          => 'active',
        ]);

        $this->branch2 = Branch::create([
            'clinic_id'       => $this->clinic->id,
            'name'            => 'فرع الشيخ زايد',
            'phone'           => '0238512345',
            'address'         => 'كابيتال بيزنس بارك، الشيخ زايد',
            'google_maps_url' => 'https://maps.google.com/?q=zayed',
            'latitude'        => 30.0131,
            'longitude'       => 30.9745,
            'status'          => 'active',
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'الطبيب المالك',
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id'            => $this->clinic->id,
            'role_id'              => $doctorRole->id,
            'staff_type'           => 'doctor',
            'name'                 => 'د. سارة مصطفى',
            'title'                => 'استشاري طب الأطفال',
            'specialty'            => 'حديثي الولادة والمبتسرين',
            'experience_years'     => 14,
            'featured_certificate' => 'الزمالة البريطانية لطب الأطفال (MRCPCH)',
            'bio'                  => 'استشاري أول طب الأطفال ورعاية حديثي الولادة.',
            'phone'                => '01234567890',
            'email'                => 'dr.sara@clinic.com',
            'password'             => bcrypt('secret123'),
            'is_active'            => true,
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'مريم أحمد',
            'phone'     => '01123456780',
            'password'  => bcrypt('secret123'),
        ]);

        // Schedules for Branch 1:
        // Sunday (0): 2 shifts (Morning 10:00 - 14:00, Evening 17:00 - 21:00)
        Schedule::create([
            'clinic_id'       => $this->clinic->id,
            'branch_id'       => $this->branch1->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week'     => '0',
            'start_time'      => '10:00:00',
            'end_time'        => '14:00:00',
            'slot_duration'   => 30,
            'is_active'       => true,
        ]);
        Schedule::create([
            'clinic_id'       => $this->clinic->id,
            'branch_id'       => $this->branch1->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week'     => '0',
            'start_time'      => '17:00:00',
            'end_time'        => '21:00:00',
            'slot_duration'   => 30,
            'is_active'       => true,
        ]);

        // Tuesday (2): 1 shift (16:00 - 22:00)
        Schedule::create([
            'clinic_id'       => $this->clinic->id,
            'branch_id'       => $this->branch1->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week'     => '2',
            'start_time'      => '16:00:00',
            'end_time'        => '22:00:00',
            'slot_duration'   => 30,
            'is_active'       => true,
        ]);

        // Schedules for Branch 2:
        // Wednesday (3): 1 shift (12:00 - 18:00)
        Schedule::create([
            'clinic_id'       => $this->clinic->id,
            'branch_id'       => $this->branch2->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week'     => '3',
            'start_time'      => '12:00:00',
            'end_time'        => '18:00:00',
            'slot_duration'   => 30,
            'is_active'       => true,
        ]);
    }

    /**
     * Test authenticated patient retrieves doctor branches with exact structure.
     */
    public function test_authenticated_patient_can_get_doctor_branches_with_required_structure(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/doctor/branches');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم استرجاع فروع ومواعيد الطبيب بنجاح.',
            ]);

        $data = $response->json('data');
        $this->assertArrayHasKey('doctor', $data);
        $this->assertArrayHasKey('branches_count', $data);
        $this->assertArrayHasKey('branches', $data);

        $this->assertEquals(2, $data['branches_count']);
        $this->assertCount(2, $data['branches']);

        // Check Doctor Details
        $this->assertEquals($this->doctor->id, $data['doctor']['id']);
        $this->assertEquals('د. سارة مصطفى', $data['doctor']['name']);

        // Check Branch 1 details
        $b1 = $data['branches'][0];
        $this->assertEquals('فرع الدقي', $b1['name']);
        $this->assertEquals('0237612345', $b1['phone']);
        $this->assertEquals('شارع مصدق، الدقي', $b1['address']);
        $this->assertEquals('https://maps.google.com/?q=dokki', $b1['google_maps_url']);
        $this->assertEquals(2, $b1['working_days_count']); // Sunday and Tuesday
        $this->assertArrayHasKey('is_available_today', $b1);
        $this->assertArrayHasKey('is_available_now', $b1);
        $this->assertArrayHasKey('today_schedule', $b1);
        $this->assertArrayHasKey('working_days', $b1);

        // Check Branch 2 details
        $b2 = $data['branches'][1];
        $this->assertEquals('فرع الشيخ زايد', $b2['name']);
        $this->assertEquals(1, $b2['working_days_count']); // Wednesday only
    }

    /**
     * Test single shift vs two shifts representation in a day.
     */
    public function test_single_shift_and_two_shifts_representation(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/doctor/branches');

        $response->assertStatus(200);

        $b1 = $response->json('data.branches.0');
        $workingDays = $b1['working_days'];

        // Sunday has 2 shifts
        $sunday = collect($workingDays)->firstWhere('day_of_week', '0');
        $this->assertNotNull($sunday);
        $this->assertEquals('الأحد', $sunday['day_name']);
        $this->assertEquals(2, $sunday['shifts_count']);
        $this->assertCount(2, $sunday['shifts']);
        $this->assertEquals('فترة صباحية', $sunday['shifts'][0]['shift_label']);
        $this->assertEquals('10:00', $sunday['shifts'][0]['start_time']);
        $this->assertEquals('14:00', $sunday['shifts'][0]['end_time']);
        $this->assertEquals('فترة مسائية', $sunday['shifts'][1]['shift_label']);
        $this->assertEquals('17:00', $sunday['shifts'][1]['start_time']);
        $this->assertEquals('21:00', $sunday['shifts'][1]['end_time']);

        // Tuesday has 1 shift
        $tuesday = collect($workingDays)->firstWhere('day_of_week', '2');
        $this->assertNotNull($tuesday);
        $this->assertEquals('الثلاثاء', $tuesday['day_name']);
        $this->assertEquals(1, $tuesday['shifts_count']);
        $this->assertCount(1, $tuesday['shifts']);
        $this->assertEquals('16:00', $tuesday['shifts'][0]['start_time']);
        $this->assertEquals('22:00', $tuesday['shifts'][0]['end_time']);
    }

    /**
     * Test availability flags: is_available_today and is_available_now during shift hours.
     */
    public function test_availability_flags_on_working_day_and_during_shift(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        // Simulate Sunday at 11:30 AM (during Morning shift 10:00 - 14:00)
        // 2026-09-20 was a Sunday
        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/doctor/branches?simulated_time=2026-09-20+11:30:00');

        $response->assertStatus(200);

        $b1 = $response->json('data.branches.0');
        $this->assertTrue($b1['is_available_today']);
        $this->assertTrue($b1['is_available_now']);
        $this->assertEquals('متاح الآن', $b1['status_label']);
        $this->assertTrue($b1['today_schedule']['is_working_today']);
        $this->assertTrue($b1['today_schedule']['is_available_now']);
        $this->assertCount(2, $b1['today_schedule']['shifts']);

        // Branch 2 is NOT working on Sunday
        $b2 = $response->json('data.branches.1');
        $this->assertFalse($b2['is_available_today']);
        $this->assertFalse($b2['is_available_now']);
        $this->assertEquals('غير متاح اليوم (عطلة)', $b2['status_label']);
    }

    /**
     * Test availability flags outside shift hours on a working day.
     */
    public function test_availability_flags_outside_shift_hours(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        // Simulate Sunday at 15:30 (between 14:00 and 17:00 shifts)
        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/doctor/branches?simulated_time=2026-09-20+15:30:00');

        $response->assertStatus(200);

        $b1 = $response->json('data.branches.0');
        $this->assertTrue($b1['is_available_today']);
        $this->assertFalse($b1['is_available_now']);
        $this->assertEquals('متاح اليوم', $b1['status_label']);
    }

    /**
     * Test schedule exception closing a branch for today.
     */
    public function test_schedule_exception_closed_marks_branch_unavailable_today(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        ScheduleException::create([
            'clinic_id'       => $this->clinic->id,
            'branch_id'       => $this->branch1->id,
            'clinic_staff_id' => $this->doctor->id,
            'date'            => '2026-09-20',
            'is_closed'       => true,
            'reason'          => 'صيانة بالفرع',
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/doctor/branches?simulated_time=2026-09-20+11:30:00');

        $response->assertStatus(200);

        $b1 = $response->json('data.branches.0');
        $this->assertFalse($b1['is_available_today']);
        $this->assertFalse($b1['is_available_now']);
        $this->assertEquals('مغلق اليوم (عطلة استثنائية)', $b1['status_label']);
        $this->assertEquals('صيانة بالفرع', $b1['today_schedule']['reason']);
    }

    /**
     * Test unauthenticated request is rejected with 401 Unauthorized.
     */
    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/doctor/branches');

        $response->assertStatus(401);
    }
}

