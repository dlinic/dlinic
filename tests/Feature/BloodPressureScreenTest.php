<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\Feature;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BloodPressureScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_blood_pressure_screen_renders_patient_readings_from_database(): void
    {
        [$clinic, $patient] = $this->patientWithTrackerFeature();
        $patient->forceFill(['notes' => [
            'blood_pressure_readings' => [[
                'systolic' => 124,
                'diastolic' => 78,
                'heart_rate' => 72,
                'context' => 'بعد الاستيقاظ',
                'created_at' => now()->subHour()->toIso8601String(),
            ], [
                'systolic' => 136,
                'diastolic' => 86,
                'heart_rate' => 81,
                'context' => 'بعد المشي',
                'created_at' => now()->toIso8601String(),
            ]],
        ]])->save();

        $response = $this->actingAs($patient, 'patient')
            ->withSession(['active_clinic_id' => $clinic->id])
            ->get('/mobile/profile/blood-pressure');

        $response->assertOk()
            ->assertSee('متابعة ضغط الدم')
            ->assertSee('سجل القياسات الحيوية والنبض')
            ->assertSee('136/86')
            ->assertSee('81')
            ->assertSee('124/78')
            ->assertSee('بعد المشي')
            ->assertSee('تسجيل قياس جديد')
            ->assertSee('سجل القياسات المسجلة')
            ->assertSee('معدل الضغط خلال الأسبوع')
            ->assertSee('bp-log-modal');
    }

    public function test_blood_pressure_empty_state_has_no_fabricated_readings_and_keeps_filters(): void
    {
        [$clinic, $patient] = $this->patientWithTrackerFeature();

        $response = $this->actingAs($patient, 'patient')
            ->withSession(['active_clinic_id' => $clinic->id])
            ->get('/mobile/profile/blood-pressure');

        $response->assertOk()
            ->assertSee('سيظهر الرسم بعد تسجيل قياسات فعلية.')
            ->assertSee('لا توجد قياسات سابقة مسجلة')
            ->assertSee('data-filter="all"', false)
            ->assertSee('data-filter="normal"', false)
            ->assertSee('data-filter="elevated"', false)
            ->assertSee('data-testid="heart-rate-value"', false);

        $this->assertDoesNotMatchRegularExpression('/data-testid="blood-pressure-value"[^>]*>120\/80</', $response->getContent());
        $this->assertDoesNotMatchRegularExpression('/data-testid="heart-rate-value"[^>]*>74</', $response->getContent());
    }

    /** @return array{0: Clinic, 1: Patient} */
    private function patientWithTrackerFeature(): array
    {
        $clinic = Clinic::factory()->create(['status' => 'active']);
        $feature = Feature::firstOrCreate(
            ['key' => 'health-tracker'],
            ['name' => 'متابعة المؤشرات الحيوية', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]
        );
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $clinic->id, 'feature_id' => $feature->id],
            ['is_enabled' => true, 'price' => 0]
        );
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id, 'notes' => []]);

        return [$clinic, $patient];
    }
}
