<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QueueTrackerScreenTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test Realtime Queue Tracker Screen Renders Successfully.
     */
    public function test_queue_tracker_screen_renders_successfully(): void
    {
        $clinic = Clinic::factory()->create();
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);
        $this->enableClinicFeatureKeys((int) $clinic->id, ['smart-queue']);

        $response = $this->actingAs($patient, 'patient')
            ->get('/mobile/booking/queue-tracker');

        $response->assertOk();
        $response->assertSee('حالة الطابور');
        $response->assertSee('آخر بيانات الدور المسجلة في العيادة');
        $response->assertSee('لا يوجد موعد مرتبط بهذا الحساب');
        $response->assertSee('سجّل الدخول وافتح موعداً مؤكداً لعرض حالة الطابور');
        $response->assertDontSee('رقم دورك أنت');
    }
}
