<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use Database\Seeders\FullDemoSystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Modules\Patient\Models\QaQuestion;
use Modules\VideoCall\Models\ClinicVideoSetting;
use Modules\VideoCall\Models\VideoCall;
use Tests\TestCase;

/**
 * 🏥 Section 4: Comprehensive Telehealth, Live Chat, Video Calls, and Q&A Audit Test.
 *
 * Verifies:
 * - S4.1 & S4.2: Live Chat & Medical Messaging between patient and treating doctor
 * - Multi-Doctor (Dr. Yassin [Pediatrics] & Dr. Farida [Internal Medicine])
 * - Multi-Patient (P-A1, P-A2 in Clinic 1 & P-B1, P-B2 in Clinic 2)
 * - Anti-IDOR: Patient cannot access another patient's chat or attachments (403/404)
 * - Cross-Tenant Doctor Isolation: Doctors cannot access other clinics' chats, calls, or Q&A
 * - S4.3 & S4.4: Video Calls (WebRTC room access, signaling, and session termination)
 * - S4.5: Adversarial Inputs (rejection of empty messages, .exe/.php files, oversized payloads)
 * - S4.6: Q&A submission, doctor reply, publishing, and cross-clinic block
 * - Empty States: Clean handling when no conversations exist
 */
class Section4TelehealthAndChatAuditTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic1;

    protected Clinic $clinic2;

    protected ClinicStaff $doctor1;

    protected ClinicStaff $doctor2;

    protected Patient $patientA1;

    protected Patient $patientA2;

    protected Patient $patientB1;

    protected Patient $patientB2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(FullDemoSystemSeeder::class);

        // Ensure VideoCall migrations are active
        $this->artisan('migrate', ['--path' => 'Modules/VideoCall/database/migrations/tenant', '--force' => true]);

        // 1. Doctor 1: Dr. Yassin (Pediatrics Clinic)
        $this->clinic1 = Clinic::where('slug', 'dr-yassin-pediatrics')->firstOrFail();
        $this->doctor1 = ClinicStaff::where('clinic_id', $this->clinic1->id)
            ->where('phone', '01011111111')
            ->firstOrFail();

        // 2. Doctor 2: Dr. Farida (Internal Medicine Clinic)
        $this->clinic2 = Clinic::where('slug', 'dr-farida-internal')->firstOrFail();
        $this->doctor2 = ClinicStaff::where('clinic_id', $this->clinic2->id)
            ->where('phone', '01022222222')
            ->firstOrFail();

        // 3. Patients under Clinic 1 (Dr. Yassin)
        $this->patientA1 = Patient::where('clinic_id', $this->clinic1->id)
            ->where('phone', '01099990001')
            ->firstOrFail();

        $this->patientA2 = Patient::where('clinic_id', $this->clinic1->id)
            ->where('phone', '01099990002')
            ->firstOrFail();

        // 4. Patients under Clinic 2 (Dr. Farida)
        $this->patientB1 = Patient::where('clinic_id', $this->clinic2->id)
            ->where('phone', '01099990001')
            ->firstOrFail();

        $this->patientB2 = Patient::where('clinic_id', $this->clinic2->id)
            ->where('phone', '01099990002')
            ->firstOrFail();

        // Configure Video Settings for both clinics
        ClinicVideoSetting::updateOrCreate(
            ['clinic_id' => $this->clinic1->id],
            ['is_enabled' => true, 'consultation_fee' => 250.00, 'duration_minutes' => 30, 'booking_mode' => 'auto_confirm']
        );
        ClinicVideoSetting::updateOrCreate(
            ['clinic_id' => $this->clinic2->id],
            ['is_enabled' => true, 'consultation_fee' => 300.00, 'duration_minutes' => 30, 'booking_mode' => 'auto_confirm']
        );
    }

    /**
     * 1. Multi-User Invariant: Verifies 2 separate doctors, clinics, and 4 partitioned patients.
     */
    public function test_s4_1_multi_doctor_and_multi_patient_setup(): void
    {
        $this->assertNotEquals($this->clinic1->id, $this->clinic2->id);
        $this->assertEquals('dr-yassin-pediatrics', $this->clinic1->slug);
        $this->assertEquals('dr-farida-internal', $this->clinic2->slug);

        $this->assertEquals($this->clinic1->id, $this->patientA1->clinic_id);
        $this->assertEquals($this->clinic1->id, $this->patientA2->clinic_id);
        $this->assertEquals($this->clinic2->id, $this->patientB1->clinic_id);
        $this->assertEquals($this->clinic2->id, $this->patientB2->clinic_id);

        $this->assertNotEquals($this->patientA1->id, $this->patientA2->id);
        $this->assertNotEquals($this->patientB1->id, $this->patientB2->id);
        $this->assertNotEquals($this->patientA1->id, $this->patientB1->id);
    }

    /**
     * 2. Live Chat Flow: Patient sends text & attachments, polls messages, doctor reads & replies.
     */
    public function test_s4_2_patient_and_doctor_live_consultation_chat_flow(): void
    {
        Storage::fake('local');

        $branch = Branch::where('clinic_id', $this->clinic1->id)->firstOrFail();
        Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $branch->id,
            'patient_id' => $this->patientA1->id,
            'clinic_staff_id' => $this->doctor1->id,
            'appointment_date' => today()->toDateString(),
            'start_time' => now()->format('H:i:s'),
            'end_time' => now()->addMinutes(30)->format('H:i:s'),
            'status' => 'confirmed',
        ]);

        // 1. Patient A1 sends message with image attachment
        \Illuminate\Support\Facades\Bus::fake([\Modules\Notification\Jobs\SendChatMessagePushNotification::class]);

        $fakeFile = UploadedFile::fake()->image('fever_rash.jpg', 600, 600);

        $sendResponse = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->post('/mobile/telehealth/chat/send', [
                'message' => 'ابني يعاني من طفح جلدي وحرارة مرتفعة منذ الصباح.',
                'type' => 'text',
                'attachment' => $fakeFile,
            ]);

        $sendResponse->assertOk()
            ->assertJsonPath('success', true);

        // Verify conversation and message saved in database
        $this->assertDatabaseHas('chat_conversations', [
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patientA1->id,
        ]);
        $conversation = ChatConversation::where('clinic_id', $this->clinic1->id)
            ->where('patient_id', $this->patientA1->id)
            ->firstOrFail();

        $this->assertEncryptedRow(\Modules\Chat\Models\ChatMessage::class, [
            'chat_conversation_id' => $conversation->id,
            'sender_type' => 'patient',
            'sender_id' => $this->patientA1->id
        ], 'message', 'ابني يعاني من طفح جلدي وحرارة مرتفعة منذ الصباح.', true);

        // 2. Patient polls incremental messages
        $pollResponse = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->getJson('/mobile/telehealth/chat/messages');

        $pollResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('conversation_id', $conversation->id);

        // 3. Doctor reviews chat in doctor-admin and sends reply
        auth('patient')->forgetUser();

        $doctorViewResponse = $this->actingAs($this->doctor1, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic1->id,
                'active_doctor_id' => $this->doctor1->id,
            ])
            ->getJson("/mobile/doctor-admin/chat/conversations/{$conversation->id}");

        $doctorViewResponse->assertOk()
            ->assertJsonPath('success', true);

        $doctorReplyResponse = $this->actingAs($this->doctor1, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic1->id,
                'active_doctor_id' => $this->doctor1->id,
            ])
            ->postJson('/mobile/doctor-admin/chat/send', [
                'chat_id' => $conversation->id,
                'message' => 'تم استلام الصورة، يرجى إعطاؤه خافض حرارة وعمل كمادات وسأتابع معك فوراً.',
                'type' => 'text',
            ]);

        $doctorReplyResponse->assertOk()
            ->assertJsonPath('success', true);

        $this->assertEncryptedRow(\Modules\Chat\Models\ChatMessage::class, [
            'chat_conversation_id' => $conversation->id,
            'sender_type' => 'staff'
        ], 'message', 'تم استلام الصورة، يرجى إعطاؤه خافض حرارة وعمل كمادات وسأتابع معك فوراً.', true);
    }

    /**
     * 3. Strict Chat & Attachment Tenant Isolation (Anti-IDOR).
     */
    public function test_s4_3_strict_chat_and_attachment_tenant_isolation_anti_idor(): void
    {
        Storage::fake('local');

        // Create conversation and attachment for Patient A2 under Clinic 1
        $convA2 = ChatConversation::create([
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patientA2->id,
            'clinic_staff_id' => $this->doctor1->id,
        ]);
        Storage::disk('local')->put('chat/attachments/secret_a2.pdf', '%PDF-1.4 confidential a2');
        $msgA2 = ChatMessage::create([
            'chat_conversation_id' => $convA2->id,
            'sender_type' => 'patient',
            'sender_id' => $this->patientA2->id,
            'type' => 'attachment',
            'attachment_path' => 'chat/attachments/secret_a2.pdf',
            'file_name' => 'secret_a2.pdf',
            'file_size' => '15 KB',
        ]);

        // Create conversation and attachment for Patient B1 under Clinic 2
        $convB1 = ChatConversation::create([
            'clinic_id' => $this->clinic2->id,
            'patient_id' => $this->patientB1->id,
            'clinic_staff_id' => $this->doctor2->id,
        ]);
        Storage::disk('local')->put('chat/attachments/secret_b1.pdf', '%PDF-1.4 confidential b1');
        $msgB1 = ChatMessage::create([
            'chat_conversation_id' => $convB1->id,
            'sender_type' => 'patient',
            'sender_id' => $this->patientB1->id,
            'type' => 'attachment',
            'attachment_path' => 'chat/attachments/secret_b1.pdf',
            'file_name' => 'secret_b1.pdf',
            'file_size' => '20 KB',
        ]);

        // IDOR Attack 1: Patient A1 attempts to download Patient A2's attachment (Same clinic, foreign patient) -> 404
        $patientIntraAttack = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.telehealth.chat.attachment', ['messageId' => $msgA2->id]));
        $patientIntraAttack->assertStatus(404);

        // IDOR Attack 2: Patient A1 attempts to download Patient B1's attachment (Foreign clinic) -> 404
        $patientCrossAttack = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.telehealth.chat.attachment', ['messageId' => $msgB1->id]));
        $patientCrossAttack->assertStatus(404);

        // Tenant Isolation 1: Dr. Yassin (Clinic 1) attempts to view Dr. Farida's chat conversation -> 403 or 404
        auth('patient')->forgetUser();
        $doctorCrossConv = $this->actingAs($this->doctor1, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic1->id,
                'active_doctor_id' => $this->doctor1->id,
            ])
            ->getJson("/mobile/doctor-admin/chat/conversations/{$convB1->id}");
        $this->assertContains($doctorCrossConv->status(), [403, 404]);

        // Tenant Isolation 2: Dr. Yassin (Clinic 1) attempts to download Clinic 2's attachment -> 403 or 404
        $doctorCrossDownload = $this->actingAs($this->doctor1, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic1->id,
                'active_doctor_id' => $this->doctor1->id,
            ])
            ->get(route('mobile.doctor-admin.chat.attachment', [
                'conversationId' => $convB1->id,
                'messageId' => $msgB1->id,
            ]));
        $this->assertContains($doctorCrossDownload->status(), [403, 404]);
    }

    /**
     * 4. Video Call Room Creation & Strict Access Control.
     */
    public function test_s4_4_video_call_room_creation_and_strict_access_control(): void
    {
        $branch1 = Branch::where('clinic_id', $this->clinic1->id)->firstOrFail();

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $branch1->id,
            'patient_id' => $this->patientA1->id,
            'clinic_staff_id' => $this->doctor1->id,
            'consultation_type' => 'video_call',
            'appointment_date' => now()->toDateString(),
            'start_time' => now()->format('H:i:s'),
            'end_time' => now()->addMinutes(30)->format('H:i:s'),
            'status' => 'confirmed',
            'amount' => 250.00,
        ]);

        $roomId = 'room_pediatric_'.uniqid();
        $videoCall = VideoCall::create([
            'clinic_id' => $this->clinic1->id,
            'appointment_id' => $appointment->id,
            'clinic_staff_id' => $this->doctor1->id,
            'patient_id' => $this->patientA1->id,
            'room_id' => $roomId,
            'call_status' => 'confirmed',
            'scheduled_start_at' => now()->subMinutes(2),
            'scheduled_end_at' => now()->addMinutes(28),
        ]);

        // 1. Authorized Patient A1 accesses video call room screen
        $patientRoomResponse = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.telehealth.video-call.room', ['roomId' => $roomId]));
        $patientRoomResponse->assertOk()
            ->assertSee('استشارة فيديو مباشرة');

        // 2. Authorized Doctor 1 accesses video call room screen
        auth('patient')->forgetUser();
        $doctorRoomResponse = $this->actingAs($this->doctor1, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic1->id,
                'active_doctor_id' => $this->doctor1->id,
            ])
            ->get(route('mobile.telehealth.video-call.room', ['roomId' => $roomId]));
        $doctorRoomResponse->assertOk()
            ->assertSee('استشارة فيديو مباشرة');

        // 3. Unauthorized Patient A2 (Internal attacker) attempts to bootstrap signaling -> 404
        Sanctum::actingAs($this->patientA2, ['*']);
        $unauthorizedBootstrap = $this->withHeaders(['X-Clinic-ID' => (string) $this->clinic1->id])
            ->getJson('/api/v1/video-calls/bootstrap?room_id='.$roomId);
        $unauthorizedBootstrap->assertStatus(404)
            ->assertJsonPath('success', false);

        // 4. Foreign Patient B1 (Cross-clinic attacker) attempts to signal in this room -> 404
        Sanctum::actingAs($this->patientB1, ['*']);
        $foreignSignal = $this->withHeaders(['X-Clinic-ID' => (string) $this->clinic2->id])
            ->postJson("/api/v1/video-calls/{$videoCall->id}/signal", [
                'type' => 'offer',
                'payload' => ['sdp' => 'v=0 malicious...'],
            ]);
        $foreignSignal->assertStatus(404)
            ->assertJsonPath('success', false);

        // 5. Foreign Doctor 2 (Dr. Farida) attempts to signal in Clinic 1's call -> 404
        Sanctum::actingAs($this->doctor2, ['*']);
        $crossDoctorSignal = $this->withHeaders(['X-Clinic-ID' => (string) $this->clinic2->id])
            ->postJson("/api/v1/video-calls/{$videoCall->id}/signal", [
                'type' => 'offer',
                'payload' => ['sdp' => 'v=0 cross doctor...'],
            ]);
        $crossDoctorSignal->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    /**
     * 5. Video Call Session Lifecycle & Expiration Security.
     */
    public function test_s4_5_video_call_session_lifecycle_and_expiration(): void
    {
        $branch1 = Branch::where('clinic_id', $this->clinic1->id)->firstOrFail();

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $branch1->id,
            'patient_id' => $this->patientA1->id,
            'clinic_staff_id' => $this->doctor1->id,
            'consultation_type' => 'video_call',
            'appointment_date' => now()->toDateString(),
            'start_time' => now()->format('H:i:s'),
            'end_time' => now()->addMinutes(30)->format('H:i:s'),
            'status' => 'completed',
            'amount' => 250.00,
        ]);

        $videoCall = VideoCall::create([
            'clinic_id' => $this->clinic1->id,
            'appointment_id' => $appointment->id,
            'clinic_staff_id' => $this->doctor1->id,
            'patient_id' => $this->patientA1->id,
            'room_id' => 'room_completed_'.uniqid(),
            'call_status' => 'completed',
            'scheduled_start_at' => now()->subHours(2),
            'scheduled_end_at' => now()->subHour(),
        ]);

        // Attempting to send signal to an ended call session must be rejected (404/422)
        Sanctum::actingAs($this->patientA1, ['*']);
        $endedCallSignal = $this->withHeaders(['X-Clinic-ID' => (string) $this->clinic1->id])
            ->postJson("/api/v1/video-calls/{$videoCall->id}/signal", [
                'type' => 'candidate',
                'payload' => ['candidate' => 'candidate:1...'],
            ]);

        $this->assertContains($endedCallSignal->status(), [404, 422]);
    }

    /**
     * 6. Medical Q&A: Submission, Doctor Reply, Publishing, and Multi-Tenant Isolation.
     */
    public function test_s4_6_medical_qa_submission_doctor_reply_and_clinic_isolation(): void
    {
        // 1. Patient A1 submits a medical question in Clinic 1
        $submitResponse = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson(route('mobile.telehealth.qa.store'), [
                'question' => 'ما هي أعراض نزلة البرد وكيفية التعامل معها في الشتاء؟',
                'details' => 'الطفل عمره 3 سنوات ويعاني من رشح خفيف بدون كحة.',
                'is_anonymous' => false,
            ]);

        $submitResponse->assertOk()
            ->assertJsonPath('success', true);

        $question = QaQuestion::where('clinic_id', $this->clinic1->id)
            ->where('question', 'ما هي أعراض نزلة البرد وكيفية التعامل معها في الشتاء؟')
            ->firstOrFail();

        $this->assertEquals('pending', $question->status);
        $this->assertFalse((bool) $question->is_published);

        // 2. Foreign Doctor (Dr. Farida from Clinic 2) attempts to reply to Clinic 1's question -> 404
        auth('patient')->forgetUser();
        $crossReply = $this->actingAs($this->doctor2, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic2->id,
                'active_doctor_id' => $this->doctor2->id,
            ])
            ->postJson("/mobile/doctor-admin/qa/{$question->id}/reply", [
                'answer' => 'رد من طبيب عيادة أخرى لا يملك الصلاحية.',
                'publish' => true,
            ]);

        $crossReply->assertStatus(404);
        $question->refresh();
        $this->assertEquals('pending', $question->status);

        // 3. Authorized Doctor (Dr. Yassin from Clinic 1) replies and publishes the question
        $authorizedReply = $this->actingAs($this->doctor1, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic1->id,
                'active_doctor_id' => $this->doctor1->id,
            ])
            ->postJson("/mobile/doctor-admin/qa/{$question->id}/reply", [
                'answer' => 'الإكثار من السوائل الدافئة والراحة ومتابعة درجة الحرارة مرتين يومياً.',
                'publish' => true,
            ]);

        $authorizedReply->assertOk()
            ->assertJsonPath('success', true);

        $question->refresh();
        $this->assertEquals('answered', $question->status);
        $this->assertTrue((bool) $question->is_published);
        $this->assertStringContainsString('الإكثار من السوائل', $question->answer);
    }

    /**
     * 7. Chat Validation: Rejection of empty messages, executable files (.exe/.php), and oversized payloads.
     */
    public function test_s4_7_chat_adversarial_validation_empty_and_executable_files(): void
    {
        Storage::fake('local');

        // 1. Empty message with no attachment
        $emptyResponse = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson('/mobile/telehealth/chat/send', [
                'message' => '',
                'type' => 'text',
            ]);

        $this->assertContains($emptyResponse->status(), [400, 422]);

        // 2. Executable malicious attachment (.php)
        $phpFile = UploadedFile::fake()->create('backdoor.php', 10, 'application/x-php');
        $maliciousResponse = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson('/mobile/telehealth/chat/send', [
                'message' => 'ملف مرفق خطير',
                'type' => 'attachment',
                'attachment' => $phpFile,
            ]);

        $this->assertContains($maliciousResponse->status(), [400, 422]);

        // 3. Executable binary attachment (.exe)
        $exeFile = UploadedFile::fake()->create('trojan.exe', 50, 'application/x-msdownload');
        $exeResponse = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson('/mobile/telehealth/chat/send', [
                'message' => 'برنامج تنفيذي',
                'type' => 'attachment',
                'attachment' => $exeFile,
            ]);

        $this->assertContains($exeResponse->status(), [400, 422]);

        // 4. Oversized attachment (>25MB e.g. 30MB = 30720KB)
        $oversizedFile = UploadedFile::fake()->create('giant_video.mp4', 30720, 'video/mp4');
        $oversizedResponse = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->postJson('/mobile/telehealth/chat/send', [
                'message' => 'فيديو ضخم يتجاوز الحد الأقصى',
                'type' => 'video',
                'attachment' => $oversizedFile,
            ]);

        $this->assertContains($oversizedResponse->status(), [400, 422]);
    }

    /**
     * 8. Empty State: Fresh patient with no previous chat messages visits chat screen.
     */
    public function test_s4_8_chat_empty_state_for_new_patient(): void
    {
        $newPatient = Patient::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'مريض استشارة جديد',
            'phone' => '01077770001',
            'gender' => 'female',
            'birth_date' => '2018-06-20',
            'password' => bcrypt('Password123'),
            'is_active' => true,
        ]);

        $response = $this->actingAs($newPatient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.telehealth.chat'));

        $response->assertOk();
        $response->assertSee('المحادثة الطبية');
        $response->assertSee($this->doctor1->name);
    }

    /**
     * 9. Pre-Call Equipment Check & Audio Consultation Routes.
     */
    public function test_s4_9_pre_call_check_and_audio_consultation_routes(): void
    {
        // 1. Audio Call Screen
        $audioResponse = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.telehealth.audio-call'));

        $audioResponse->assertOk()
            ->assertSee('استشارة صوتية');

        // 2. Pre-Call Equipment Check Screen
        $roomId = 'room_precheck_'.uniqid();
        $checkResponse = $this->actingAs($this->patientA1, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get(route('mobile.telehealth.pre-call-check', ['room_id' => $roomId, 'type' => 'video']));

        $checkResponse->assertOk()
            ->assertSee('فحص تجهيزات الاتصال')
            ->assertSee($roomId);
    }
}
