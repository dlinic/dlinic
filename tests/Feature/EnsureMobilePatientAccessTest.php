<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnsureMobilePatientAccessTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic1;

    protected Clinic $clinic2;

    protected Patient $patient1;

    protected Patient $patient2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\FullDemoSystemSeeder::class);

        $this->clinic1 = Clinic::where('slug', 'dr-yassin-pediatrics')->firstOrFail();
        $this->clinic2 = Clinic::where('slug', 'dr-farida-internal')->firstOrFail();

        $this->patient1 = Patient::where('clinic_id', $this->clinic1->id)->firstOrFail();
        $this->patient2 = Patient::where('clinic_id', $this->clinic2->id)->firstOrFail();
    }

    /**
     * Requirement 2: In production environment, unauthenticated request to /mobile/home MUST redirect to login.
     */
    public function test_unauthenticated_request_to_home_in_production_redirects_to_login(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $response = $this->withHeader('X-Native-App', '1')->get('/mobile/home?clinic_id='.$this->clinic1->id);

        $response->assertRedirect(route('mobile.login', ['return_to' => '/mobile/home?clinic_id='.$this->clinic1->id]));
    }

    /**
     * Requirement 2: In non-production preview, unauthenticated /mobile/home must NEVER leak real database patient records.
     */
    public function test_unauthenticated_request_to_home_in_non_production_renders_guest_without_patient_leak(): void
    {
        $response = $this->get('/mobile/home?clinic_id='.$this->clinic1->id);

        $response->assertOk();
        // Zero Leakage: Must not see real patient name or ID
        $response->assertDontSee($this->patient1->name);
        $response->assertDontSee('#'.$this->patient1->id);
        $response->assertDontSee($this->patient2->name);
        $response->assertDontSee('#'.$this->patient2->id);

        // Friendly guest placeholder
        $response->assertSee('مريضنا العزيز');
        $response->assertSee('#—');
    }

    /**
     * Requirement 2: Unauthenticated requests to private EMR routes must explicitly return 403 Forbidden.
     */
    public function test_unauthenticated_request_to_emr_routes_strictly_returns_403(): void
    {
        $response = $this->get('/mobile/profile/prescriptions?clinic_id='.$this->clinic1->id);
        $response->assertStatus(403);

        $responseLab = $this->get('/mobile/profile/lab-reports?clinic_id='.$this->clinic1->id);
        $responseLab->assertStatus(403);
    }

    /**
     * Requirement 3: Cross-clinic patient IDOR must strictly return 403 Forbidden.
     */
    public function test_patient_cross_clinic_idor_strictly_returns_403(): void
    {
        $this->actingAs($this->patient1, 'patient');

        $response = $this->get('/mobile/profile/prescriptions?clinic_id='.$this->clinic2->id);
        $response->assertStatus(403);
    }
}
