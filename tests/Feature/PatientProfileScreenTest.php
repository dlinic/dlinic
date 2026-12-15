<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientProfileScreenTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        $specialty = Specialty::create(['name' => 'طب الأطفال', 'is_active' => true]);
        $this->clinic = Clinic::create([
            'user_id' => $user->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. ياسين الشريف',
            'doctor_phone' => '01011112222',
            'name' => 'عيادة الأطفال',
            'primary_color' => '#0284c7',
            'status' => 'active',
            'app_type' => 'white_label',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 year')),
        ]);
        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض حقيقي للاختبار',
            'phone' => '01055556666',
            'age' => 12,
            'notes' => ['blood_type' => 'B+', 'height' => '145 سم', 'weight' => '39 كجم'],
            'password' => bcrypt('password'),
        ]);
    }

    /**
     * Test Patient Profile Screen Renders Successfully with complete data.
     */
    public function test_patient_profile_screen_renders_successfully(): void
    {
        $preview = $this->get('/mobile/profile?clinic_id='.$this->clinic->id);
        $preview->assertOk()
            ->assertSee('غير متاح')
            ->assertDontSee('محمد عبد الله')
            ->assertDontSee('#8472');

        $response = $this->actingAs($this->patient, 'patient')
            ->get('/mobile/profile?clinic_id='.$this->clinic->id);
        $fileNumber = '#'.str_pad((string) $this->patient->id, 4, '0', STR_PAD_LEFT);

        $response->assertOk()
            ->assertSee('حسابي والملف الطبي')
            ->assertSee('مريض حقيقي للاختبار')
            ->assertSee('01055556666')
            ->assertSee($fileNumber)
            ->assertSee('B+')
            ->assertSee('12 سنة')
            ->assertSee('39 كجم')
            ->assertSee('د. ياسين الشريف')
            ->assertSee('الكشوفات')
            ->assertSee('الروشتات')
            ->assertSee('التقارير')
            ->assertSee('إعدادات الحساب والتطبيق')
            ->assertDontSee('محمد عبد الله')
            ->assertDontSee('#8472');
    }

    /**
     * Test Sub-screen Routes Are Reachable.
     */
    public function test_profile_sub_screens_are_reachable(): void
    {
        // Section 3: Medical Records & Clinical Screens (All 8 Screens)
        $this->actingAs($this->patient, 'patient');
        $this->get('/mobile/profile?clinic_id='.$this->clinic->id)->assertOk();
        $this->get('/mobile/profile/prescriptions?clinic_id='.$this->clinic->id)->assertOk();
        $this->get('/mobile/profile/lab-reports?clinic_id='.$this->clinic->id)->assertOk();
        $this->get('/mobile/profile/diet-instructions?clinic_id='.$this->clinic->id)->assertOk();
        $this->get('/mobile/profile/medical-history?clinic_id='.$this->clinic->id)->assertOk();
        $this->get('/mobile/profile/family-members?clinic_id='.$this->clinic->id)->assertOk();
        // Refill requests and the referral programme were removed.
        $this->get('/mobile/profile/refill-request?clinic_id='.$this->clinic->id)->assertNotFound();
        $this->get('/mobile/profile/referral?clinic_id='.$this->clinic->id)->assertNotFound();

        // Additional profile sub-screens
        $this->get('/mobile/profile/payment-methods?clinic_id='.$this->clinic->id)->assertOk();
        $this->get('/mobile/profile/edit?clinic_id='.$this->clinic->id)->assertOk();
    }
}
