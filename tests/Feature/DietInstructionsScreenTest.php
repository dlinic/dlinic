<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\Feature;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DietInstructionsScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_diet_instructions_screen_renders_only_patient_database_instructions(): void
    {
        [$clinic, $patient] = $this->patientWithInstructionsFeature();
        $patient->forceFill(['notes' => [
            'care_instructions' => [[
                'id' => 'care-101',
                'category' => 'التغذية العلاجية',
                'title' => 'خطة غذائية خاصة بالمريض',
                'summary' => 'اتبع الخطة التي سجلها طبيبك.',
                'tips' => ['قلل الملح وفق تعليمات الطبيب.'],
                'created_date' => '2026-11-21',
            ]],
        ]])->save();

        $response = $this->actingAs($patient, 'patient')
            ->withSession(['active_clinic_id' => $clinic->id])
            ->get('/mobile/profile/diet-instructions');

        $response->assertOk()
            ->assertSee('التعليمات والإرشادات الطبية')
            ->assertSee('خطة الرعاية والتوصيات الغذائية المخصصة')
            ->assertSee('د. سارة نبيل')
            ->assertSee('خطة رعاية معتمدة')
            ->assertSee('استشارة')
            ->assertSee('الكل (1)')
            ->assertSee('data-filter="التغذية العلاجية"', false)
            ->assertSee('خطة غذائية خاصة بالمريض')
            ->assertSee('قلل الملح وفق تعليمات الطبيب.')
            ->assertSee('ask-doctor-modal')
            ->assertDontSee('نظام DASH الغذائي لصحة القلب والشرايين')
            ->assertDontSee('د. أحمد خليل');
    }

    public function test_diet_instructions_empty_state_does_not_render_sample_categories_or_plans(): void
    {
        [$clinic, $patient] = $this->patientWithInstructionsFeature();

        $response = $this->actingAs($patient, 'patient')
            ->withSession(['active_clinic_id' => $clinic->id])
            ->get('/mobile/profile/diet-instructions');

        $response->assertOk()
            ->assertSee('لا توجد تعليمات رعاية مسجلة من العيادة لهذا الحساب.')
            ->assertSee('data-filter="all"', false)
            ->assertDontSee('data-filter="التغذية العلاجية"', false)
            ->assertDontSee('data-filter="النشاط البدني"', false)
            ->assertDontSee('data-filter="الأدوية"', false)
            ->assertDontSee('نظام DASH الغذائي لصحة القلب والشرايين')
            ->assertDontSee('د. أحمد خليل')
            ->assertDontSee('سبتمبر 2026');
    }

    /** @return array{0: Clinic, 1: Patient} */
    private function patientWithInstructionsFeature(): array
    {
        $clinic = Clinic::factory()->create([
            'status' => 'active',
            'doctor_name' => 'د. سارة نبيل',
        ]);
        $feature = Feature::firstOrCreate(
            ['key' => 'medical-care-instructions'],
            ['name' => 'تعليمات الرعاية', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]
        );
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $clinic->id, 'feature_id' => $feature->id],
            ['is_enabled' => true, 'price' => 0]
        );
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id, 'notes' => []]);

        return [$clinic, $patient];
    }
}
