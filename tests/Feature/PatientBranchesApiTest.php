<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PatientBranchesApiTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected Clinic $otherClinic;
    protected Branch $branchWithDifferentShifts;
    protected Branch $branchWithUniformShifts;
    protected ClinicStaff $doctor;
    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name'      => 'طب وجراحة العيون',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'عيادة النور التخصصية',
            'doctor_name'   => 'د. أحمد خليل',
            'doctor_phone'  => '01011112222',
            'primary_color' => '#1E6BFF',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        $this->otherClinic = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'عيادة أخرى',
            'doctor_name'   => 'د. سامي',
            'doctor_phone'  => '01099998888',
            'primary_color' => '#059669',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        // Branch 1: Days have different shifts/times
        $this->branchWithDifferentShifts = Branch::create([
            'clinic_id'       => $this->clinic->id,
            'name'            => 'فرع المعادي',
            'phone'           => '01011113333',
            'address'         => 'شارع النصر، المعادي، القاهرة',
            'google_maps_url' => 'https://maps.google.com/?q=29.96,31.25',
            'latitude'        => 29.9600000,
            'longitude'       => 31.2500000,
            'status'          => 'active',
        ]);

        // Branch 2: Days have identical shift times
        $this->branchWithUniformShifts = Branch::create([
            'clinic_id'       => $this->clinic->id,
            'name'            => 'فرع المهندسين',
            'phone'           => '01011114444',
            'address'         => 'شارع البطل أحمد عبد العزيز، المهندسين',
            'google_maps_url' => 'https://maps.google.com/?q=30.05,31.20',
            'latitude'        => 30.0500000,
            'longitude'       => 31.2000000,
            'status'          => 'active',
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'طبيب معالج',
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id'  => $this->clinic->id,
            'role_id'    => $doctorRole->id,
            'staff_type' => 'doctor',
            'name'       => 'د. أحمد خليل',
            'phone'      => '01011112222',
            'password'   => bcrypt('secret123'),
            'is_active'  => true,
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'محمود عبد الله',
            'phone'     => '01000000001',
            'password'  => bcrypt('secret123'),
        ]);

        // Schedules for Branch 1 (Different shifts & hours):
        // Saturday (saturday): 2 shifts
        Schedule::create([
            'clinic_id'       => $this->clinic->id,
            'branch_id'       => $this->branchWithDifferentShifts->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week'     => 'saturday',
            'start_time'      => '10:00:00',
            'end_time'        => '14:00:00',
            'slot_duration'   => 30,
            'is_active'       => true,
        ]);
        Schedule::create([
            'clinic_id'       => $this->clinic->id,
            'branch_id'       => $this->branchWithDifferentShifts->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week'     => 'saturday',
            'start_time'      => '18:00:00',
            'end_time'        => '22:00:00',
            'slot_duration'   => 30,
            'is_active'       => true,
        ]);
        // Sunday (sunday): 1 shift
        Schedule::create([
            'clinic_id'       => $this->clinic->id,
            'branch_id'       => $this->branchWithDifferentShifts->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week'     => 'sunday',
            'start_time'      => '16:00:00',
            'end_time'        => '22:00:00',
            'slot_duration'   => 30,
            'is_active'       => true,
        ]);

        // Schedules for Branch 2 (Uniform shift across all active days):
        // Sunday & Monday with the EXACT same hours: 16:00 to 21:00
        Schedule::create([
            'clinic_id'       => $this->clinic->id,
            'branch_id'       => $this->branchWithUniformShifts->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week'     => 'sunday',
            'start_time'      => '16:00:00',
            'end_time'        => '21:00:00',
            'slot_duration'   => 30,
            'is_active'       => true,
        ]);
        Schedule::create([
            'clinic_id'       => $this->clinic->id,
            'branch_id'       => $this->branchWithUniformShifts->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week'     => 'monday',
            'start_time'      => '16:00:00',
            'end_time'        => '21:00:00',
            'slot_duration'   => 30,
            'is_active'       => true,
        ]);
    }

    /**
     * Test GET /api/v1/patient/branches returns accurate structure without excluded fields.
     */
    public function test_patient_can_get_branches_with_required_structure(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/branches');

        $response->assertStatus(200)
            ->assertJson([
                'success'   => true,
                'clinic_id' => $this->clinic->id,
                'count'     => 2,
            ]);

        $branches = $response->json('data');
        $this->assertCount(2, $branches);

        foreach ($branches as $branch) {
            // Must have required fields
            $this->assertArrayHasKey('id', $branch);
            $this->assertArrayHasKey('name', $branch);
            $this->assertArrayHasKey('address', $branch);
            $this->assertArrayHasKey('phone', $branch);
            $this->assertArrayHasKey('google_maps_url', $branch);
            $this->assertArrayHasKey('latitude', $branch);
            $this->assertArrayHasKey('longitude', $branch);
            $this->assertArrayHasKey('working_days', $branch);
            $this->assertArrayHasKey('working_hours', $branch);
            $this->assertArrayHasKey('working_hours_details', $branch);

            // Must NOT have excluded fields
            $this->assertArrayNotHasKey('city', $branch, 'Field "city" should be excluded.');
            $this->assertArrayNotHasKey('is_available_today', $branch, 'Field "is_available_today" should be excluded.');
            $this->assertArrayNotHasKey('today_status', $branch, 'Field "today_status" should be excluded.');
        }
    }

    /**
     * Test working_hours returns detailed day list when days have different shifts.
     */
    public function test_working_hours_returns_array_when_shifts_and_hours_differ(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/branches');

        $response->assertStatus(200);

        $branch1 = collect($response->json('data'))->firstWhere('id', $this->branchWithDifferentShifts->id);
        $this->assertNotNull($branch1);

        $this->assertSame('السبت، الأحد', $branch1['working_days']);
        $this->assertIsArray($branch1['working_hours']);
        $this->assertCount(2, $branch1['working_hours']);

        // Check Saturday shifts
        $saturday = collect($branch1['working_hours'])->firstWhere('day', 'السبت');
        $this->assertNotNull($saturday);
        $this->assertCount(2, $saturday['shifts']);

        // Check Sunday shifts
        $sunday = collect($branch1['working_hours'])->firstWhere('day', 'الأحد');
        $this->assertNotNull($sunday);
        $this->assertCount(1, $sunday['shifts']);
    }

    /**
     * Test working_hours returns single formatted string when all active days have uniform schedule.
     */
    public function test_working_hours_returns_string_when_all_days_have_identical_schedule(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/branches');

        $response->assertStatus(200);

        $branch2 = collect($response->json('data'))->firstWhere('id', $this->branchWithUniformShifts->id);
        $this->assertNotNull($branch2);

        $this->assertSame('الأحد، الإثنين', $branch2['working_days']);
        $this->assertIsString($branch2['working_hours']);
        $this->assertSame('04:00 م - 09:00 م', $branch2['working_hours']);
    }

    /**
     * Test unauthenticated request is rejected with 401.
     */
    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/branches');

        $response->assertStatus(401);
    }

    /**
     * Test patient cannot access branches with mismatched clinic token.
     */
    public function test_patient_cannot_access_branches_of_different_clinic(): void
    {
        $token = $this->patient->createToken('auth-token', ['clinic:' . $this->otherClinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/branches');

        $response->assertStatus(403);
    }
}

