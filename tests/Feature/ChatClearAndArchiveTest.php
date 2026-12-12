<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Modules\Chat\Models\ChatConversation;
use Modules\Chat\Models\ChatMessage;
use Modules\Chat\Services\ChatService;
use Tests\TestCase;

/**
 * Nothing in a chat is ever deleted: the patient only clears it from their own view, the clinic
 * only archives it, and every such action is logged.
 */
class ChatClearAndArchiveTest extends TestCase
{
    use RefreshDatabase;

    private function conversationWithMessages(): array
    {
        $clinic = Clinic::factory()->create();
        $staff = ClinicStaff::factory()->create(['clinic_id' => $clinic->id, 'staff_type' => 'doctor', 'is_active' => true]);
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);
        $conversation = ChatConversation::withoutGlobalScopes()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'last_message_at' => now(),
        ]);
        foreach (['patient', 'staff'] as $sender) {
            ChatMessage::create([
                'chat_conversation_id' => $conversation->id,
                'sender_type' => $sender,
                'sender_id' => $sender === 'patient' ? $patient->id : $staff->id,
                'type' => 'text',
                'message' => "old from {$sender}",
            ]);
        }

        return [$clinic, $staff, $patient, $conversation];
    }

    public function test_patient_clear_hides_old_messages_only_from_the_patient_and_is_logged(): void
    {
        [, , $patient, $conversation] = $this->conversationWithMessages();
        $lastId = (int) ChatMessage::where('chat_conversation_id', $conversation->id)->max('id');

        app(ChatService::class)->clearForPatient($conversation, $patient);

        $conversation->refresh();
        $this->assertSame($lastId, (int) $conversation->patient_cleared_message_id);
        $this->assertNotNull($conversation->patient_cleared_at);
        // Nothing deleted: the clinic still has every message.
        $this->assertSame(2, ChatMessage::where('chat_conversation_id', $conversation->id)->count());
        $this->assertTrue(ActivityLog::where('action', 'chat.patient_cleared')->where('subject_id', $conversation->id)->exists());

        // The patient's view only shows messages after the clear.
        $newer = ChatMessage::create([
            'chat_conversation_id' => $conversation->id,
            'sender_type' => 'staff',
            'sender_id' => 1,
            'type' => 'text',
            'message' => 'new reply',
        ]);
        $visible = ChatMessage::where('chat_conversation_id', $conversation->id)
            ->when($conversation->patient_cleared_message_id, fn ($q, $id) => $q->where('id', '>', $id))
            ->pluck('id')->all();
        $this->assertSame([$newer->id], $visible);
    }

    public function test_clinic_archive_is_undone_when_the_patient_writes_again(): void
    {
        [, $staff, $patient, $conversation] = $this->conversationWithMessages();
        Event::fake([\App\Events\Chat\MessageSent::class, \App\Events\Chat\MessagesRead::class]);
        $service = app(ChatService::class);

        $service->setClinicArchived($conversation, $staff, true);
        $conversation->refresh();
        $this->assertNotNull($conversation->clinic_archived_at);
        $this->assertSame((int) $staff->id, (int) $conversation->clinic_archived_by);
        $this->assertTrue(ActivityLog::where('action', 'chat.clinic_archived')->where('subject_id', $conversation->id)->exists());

        // A clinic reply keeps it archived; a patient message brings it back.
        $service->sendMessage($conversation, $staff, 'clinic note');
        $this->assertNotNull($conversation->fresh()->clinic_archived_at);

        $service->sendMessage($conversation->fresh(), $patient, 'patient writes again');
        $this->assertNull($conversation->fresh()->clinic_archived_at);
        $this->assertSame(4, ChatMessage::where('chat_conversation_id', $conversation->id)->count());
    }

    public function test_clinic_can_restore_from_archive(): void
    {
        [, $staff, , $conversation] = $this->conversationWithMessages();
        $service = app(ChatService::class);

        $service->setClinicArchived($conversation, $staff, true);
        $service->setClinicArchived($conversation->fresh(), $staff, false);

        $this->assertNull($conversation->fresh()->clinic_archived_at);
        $this->assertTrue(ActivityLog::where('action', 'chat.clinic_unarchived')->exists());
    }
    public function test_opening_the_chat_marks_only_the_other_sides_messages_read(): void
    {
        [, $staff, $patient, $conversation] = $this->conversationWithMessages();
        Event::fake([\App\Events\Chat\MessagesRead::class]);

        app(ChatService::class)->markAsRead($conversation, $patient);

        $this->assertTrue((bool) ChatMessage::where('chat_conversation_id', $conversation->id)->where('sender_type', 'staff')->value('is_read'));
        $this->assertFalse((bool) ChatMessage::where('chat_conversation_id', $conversation->id)->where('sender_type', 'patient')->value('is_read'));
        Event::assertDispatched(\App\Events\Chat\MessagesRead::class);
    }
}
