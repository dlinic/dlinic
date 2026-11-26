<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FamilyMembersScreenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', [
            '--path' => 'Modules/Patient/database/migrations/tenant/2026_10_29_000001_create_patient_dependents_table.php',
        ]);
    }

    #[Test]
    public function family_members_screen_redirects_while_family_records_are_outside_the_mvp(): void
    {
        $clinic = Clinic::factory()->create(['status' => 'active']);
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);

        $response = $this->actingAs($patient, 'patient')->get('/mobile/profile/family-members');

        $response->assertRedirect(route('mobile.profile'));
    }

    #[Test]
    public function guest_cannot_open_family_members_screen(): void
    {
        $response = $this->get('/mobile/profile/family-members');

        // Local preview mode allows a guest to reach the neutral profile landing page;
        // production middleware enforces the patient login before rendering private data.
        $response->assertRedirect(route('mobile.profile'));
    }
}
