<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActiveDoctorGuestSecurityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Asserts that an unauthenticated guest accessing /mobile/active-doctor receives null clinic
     * and that no real or hardcoded doctor data is leaked in the HTML response.
     */
    public function test_guest_accessing_active_doctor_receives_null_clinic_and_zero_doctor_leakage(): void
    {
        $user = User::factory()->create();

        $specialty = Specialty::create([
            'name' => 'أمراض القلب',
            'code' => 'CARDIO',
            'is_active' => true,
        ]);

        $clinic = Clinic::create([
            'user_id' => $user->id,
            'name' => 'عيادة النخبة للقلب',
            'doctor_name' => 'د. حسام السعيد',
            'doctor_phone' => '01012345678',
            'primary_color' => '#123456',
            'specialty_id' => $specialty->id,
            'app_type' => 'workspace',
            'status' => 'active',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 year')),
            'workspace_qr_token' => \Illuminate\Support\Str::random(48),
        ]);

        $response = $this->get('/mobile/active-doctor');

        $response->assertStatus(200);

        // 1. Assert clinic view variable is strictly null (No fallback to first clinic in DB)
        $response->assertViewHas('clinic', null);

        $content = $response->getContent();

        // 2. Assert no DB clinic data leaked to guest
        $this->assertStringNotContainsString('د. حسام السعيد', $content);
        $this->assertStringNotContainsString('عيادة النخبة للقلب', $content);

        // 3. Assert no historical hardcoded doctor data leaked in HTML
        $this->assertStringNotContainsString('د. أحمد خليل', $content);
        $this->assertStringNotContainsString('8472', $content);
        $this->assertStringNotContainsString('فرع المعادي والتجمع', $content);
        $this->assertStringNotContainsString('images.unsplash.com', $content);

        // 4. Assert placeholder and security containers exist
        $this->assertStringContainsString('id="active-doctor-skeleton"', $content);
        $this->assertStringContainsString('id="active-doctor-unauth"', $content);
        $this->assertStringContainsString('stethoscope', $content);
    }
}
