<?php

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Specialty;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Live chat (private-clinic.{clinicId}.chat.{id}) must let the patient and the clinic's chat staff in.
 * /broadcasting/auth runs with no clinic context, which used to hide the conversation and
 * refuse everyone (403), so messages only showed up on the next page load.
 */
class ChatChannelAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected Patient $patient;

    protected ChatConversation $conversation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--path' => 'database/migrations/tenant', '--force' => true]);

        $specialty = Specialty::firstOrCreate(['name' => 'طب عام'], ['slug' => 'general-medicine']);
        $this->clinic = Clinic::create([
            'name' => 'عيادة القناة',
            'doctor_name' => 'د. اختبار',
            'doctor_phone' => '01019997777',
            'primary_color' => '#1e3a8a',
            'specialty_id' => $specialty->id,
            'status' => 'active',
        ]);
        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض القناة',
            'phone' => '0102'.rand(1000000, 9999999),
        ]);
        $this->conversation = ChatConversation::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
        ]);

        // Like /broadcasting/auth: no clinic is selected.
        app(\App\Services\Tenancy\TenantManager::class)->forget();
    }

    private function authorize(object $user): mixed
    {
        $callback = app(BroadcastManager::class)->driver()->getChannels()->get('clinic.{clinicId}.chat.{conversationId}');
        $this->assertNotNull($callback, 'chat channel is registered');

        return $callback($user, (int) $this->clinic->id, $this->conversation->id);
    }

    public function test_patient_owner_is_let_in_without_clinic_context(): void
    {
        $this->assertTrue((bool) $this->authorize($this->patient));
    }

    public function test_patient_as_the_base_model_is_let_in(): void
    {
        $base = \Modules\Patient\Models\Patient::withoutGlobalScopes()->find($this->patient->id);

        $this->assertTrue((bool) $this->authorize($base));
    }

    public function test_another_patient_is_refused(): void
    {
        $other = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض آخر',
            'phone' => '0103'.rand(1000000, 9999999),
        ]);

        $this->assertFalse((bool) $this->authorize($other));
    }

    public function test_inbox_shows_the_last_message_as_text_not_ciphertext(): void
    {
        \Modules\Chat\Models\ChatMessage::create([
            'chat_conversation_id' => $this->conversation->id,
            'sender_type' => 'patient',
            'sender_id' => $this->patient->id,
            'message' => 'مرحبا يا دكتور',
        ]);

        $row = ChatConversation::withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->select('chat_conversations.*')->withLastMessage()->find($this->conversation->id);

        $this->assertSame('مرحبا يا دكتور', $row->last_message_text);
    }

    public function test_the_same_conversation_number_of_another_clinic_is_refused(): void
    {
        $callback = app(BroadcastManager::class)->driver()->getChannels()->get('clinic.{clinicId}.chat.{conversationId}');

        // The patient asks for their conversation number under a clinic they do not belong to.
        $this->assertFalse((bool) $callback($this->patient, (int) $this->clinic->id + 999, $this->conversation->id));
    }
}
