<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Patient\Database\Seeders\QaCategoriesSeeder;
use Tests\TestCase;

class DoctorQAScreenTest extends TestCase
{
    use RefreshDatabase;

    protected \App\Models\Clinic $clinic;
    protected \App\Models\Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinic = \App\Models\Clinic::factory()->create([
            'doctor_name' => 'د. سارة أحمد حسن',
        ]);

        $feature = \App\Models\Feature::firstOrCreate(['key' => 'video-consultations'], [
            'name' => 'مكالمات الفيديو والاستشارات الطبية',
            'is_active' => true,
        ]);
        \App\Models\ClinicFeature::firstOrCreate([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $feature->id,
        ], [
            'price' => 500.00,
            'is_enabled' => true,
            'is_active' => true,
        ]);

        $this->patient = \App\Models\Patient::factory()->create([
            'clinic_id' => $this->clinic->id,
        ]);

        $this->seed(QaCategoriesSeeder::class);
    }

    public function test_qa_screen_loads_successfully_with_data(): void
    {
        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/telehealth/qa');

        $response->assertStatus(200);
        $response->assertSee('بنك الأسئلة');
        $response->assertSee('اطرح سؤالك على الطبيب');
        $response->assertSee('ضغط الدم');
        $response->assertSee('أدوية القلب');
        $response->assertSee('القسطرة والشرايين');
    }

    public function test_qa_screen_contains_modular_elements(): void
    {
        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/telehealth/qa');

        $response->assertStatus(200);
        $response->assertSee('qa-search-input');
        $response->assertSee('qa-category-pill');
        $response->assertSee('qa-faq-card');
        $response->assertSee('ask-doctor-modal-wrapper');
        $response->assertSee('btn-open-ask-modal-cta');
    }

    public function test_patient_submits_question_and_persists_to_database(): void
    {
        $clinic = \App\Models\Clinic::first() ?? \App\Models\Clinic::factory()->create();
        $patient = \App\Models\Patient::first() ?? \App\Models\Patient::factory()->create(['clinic_id' => $clinic->id]);

        $response = $this->actingAs($patient, 'patient')
            ->postJson('/mobile/telehealth/qa', [
                'question' => 'هل الصيام يؤثر على فاعلية أدوية الضغط؟',
                'details' => 'أتناول الدواء عند الإفطار وأشعر بدوار خفيف.',
            ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('qa_questions', [
            'question' => 'هل الصيام يؤثر على فاعلية أدوية الضغط؟',
            'status' => 'pending',
        ]);
    }
}
