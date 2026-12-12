<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Chat\Models\ChatConversation;
use Modules\Chat\Models\ChatMessage;
use Modules\Notification\Services\PushNotificationService;
use Tests\TestCase;

/**
 * A chat message notifies the other side, and tapping the notification opens the chat.
 */
class ChatPushLinksTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, array{title: string, data: array<string, mixed>}> */
    private array $sent = [];

    private function pushService(): PushNotificationService
    {
        $test = $this;

        return new class($test) extends PushNotificationService
        {
            public function __construct(private ChatPushLinksTest $test) {}

            public function getStaffTokens(int|array $staffIds): array
            {
                return $staffIds === [] ? [] : ['staff-token'];
            }

            public function getPatientTokens(int|array $patientIds): array
            {
                return ['old-phone-token', 'patient-token'];
            }

            public function sendWithReport(array $tokens, string $title, string $body, array $data = []): array
            {
                $this->test->record($title, $data);
                // The first device is gone, the second got it (like an old phone plus a new one).
                $failed = count($tokens) > 1 ? [$tokens[0]] : [];
                $ok = array_values(array_diff($tokens, $failed));

                return ['succeeded_tokens' => $ok, 'failed_tokens' => $failed, 'all_succeeded' => $failed === []];
            }
        };
    }

    public function record(string $title, array $data): void
    {
        $this->sent[] = ['title' => $title, 'data' => $data];
    }

    public function test_patient_message_notifies_the_doctor_and_opens_the_conversation(): void
    {
        $clinic = Clinic::factory()->create();
        ClinicStaff::factory()->create(['clinic_id' => $clinic->id, 'staff_type' => 'doctor', 'is_active' => true]);
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id, 'name' => 'مريض الاختبار']);

        $conversation = (new ChatConversation())->forceFill(['id' => 77, 'clinic_id' => $clinic->id, 'patient_id' => $patient->id]);
        $conversation->setRelation('patient', $patient);
        $message = (new ChatMessage())->forceFill(['id' => 5, 'sender_type' => 'patient', 'type' => 'text', 'message' => 'مرحبا دكتور']);

        $this->assertTrue($this->pushService()->notifyNewMessage($conversation, $message));

        $this->assertCount(1, $this->sent);
        $this->assertStringContainsString('مريض الاختبار', $this->sent[0]['title']);
        $this->assertSame('/mobile/doctor-admin/chat-inbox?conversation=77', $this->sent[0]['data']['url']);
    }

    public function test_doctor_reply_notifies_the_patient_and_opens_the_chat(): void
    {
        $clinic = Clinic::factory()->create();
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);

        $conversation = (new ChatConversation())->forceFill(['id' => 78, 'clinic_id' => $clinic->id, 'patient_id' => $patient->id]);
        $conversation->setRelation('clinic', $clinic);
        $message = (new ChatMessage())->forceFill(['id' => 6, 'sender_type' => 'staff', 'type' => 'text', 'message' => 'أهلاً']);

        $this->assertTrue($this->pushService()->notifyNewMessage($conversation, $message));

        $this->assertCount(1, $this->sent);
        $this->assertSame('/mobile/telehealth/chat', $this->sent[0]['data']['url']);
        $this->assertNoReservedFcmKeys($this->sent[0]['data']);
    }

    public function test_patient_message_push_uses_no_key_fcm_reserves(): void
    {
        $this->test_patient_message_notifies_the_doctor_and_opens_the_conversation();

        $this->assertNoReservedFcmKeys($this->sent[0]['data']);
        $this->assertSame('text', $this->sent[0]['data']['chat_message_type']);
    }

    /** FCM rejects the whole push (INVALID_ARGUMENT) when data uses one of these keys. */
    private function assertNoReservedFcmKeys(array $data): void
    {
        foreach (array_keys($data) as $key) {
            $this->assertNotContains($key, ['from', 'message_type', 'notification'], "Reserved FCM data key: {$key}");
            $this->assertDoesNotMatchRegularExpression('/^(google|gcm)/', (string) $key, "Reserved FCM data key: {$key}");
        }
    }
}
