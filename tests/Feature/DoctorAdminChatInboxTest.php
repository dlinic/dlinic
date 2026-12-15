<?php

namespace Tests\Feature;

use App\Events\Chat\MessageSent;
use App\Models\ChatConversation;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DoctorAdminChatInboxTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected Patient $patient;

    protected ClinicStaff $doctor;

    protected ClinicStaff $staffWithChat;

    protected ChatConversation $conversation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => 'database/migrations/tenant',
            '--force' => true,
        ]);

        Event::fake([MessageSent::class]);
        Storage::fake('local');
        Storage::fake('public');

        $specialty = Specialty::firstOrCreate(
            ['name' => 'طب الأطفال'],
            ['slug' => 'pediatrics']
        );

        $this->clinic = Clinic::create([
            'name' => 'عيادة الأمل للأطفال',
            'doctor_name' => 'د. سارة محمود',
            'doctor_phone' => '01019998888',
            'primary_color' => '#0284c7',
            'specialty_id' => $specialty->id,
            'status' => 'active',
        ]);

        $roleDoctor = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب',
            'slug' => 'doctor',
            'is_system' => true,
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $roleDoctor->id,
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'name' => 'د. سارة محمود',
            'email' => 'doctor@clinic.com',
            'phone' => '01019998888',
            'password' => bcrypt('password'),
            'status' => 'active',
        ]);

        $roleStaff = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مساعد طبي',
            'slug' => 'assistant',
            'is_system' => false,
        ]);

        $permChat = Permission::firstOrCreate(
            ['key' => 'manage_chat'],
            ['name' => 'إدارة الشات الطبي', 'is_active' => true],
        );
        $roleStaff->permissions()->attach($permChat->id);

        $this->staffWithChat = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $roleStaff->id,
            'staff_type' => 'nurse',
            'name' => 'ممرضة العيادة',
            'email' => 'nurse@clinic.com',
            'phone' => '01021112222',
            'password' => bcrypt('password'),
            'status' => 'active',
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'أم يوسف',
            'phone' => '01034445555',
        ]);

        $branch = \App\Models\Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'الفرع الرئيسي',
            'phone' => '01019998887',
            'address' => 'القاهرة',
            'is_active' => true,
        ]);
        $this->doctor->branches()->sync([$branch->id]);
        $service = \App\Models\Service::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $branch->id,
            'title' => 'كشف أطفال',
            'price' => 250,
            'is_active' => true,
        ]);
        \App\Models\Appointment::factory()->create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $service->id,
            'appointment_date' => today()->toDateString(),
            'status' => 'confirmed',
        ]);

        $this->conversation = ChatConversation::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'status' => 'open',
            'last_message_at' => now(),
        ]);

        $this->enableGatedFeaturesForExistingClinics();
    }

    public function test_doctor_can_view_chat_inbox(): void
    {
        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->get('/mobile/doctor-admin/chat-inbox');

        $response->assertStatus(200);
        $response->assertSee('أم يوسف');
        $response->assertSee('الكل');
        $response->assertSee('غير مقروء');
        $response->assertSee('doctor-chat-sticker-panel');
        $response->assertSee('toggleDoctorVoiceRecording');
        $response->assertSee('multiple');
        $response->assertDontSee('chat-patient-call-link');
        $response->assertDontSee('openVideoCallAction');
    }

    public function test_session_selected_doctor_does_not_authorize_chat_inbox_data(): void
    {
        $this->app['auth']->forgetGuards();
        $this->withSession([
            'active_clinic_id' => $this->clinic->id,
            'active_doctor_id' => $this->doctor->id,
        ]);

        $data = app(\App\Services\Mobile\DoctorAdminHubService::class)->getChatInboxData();

        $this->assertSame([], $data['conversations']);
        $this->assertNull($data['selected_chat']);
        $this->assertSame(0, $data['unread_total']);
    }

    public function test_staff_browser_session_returns_the_rotated_csrf_token(): void
    {
        $token = $this->doctor->createToken('android-doctor-session', [
            'guard:staff',
            'clinic:'.$this->clinic->id,
        ]);

        $response = $this->withToken($token->plainTextToken)
            ->postJson('/mobile/auth/session', [
                'clinic_id' => $this->clinic->id,
                'user_type' => 'staff',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['csrf_token']);
        $this->assertNotEmpty($response->json('csrf_token'));
        $this->assertSame($this->clinic->id, session('active_clinic_id'));
    }

    public function test_staff_with_manage_chat_can_view_chat_inbox(): void
    {
        $response = $this->actingAs($this->staffWithChat, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_staff_id' => $this->staffWithChat->id,
            ])
            ->get('/mobile/doctor-admin/chat-inbox');

        $response->assertStatus(200);
        $response->assertSee('أم يوسف');
    }

    public function test_doctor_and_staff_can_fetch_messages(): void
    {
        // Add a message from patient
        $chatService = app(\Modules\Chat\Services\ChatService::class);
        $chatService->sendMessage($this->conversation, $this->patient, [
            'message' => 'ابني يعاني من ارتفاع بالحرارة 38.5',
            'type' => 'text',
        ]);

        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->getJson("/mobile/doctor-admin/chat/conversations/{$this->conversation->id}");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['text' => 'ابني يعاني من ارتفاع بالحرارة 38.5']);
    }

    public function test_doctor_can_send_text_message(): void
    {
        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->postJson('/mobile/doctor-admin/chat/send', [
                'chat_id' => $this->conversation->id,
                'message' => 'يرجى إعطاء خافض حرارة سيتال 5 سم وعمل كمادات ماء فاتر.',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.sender', 'doctor')
            ->assertJsonPath('data.text', 'يرجى إعطاء خافض حرارة سيتال 5 سم وعمل كمادات ماء فاتر.');

        $this->assertEncryptedRow(\Modules\Chat\Models\ChatMessage::class, [
            'chat_conversation_id' => $this->conversation->id,
            
            'sender_type' => 'staff',
            'sender_id' => $this->doctor->id
        ], 'message', 'يرجى إعطاء خافض حرارة سيتال 5 سم وعمل كمادات ماء فاتر.', true);

        Event::assertDispatched(MessageSent::class);
    }

    public function test_staff_with_permission_can_send_text_message(): void
    {
        $response = $this->actingAs($this->staffWithChat, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_staff_id' => $this->staffWithChat->id,
            ])
            ->postJson('/mobile/doctor-admin/chat/send', [
                'chat_id' => $this->conversation->id,
                'message' => 'تم استلام استفسارك وسيتم الرد بعد مراجعة الطبيبة.',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('chat_messages', [
            'chat_conversation_id' => $this->conversation->id,
            'sender_type' => 'staff',
            'sender_id' => $this->staffWithChat->id,
        ]);
    }

    public function test_doctor_can_send_attachment(): void
    {
        $fakeFile = UploadedFile::fake()->create('medical_lab.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->postJson('/mobile/doctor-admin/chat/send', [
                'chat_id' => $this->conversation->id,
                'file' => $fakeFile,
                'type' => 'attachment',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'attachment')
            ->assertJsonPath('data.filename', 'medical_lab.pdf');

        $this->assertDatabaseHas('chat_messages', [
            'chat_conversation_id' => $this->conversation->id,
            'type' => 'attachment',
            'file_name' => 'medical_lab.pdf',
        ]);
    }

    public function test_doctor_can_send_json_base64_attachment_from_nativephp_webview(): void
    {
        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->postJson('/mobile/doctor-admin/chat/send', [
                'chat_id' => $this->conversation->id,
                'attachment_data' => 'data:application/pdf;base64,'.base64_encode('%PDF-1.4 TEST'),
                'attachment_name' => 'native-report.pdf',
                'attachment_size' => 13,
                'type' => 'attachment',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'attachment')
            ->assertJsonPath('data.filename', 'native-report.pdf');

        $this->assertDatabaseHas('chat_messages', [
            'chat_conversation_id' => $this->conversation->id,
            'sender_type' => 'staff',
            'type' => 'attachment',
            'file_name' => 'native-report.pdf',
        ]);

        $messageId = $response->json('data.id');
        $preview = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->get(route('mobile.doctor-admin.chat.attachment', [
                'conversationId' => $this->conversation->id,
                'messageId' => $messageId,
                'format' => 'json',
            ]));

        $preview->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('filename', 'native-report.pdf');
        $this->assertStringStartsWith('data:application/pdf;base64,', $preview->json('data_url'));
    }

    public function test_doctor_can_send_base64_attachments_array_from_nativephp_webview(): void
    {
        $contents = '%PDF-1.4 ARRAY TEST';
        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->postJson('/mobile/doctor-admin/chat/send', [
                'chat_id' => $this->conversation->id,
                'attachments' => [[
                    'data' => 'data:application/pdf;base64,'.base64_encode($contents),
                    'name' => 'array-report.pdf',
                    'size' => (string) strlen($contents),
                ]],
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.filename', 'array-report.pdf');

        $message = \Modules\Chat\Models\ChatMessage::query()
            ->where('chat_conversation_id', $this->conversation->id)
            ->latest('id')
            ->firstOrFail();
        Storage::disk('local')->assertExists($message->attachment_path);
    }

    public function test_invalid_base64_attachment_is_rejected_without_persisting_a_message(): void
    {
        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->postJson('/mobile/doctor-admin/chat/send', [
                'chat_id' => $this->conversation->id,
                'attachment_data' => 'data:image/png;base64,'.base64_encode('%PDF-1.4 NOT PNG'),
                'attachment_name' => 'wrong-content.png',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
        $this->assertDatabaseCount('chat_messages', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('chat/attachments'));
    }

    public function test_doctor_can_send_a_sticker_message(): void
    {
        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->postJson('/mobile/doctor-admin/chat/send', [
                'chat_id' => $this->conversation->id,
                'message' => '👍',
                'type' => 'sticker',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'sticker')
            ->assertJsonPath('data.text', '👍');

        $this->assertEncryptedRow(\Modules\Chat\Models\ChatMessage::class, [
            'chat_conversation_id' => $this->conversation->id,
            'sender_type' => 'staff',
            'type' => 'sticker'
        ], 'message', '👍', true);
    }
}
