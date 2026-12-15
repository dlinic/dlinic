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
    public function signed_in_patient_opens_the_family_members_screen(): void
    {
        $clinic = Clinic::factory()->create(['status' => 'active']);
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);

        // Family members are a real feature again (guardian-managed profiles).
        $this->actingAs($patient, 'patient')->get('/mobile/profile/family-members')->assertOk();
    }

    #[Test]
    public function guest_cannot_open_family_members_screen(): void
    {
        // Local runs show a data-free preview patient; production sends a guest to login.
        $this->app['env'] = 'production';

        $response = $this->get('/mobile/profile/family-members');

        // Either refused outright (404, as dlinic.tech answers) or sent to login: never the screen.
        $this->assertContains($response->status(), [302, 404]);
        if ($response->status() === 302) {
            $this->assertStringContainsString('/mobile/login', (string) $response->headers->get('Location'));
        }
    }
}
