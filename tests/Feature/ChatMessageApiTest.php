<?php

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChatMessageApiTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected Patient $patient;
    protected ChatConversation $conversation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => 'database/migrations/tenant',
            '--force' => true,
        ]);

        Event::fake([\App\Events\Chat\MessageSent::class]);
        Storage::fake('public');

        $specialty = Specialty::firstOrCreate(
            ['name' => 'طب عام'],
            ['slug' => 'general-medicine']
        );

        $this->clinic = Clinic::create([
            'name'          => 'عيادة الاختبار',
            'doctor_name'   => 'د. أحمد خليل',
            'doctor_phone'  => '01019998888',
            'primary_color' => '#1e3a8a',
            'specialty_id'  => $specialty->id,
            'status'        => 'active',
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'محمد أحمد',
            'phone'     => '0102' . rand(1000000, 9999999),
        ]);

        $this->conversation = ChatConversation::create([
            'clinic_id'  => $this->clinic->id,
            'patient_id' => $this->patient->id,
        ]);
    }

    /**
     * اختبار: إرسال رسالة نصية عادية من المريض.
     */
    public function test_patient_can_send_text_message(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages", [
                'type'    => 'text',
                'message' => 'مساء الخير، هل يمكن استشارة الطبيب؟',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.sender_type', 'patient')
            ->assertJsonPath('data.type', 'text')
            ->assertJsonPath('data.message', 'مساء الخير، هل يمكن استشارة الطبيب؟');

        $this->assertDatabaseHas('chat_messages', [
            'chat_conversation_id' => $this->conversation->id,
            'sender_type'          => 'patient',
            'type'                 => 'text',
            'message'              => 'مساء الخير، هل يمكن استشارة الطبيب؟',
        ]);
    }

    /**
     * اختبار: إرسال تسجيل صوتي (فويس) من المريض وتخزينه بنجاح.
     */
    public function test_patient_can_send_voice_note(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $fakeVoice = UploadedFile::fake()->create('voice_sample.m4a', 350, 'audio/m4a');

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages", [
                'type'       => 'voice',
                'attachment' => $fakeVoice,
                'duration'   => 14,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.sender_type', 'patient')
            ->assertJsonPath('data.type', 'voice')
            ->assertJsonPath('data.duration', 14);

        $savedAttachmentUrl = $response->json('data.attachment_url');
        $this->assertNotNull($savedAttachmentUrl);
        $this->assertStringContainsString('voice_sample.m4a', $response->json('data.file_name'));

        $this->assertDatabaseHas('chat_messages', [
            'chat_conversation_id' => $this->conversation->id,
            'sender_type'          => 'patient',
            'type'                 => 'voice',
            'duration'             => 14,
        ]);
    }

    /**
     * اختبار: إرسال ملف مرفق طبي (تقرير أو تحليل PDF) من المريض.
     */
    public function test_patient_can_send_attachment(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $fakePdf = UploadedFile::fake()->create('Lab_Lipid_Profile.pdf', 1200, 'application/pdf');

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages", [
                'type'       => 'attachment',
                'message'    => 'مرفق آخر تقرير تحاليل',
                'attachment' => $fakePdf,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.sender_type', 'patient')
            ->assertJsonPath('data.type', 'attachment')
            ->assertJsonPath('data.file_name', 'Lab_Lipid_Profile.pdf');

        $this->assertDatabaseHas('chat_messages', [
            'chat_conversation_id' => $this->conversation->id,
            'sender_type'          => 'patient',
            'type'                 => 'attachment',
            'file_name'            => 'Lab_Lipid_Profile.pdf',
        ]);
    }

    /**
     * اختبار: بدء أو فتح المحادثة يسند تلقائياً clinic_staff_id لطبيب العيادة.
     */
    public function test_start_conversation_automatically_assigns_doctor_staff_id(): void
    {
        $role = \App\Models\Role::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'طبيب',
        ]);

        // إنشاء طبيب العيادة
        $doctor = \App\Models\ClinicStaff::create([
            'clinic_id'   => $this->clinic->id,
            'role_id'     => $role->id,
            'name'        => 'د. أحمد خليل',
            'phone'       => '01015554433',
            'password'    => bcrypt('password123'),
            'staff_type'  => 'doctor',
            'is_active'   => true,
        ]);

        // مريض جديد ليس لديه محادثة سابقة
        $newPatient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'علي عثمان',
            'phone'     => '0109' . rand(1000000, 9999999),
        ]);

        Sanctum::actingAs($newPatient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/chat/conversations');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.clinic_id', $this->clinic->id)
            ->assertJsonPath('data.patient_id', $newPatient->id)
            ->assertJsonPath('data.clinic_staff_id', $doctor->id)
            ->assertJsonPath('data.staff_name', 'د. أحمد خليل');

        $this->assertDatabaseHas('chat_conversations', [
            'clinic_id'       => $this->clinic->id,
            'patient_id'      => $newPatient->id,
            'clinic_staff_id' => $doctor->id,
        ]);
    }
}

