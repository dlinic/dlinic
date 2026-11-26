<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\Feature;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AudioConsultationScreenTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test Audio Consultation Screen renders successfully with all components.
     */
    public function test_audio_consultation_screen_renders_successfully(): void
    {
        $clinic = Clinic::factory()->create();
        $feature = Feature::firstOrCreate(
            ['key' => 'video-consultations'],
            ['name' => 'الاستشارات المرئية', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]
        );
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $clinic->id, 'feature_id' => $feature->id],
            ['is_enabled' => true, 'price' => 0]
        );
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);

        $response = $this->actingAs($patient, 'patient')
            ->withSession(['active_clinic_id' => $clinic->id])
            ->get('/mobile/telehealth/audio-call');

        $response->assertOk();

        // 1. Header assertions
        $response->assertSee('المكالمة الصوتية الطبية');
        $response->assertSee('HD Voice • اتصال مشفر');
        $response->assertSee(route('mobile.telehealth.chat'));

        // 2. Doctor avatar and waves
        $response->assertSee('طبيب العيادة');
        $response->assertSee('الاستشارات الطبية المتخصصة');
        $response->assertSee('audioCallTimer');
        $response->assertSee('audioEqualizerBars');
        $response->assertSee('جاري المحادثة الصوتية مع الطبيب');

        // 3. Audio controls dock
        $response->assertSee('toggleAudioMicBtn');
        $response->assertSee('toggleAudioSpeakerBtn');
        $response->assertSee('endAudioCallBtn');
        $response->assertSee('كتم الصوت');
        $response->assertSee('مكبر الصوت');
        $response->assertSee(route('mobile.telehealth.video-call'));
        $response->assertSee('مكالمة استشارة صوتية مباشرة ومشفرة بدون أي وسيط');

        // 4. End call modal
        $response->assertSee('إنهاء المكالمة الصوتية');
        $response->assertSee('تأكيد إنهاء المكالمة');
        $response->assertSee('الاستمرار في المكالمة');
    }
}
