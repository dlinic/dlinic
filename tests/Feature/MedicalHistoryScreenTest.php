<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicalHistoryScreenTest extends TestCase
{
    use RefreshDatabase;

    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        $specialty = Specialty::create(['name' => 'طب الأسرة', 'is_active' => true]);
        $clinic = Clinic::create([
            'user_id' => $user->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. مريم علي',
            'doctor_phone' => '01011223344',
            'name' => 'عيادة طب الأسرة',
            'primary_color' => '#0284c7',
            'status' => 'active',
            'app_type' => 'white_label',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 year')),
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $clinic->id,
            'name' => 'محمد عبد الله',
            'phone' => '01012345678',
            'age' => 42,
            'notes' => [
                'blood_type' => 'A+',
                'allergies' => [[
                    'name' => 'حساسية البنسلين',
                    'severity' => 'شديدة الخطورة (حرجة)',
                    'severity_level' => 'critical',
                    'notes' => 'تجنب أدوية البنسلين.',
                ]],
                'chronic_diseases' => [['name' => 'ارتفاع ضغط الدم المزمن']],
                'surgeries' => [['name' => 'استئصال الزائدة الدودية بالمنظار']],
                'family_history' => [['name' => 'تاريخ عائلي للسكري', 'relation' => 'الأب']],
            ],
            'password' => bcrypt('password'),
        ]);
    }

    /**
     * Test medical history & allergies screen renders successfully with all components.
     */
    public function test_medical_history_screen_renders_successfully(): void
    {
        $response = $this->actingAs($this->patient, 'patient')
            ->get('/mobile/profile/medical-history?clinic_id='.$this->patient->clinic_id);

        $response->assertStatus(200);

        // Header assertions
        $response->assertSee('السجل المرضي والتاريخ العلاجي');
        $response->assertSee('التاريخ الصحي وملف المريض الموحد');

        // Patient Summary & Blood Group assertions
        $response->assertSee('محمد عبد الله');
        $response->assertSee('#'.str_pad((string) $this->patient->id, 4, '0', STR_PAD_LEFT));
        $response->assertSee('فصيلة');
        $response->assertSee('A+');
        $response->assertSee('حساسية حرجة');

        // Category Tabs assertions
        $response->assertSee('الكل (4)');
        $response->assertSee('الحساسية (1)');
        $response->assertSee('الأمراض المزمنة (1)');
        $response->assertSee('العمليات (1)');

        // Allergies assertions
        $response->assertSee('حساسية البنسلين');
        $response->assertSee('شديدة الخطورة (حرجة)');
        // Chronic Diseases & Shortcuts assertions
        $response->assertSee('ارتفاع ضغط الدم المزمن');

        // Surgeries assertions
        $response->assertSee('استئصال الزائدة الدودية بالمنظار');
        $response->assertSee('تاريخ عائلي للسكري');

        // Modal assertions
        $response->assertSee('add-record-modal');
    }

    /**
     * Test client-side filter attributes for dynamic category filtering.
     */
    public function test_medical_history_filter_attributes(): void
    {
        $response = $this->actingAs($this->patient, 'patient')
            ->get('/mobile/profile/medical-history?clinic_id='.$this->patient->clinic_id);

        $response->assertStatus(200);
        $response->assertSee('data-filter="all"', false);
        $response->assertSee('data-filter="allergies"', false);
        $response->assertSee('data-filter="chronic"', false);
        $response->assertSee('data-filter="surgeries"', false);
        $response->assertSee('data-section="allergies"', false);
        $response->assertSee('data-section="chronic"', false);
        $response->assertSee('data-section="surgeries"', false);
    }
}
