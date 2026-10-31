<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveChatScreenTest extends TestCase
{
    use RefreshDatabase;
    /**
     * Test Live Chat Screen renders successfully with complete data.
     */
    public function test_authenticated_patient_can_open_live_chat(): void
    {
        $clinic = Clinic::factory()->create(['name' => 'عيادة اختبار المحادثة']);
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);

        $response = $this->actingAs($patient, 'patient')->get('/mobile/telehealth/chat');

        $response->assertOk();
        $response->assertSee('المحادثة الطبية الفورية');
        $response->assertSee('عيادة اختبار المحادثة');
        $response->assertSee(route('mobile.telehealth.audio-call'));
        $response->assertSee(route('mobile.telehealth.video-call'));
        $response->assertSee('اكتب استفسارك الطبي هنا...');
        $response->assertDontSee('أهلاً بك يا أستاذ محمد');
    }

    /**
     * Test patient sends chat message and it persists to database.
     */
    public function test_patient_sends_chat_message_and_persists_to_database(): void
    {
        $clinic = \App\Models\Clinic::first() ?? \App\Models\Clinic::factory()->create();
        $patient = \App\Models\Patient::first() ?? \App\Models\Patient::factory()->create(['clinic_id' => $clinic->id]);

        $response = $this->actingAs($patient, 'patient')
            ->postJson('/mobile/telehealth/chat/send', [
                'message' => 'مرحباً دكتور، أود الاستفسار عن جرعة الدواء.',
            ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'message' => [
                'sender' => 'patient',
                'text' => 'مرحباً دكتور، أود الاستفسار عن جرعة الدواء.',
            ],
        ]);

        $this->assertDatabaseHas('chat_messages', [
            'sender_type' => 'patient',
            'message' => 'مرحباً دكتور، أود الاستفسار عن جرعة الدواء.',
        ]);
    }
}
