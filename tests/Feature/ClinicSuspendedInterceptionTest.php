<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicSuspendedInterceptionTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $activeClinic;
    protected Clinic $suspendedClinic;
    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();

        $this->activeClinic = Clinic::create([
            'user_id' => $user->id,
            'name' => 'عيادة النور النشطة',
            'doctor_name' => 'د. محمد كامل',
            'doctor_phone' => '01011113333',
            'primary_color' => '#0ea5e9',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);

        $this->suspendedClinic = Clinic::create([
            'user_id' => $user->id,
            'name' => 'عيادة الأمل المعلقة',
            'doctor_name' => 'د. سامي يوسف',
            'doctor_phone' => '01022224444',
            'primary_color' => '#f59e0b',
            'status' => 'suspended',
            'app_type' => 'workspace',
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->suspendedClinic->id,
            'name' => 'كريم حمدي',
            'phone' => '01055556666',
            'status' => 'active',
        ]);
    }

    /**
     * @test
     */
    public function patient_accessing_suspended_clinic_home_is_intercepted_with_clear_message(): void
    {
        $response = $this->withSession(['active_clinic_id' => $this->suspendedClinic->id])
            ->get("/mobile/home?clinic_id={$this->suspendedClinic->id}");

        $response->assertStatus(403);
        $response->assertSee('العيادة متوقفة مؤقتاً لمراجعة الحساب');
        $response->assertSee($this->suspendedClinic->name);
    }

    /**
     * @test
     */
    public function json_request_to_suspended_clinic_returns_403_with_clean_code(): void
    {
        $response = $this->withHeaders(['Accept' => 'application/json'])
            ->withSession(['active_clinic_id' => $this->suspendedClinic->id])
            ->getJson("/mobile/home?clinic_id={$this->suspendedClinic->id}");

        $response->assertStatus(403);
        $response->assertJson([
            'success' => false,
            'message' => 'العيادة متوقفة مؤقتاً لمراجعة الحساب.',
            'code' => 'CLINIC_SUSPENDED',
        ]);
    }

    /**
     * @test
     */
    public function patient_accessing_appointments_on_suspended_clinic_receives_interception_not_404(): void
    {
        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->suspendedClinic->id])
            ->get('/mobile/appointments');

        $response->assertStatus(403);
        $response->assertSee('العيادة متوقفة مؤقتاً لمراجعة الحساب');
        $response->assertDontSee('404');
    }

    /**
     * @test
     */
    public function patient_accessing_active_clinic_is_not_intercepted(): void
    {
        $activePatient = Patient::create([
            'clinic_id' => $this->activeClinic->id,
            'name' => 'ياسر محمود',
            'phone' => '01077778888',
            'status' => 'active',
        ]);

        $response = $this->actingAs($activePatient, 'patient')
            ->withSession(['active_clinic_id' => $this->activeClinic->id])
            ->get('/mobile/appointments');

        $response->assertStatus(200);
    }
}
