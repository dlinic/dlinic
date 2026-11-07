<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActiveDoctorServerRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_doctor_prerenders_content_and_hides_skeleton(): void
    {
        $clinic = Clinic::factory()->create([
            'name' => 'عيادة النور لطب الأطفال',
            'doctor_name' => 'د. سارة أحمد حسن',
            'status' => 'active',
        ]);

        $patient = Patient::factory()->create([
            'clinic_id' => $clinic->id,
            'name' => 'محمد صابر',
        ]);

        $response = $this->actingAs($patient, 'patient')
            ->get(route('mobile.active-doctor'));

        $response->assertStatus(200);

        // Prove skeleton is hidden and content is pre-rendered with true data
        $response->assertSee('data-server-rendered="true"', false);
        $response->assertSee('id="active-doctor-skeleton" class="hidden space-y-4"', false);
        $response->assertSee('د. سارة أحمد حسن');
        $response->assertSee('محمد');
        $response->assertSee('دخول للعيادة');
    }
}
