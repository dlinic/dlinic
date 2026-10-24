<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Patient\Database\Seeders\QaCategoriesSeeder;
use Tests\TestCase;

class DoctorQAScreenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(QaCategoriesSeeder::class);
    }

    public function test_qa_screen_loads_successfully_with_data(): void
    {
        $response = $this->get('/mobile/telehealth/qa');

        $response->assertStatus(200);
        $response->assertSee('بنك الأسئلة الطبية');
        $response->assertSee('د. سارة أحمد حسن');
        $response->assertSee('إجابة معتمدة');
        $response->assertSee('اطرح سؤالك على الطبيب');
        $response->assertSee('ضغط الدم');
        $response->assertSee('أدوية القلب');
        $response->assertSee('القسطرة والشرايين');
    }

    public function test_qa_screen_contains_modular_elements(): void
    {
        $response = $this->get('/mobile/telehealth/qa');

        $response->assertStatus(200);
        $response->assertSee('qa-search-input');
        $response->assertSee('qa-category-pill');
        $response->assertSee('qa-faq-card');
        $response->assertSee('ask-doctor-modal-wrapper');
        $response->assertSee('btn-open-ask-modal-cta');
    }
}
