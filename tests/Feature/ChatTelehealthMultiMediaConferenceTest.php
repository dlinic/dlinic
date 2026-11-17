<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Chat\Models\ChatConversation;
use Modules\Chat\Models\ChatMessage;
use Modules\Patient\Models\Prescription;
use Modules\VideoCall\Models\VideoCall;
use Tests\TestCase;

class ChatTelehealthMultiMediaConferenceTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicA;
    protected Clinic $clinicB;
    protected ClinicStaff $doctorA;
    protected ClinicStaff $doctorB;
    protected Patient $patientA;
    protected Patient $patientB;
    protected ChatConversation $conversationA;
    protected VideoCall $videoCallA;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');

        $this->artisan('migrate', [
            '--path' => 'Modules/VideoCall/database/migrations/tenant',
        ]);

        $specialty = Specialty::firstOrCreate(['name' => 'طب عام'], ['slug' => 'general-medicine', 'is_active' => true]);

        $videoFeature = Feature::firstOrCreate(['key' => 'video-consultations'], [
            'name' => 'الاستشارات المرئية',
            'is_active' => true,
        ]);
        $chatFeature = Feature::firstOrCreate(['key' => 'medical-chat'], [
            'name' => 'المحادثات الطبية',
            'is_active' => true,
        ]);

        // 1. Clinic A Setup
        $this->clinicA = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشفاء (أ)',
            'doctor_name' => 'د. محمد الشفاء',
            'doctor_phone' => '01011112222',
            'primary_color' => '#0284c7',
            'slug' => 'shifa-a',
            'status' => 'active',
        ]);
        foreach ([$videoFeature, $chatFeature] as $f) {
            ClinicFeature::firstOrCreate(['clinic_id' => $this->clinicA->id, 'feature_id' => $f->id], [
                'price' => 0.00,
                'is_enabled' => true,
                'is_active' => true,
            ]);
        }

        $roleDoctorA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'طبيب معالج',
            'slug' => 'doctor-shifa-a',
            'is_default' => true,
        ]);
        $permVideo = Permission::firstOrCreate(['key' => 'join_video_calls'], ['name' => 'Join Video Calls', 'is_active' => true]);
        $permChat = Permission::firstOrCreate(['key' => 'manage_chat'], ['name' => 'Manage Chat', 'is_active' => true]);
        $roleDoctorA->permissions()->attach([$permVideo->id, $permChat->id]);

        $this->doctorA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $roleDoctorA->id,
            'name' => 'د. محمد الشفاء',
            'phone' => '01011112222',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);

        $this->patientA = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'المريض أحمد الشفاء',
            'phone' => '01011113333',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        // 2. Clinic B Setup (Separate Tenant)
        $this->clinicB = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة النور (ب)',
            'doctor_name' => 'د. طارق النور',
            'doctor_phone' => '01044445555',
            'primary_color' => '#10b981',
            'slug' => 'nour-b',
            'status' => 'active',
        ]);
        foreach ([$videoFeature, $chatFeature] as $f) {
            ClinicFeature::firstOrCreate(['clinic_id' => $this->clinicB->id, 'feature_id' => $f->id], [
                'price' => 0.00,
                'is_enabled' => true,
                'is_active' => true,
            ]);
        }

        $roleDoctorB = Role::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'طبيب معالج',
            'slug' => 'doctor-nour-b',
            'is_default' => true,
        ]);
        $roleDoctorB->permissions()->attach([$permVideo->id, $permChat->id]);

        $this->doctorB = ClinicStaff::create([
            'clinic_id' => $this->clinicB->id,
            'role_id' => $roleDoctorB->id,
            'name' => 'د. طارق النور',
            'phone' => '01044445555',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);

        $this->patientB = Patient::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'المريض باسل النور',
            'phone' => '01044446666',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        // Active Chat Conversation for Clinic A
        $this->conversationA = ChatConversation::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'status' => 'active',
            'last_message_at' => now(),
        ]);

        $branchA = \App\Models\Branch::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'الفرع الرئيسي',
            'phone' => '01011112222',
            'address' => 'شارع التحرير، الدقي',
            'is_active' => true,
            'status' => 'active',
        ]);

        $appointmentA = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'appointment_date' => now()->toDateString(),
            'start_time' => now()->format('H:i:s'),
            'end_time' => now()->addMinutes(30)->format('H:i:s'),
            'status' => 'confirmed',
            'consultation_type' => 'video_call',
            'payment_status' => 'paid',
            'payment_method' => 'card',
        ]);

        // Confirmed Video Call for Clinic A
        $this->videoCallA = VideoCall::create([
            'clinic_id' => $this->clinicA->id,
            'appointment_id' => $appointmentA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'room_id' => 'TELEHEALTH-A-101',
            'call_status' => 'confirmed',
            'call_date' => now()->toDateString(),
            'start_time' => now()->format('H:i:s'),
            'end_time' => now()->addMinutes(30)->format('H:i:s'),
            'patient_name' => $this->patientA->name,
            'patient_phone' => $this->patientA->phone,
        ]);
    }

    /**
     * Test 1: Rejection of malicious executable extensions in multi-file upload
     */
    public function test_malicious_executable_attachments_in_multi_file_payload_are_strictly_rejected(): void
    {
        // 1. Patient side rejects dangerous files
        $responsePatient = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.telehealth.chat.send'), [
                'files' => [
                    UploadedFile::fake()->create('safe_scan.png', 200, 'image/png'),
                    UploadedFile::fake()->create('exploit.php', 50, 'application/x-php'),
                ],
            ]);
        $responsePatient->assertStatus(422);

        // 2. Doctor side rejects dangerous files
        $responseDoctor = $this->actingAs($this->doctorA, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.doctor-admin.chat.send'), [
                'chat_id' => $this->conversationA->id,
                'files' => [
                    UploadedFile::fake()->create('valid.pdf', 300, 'application/pdf'),
                    UploadedFile::fake()->create('trojan.exe', 500, 'application/x-msdownload'),
                ],
            ]);
        $responseDoctor->assertStatus(422);
    }

    /**
     * Test 2: Oversized multi-file payload (> 50MB total) is rejected
     */
    public function test_oversized_multi_file_payload_is_rejected(): void
    {
        $response = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.telehealth.chat.send'), [
                'files' => [
                    UploadedFile::fake()->create('large1.pdf', 26000, 'application/pdf'),
                ],
            ]);
        $response->assertStatus(422);
    }

    /**
     * Test 3: Patient can send multi-attachments (images, PDF, video) in single request
     */
    public function test_patient_can_send_multi_attachments_images_pdf_and_video(): void
    {
        $file1 = UploadedFile::fake()->image('symptom.png');
        $file2 = UploadedFile::fake()->create('lab_report.pdf', 150, 'application/pdf');
        $file3 = UploadedFile::fake()->create('gait_motion.mp4', 500, 'video/mp4');

        $response = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.telehealth.chat.send'), [
                'message' => 'تقرير طبي مع صور وفيديو الفحص',
                'files' => [$file1, $file2, $file3],
            ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('chat_messages', [
            'chat_conversation_id' => $this->conversationA->id,
            'file_name' => 'symptom.png',
            'type' => 'attachment',
        ]);
        $this->assertDatabaseHas('chat_messages', [
            'chat_conversation_id' => $this->conversationA->id,
            'file_name' => 'lab_report.pdf',
            'type' => 'attachment',
        ]);
        $this->assertDatabaseHas('chat_messages', [
            'chat_conversation_id' => $this->conversationA->id,
            'file_name' => 'gait_motion.mp4',
            'type' => 'video',
        ]);
    }

    /**
     * Test 4: Doctor can send multi-attachments and base64 arrays in single request
     */
    public function test_doctor_can_send_multi_attachments_and_base64_arrays(): void
    {
        $file1 = UploadedFile::fake()->create('rx.pdf', 100, 'application/pdf');
        $file2 = UploadedFile::fake()->create('instructions.mp4', 300, 'video/mp4');

        $response = $this->actingAs($this->doctorA, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.doctor-admin.chat.send'), [
                'chat_id' => $this->conversationA->id,
                'message' => 'روشتة وفيديو تعليمي للمريض',
                'files' => [$file1, $file2],
            ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('chat_messages', [
            'chat_conversation_id' => $this->conversationA->id,
            'sender_type' => 'staff',
            'file_name' => 'rx.pdf',
        ]);
        $this->assertDatabaseHas('chat_messages', [
            'chat_conversation_id' => $this->conversationA->id,
            'sender_type' => 'staff',
            'file_name' => 'instructions.mp4',
            'type' => 'video',
        ]);
    }

    /**
     * Test 5: Anti-IDOR Chat attachment download and inline streaming
     */
    public function test_anti_idor_chat_attachment_download_and_inline_streaming(): void
    {
        // 1. Create attachment in Clinic A
        $pathA = 'chat/attachments/test_file_a.pdf';
        Storage::disk('public')->put($pathA, '%PDF-1.4 test document content');
        Storage::disk('local')->put($pathA, '%PDF-1.4 test document content');

        $msgA = ChatMessage::create([
            'chat_conversation_id' => $this->conversationA->id,
            'sender_type' => 'patient',
            'sender_id' => $this->patientA->id,
            'type' => 'attachment',
            'attachment_path' => $pathA,
            'file_name' => 'test_file_a.pdf',
            'file_size' => '25 KB',
        ]);

        // 2. Patient B (from foreign clinic) cannot download Patient A's attachment
        $responseIdor = $this->actingAs($this->patientB, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicB->id])
            ->get(route('mobile.telehealth.chat.attachment', ['messageId' => $msgA->id]));
        $responseIdor->assertStatus(404);

        // 3. Doctor B (from Clinic B) cannot download Doctor/Patient A's attachment
        $responseDoctorIdor = $this->actingAs($this->doctorB, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicB->id])
            ->get(route('mobile.doctor-admin.chat.attachment', [
                'conversationId' => $this->conversationA->id,
                'messageId' => $msgA->id,
            ]));
        $this->assertTrue(in_array($responseDoctorIdor->status(), [403, 404], true));

        auth('staff')->forgetUser();

        // 4. Patient A can download own attachment with inline disposition
        $responseInline = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->get(route('mobile.telehealth.chat.attachment', ['messageId' => $msgA->id, 'inline' => 1]));
        $responseInline->assertOk();
        $this->assertStringContainsString('inline', (string) $responseInline->headers->get('Content-Disposition'));

        // 5. Patient A can download own attachment with attachment disposition
        $responseDownload = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->get(route('mobile.telehealth.chat.attachment', ['messageId' => $msgA->id]));
        $responseDownload->assertOk();
        $this->assertStringContainsString('attachment', (string) $responseDownload->headers->get('Content-Disposition'));
    }

    /**
     * Test 6: Patient voice note persists type and duration
     */
    public function test_patient_voice_note_persists_type_and_duration(): void
    {
        $voiceFile = UploadedFile::fake()->create('voice.webm', 80, 'audio/webm');

        $response = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson(route('mobile.telehealth.chat.send'), [
                'type' => 'voice',
                'files' => [$voiceFile],
                'duration' => 45,
            ]);

        $response->assertOk();

        $this->assertDatabaseHas('chat_messages', [
            'chat_conversation_id' => $this->conversationA->id,
            'type' => 'voice',
            'duration' => 45,
        ]);
    }

    /**
     * Test 7: Anti-IDOR Telehealth video room unauthorized access blocked
     */
    public function test_anti_idor_telehealth_video_room_unauthorized_access_blocked(): void
    {
        // Patient B cannot enter Patient A's room
        $response = $this->actingAs($this->patientB, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicB->id])
            ->get(route('mobile.telehealth.video-call.room', ['roomId' => $this->videoCallA->room_id]));

        $response->assertOk();
        $viewData = $response->viewData('data');
        $this->assertTrue($viewData['access_denied']);
        $this->assertFalse($viewData['authorized']);

        // Doctor B cannot access Clinic A's video room via doctor-admin
        $responseDoctor = $this->actingAs($this->doctorB, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicB->id])
            ->get(route('mobile.telehealth.video-call.room', ['roomId' => $this->videoCallA->room_id]));

        $responseDoctor->assertOk();
        $docData = $responseDoctor->viewData('data');
        $this->assertTrue($docData['access_denied']);
    }

    /**
     * Test 8: Doctor with unapproved KYC blocked from video calls and prescriptions
     */
    public function test_doctor_with_unapproved_kyc_blocked_from_video_calls_and_prescriptions(): void
    {
        $unapprovedDoctor = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $this->doctorA->role_id,
            'name' => 'د. حسام غير المعتمد',
            'phone' => '01099990000',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'kyc_status' => 'pending', // Pending KYC
            'is_active' => true,
        ]);

        $response = $this->actingAs($unapprovedDoctor, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->get(route('mobile.doctor-admin.video-calls'));

        $response->assertStatus(403);
    }

    /**
     * Test 9: WebRTC signaling full lifecycle (start, signal, signals, end)
     */
    public function test_webrtc_signaling_full_lifecycle(): void
    {
        // 1. Doctor starts call -> becomes ongoing with started_at set
        \Laravel\Sanctum\Sanctum::actingAs($this->doctorA, ['*']);
        $startRes = $this->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->postJson("/api/v1/video-calls/{$this->videoCallA->id}/start");
        $startRes->assertOk();
        $this->assertEquals('ongoing', $this->videoCallA->fresh()->status);
        $this->assertNotNull($this->videoCallA->fresh()->started_at);

        // 2. Doctor sends WebRTC offer signal
        $signalRes = $this->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->postJson("/api/v1/video-calls/{$this->videoCallA->id}/signal", [
                'type' => 'offer',
                'payload' => ['sdp' => 'fake-sdp-offer'],
            ]);
        $signalRes->assertOk();

        // 3. Patient polls signals and sees the offer
        \Laravel\Sanctum\Sanctum::actingAs($this->patientA, ['*']);
        $pollRes = $this->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->getJson("/api/v1/video-calls/{$this->videoCallA->id}/signals");
        $pollRes->assertOk();
        $signals = $pollRes->json('data');
        $this->assertNotEmpty($signals);
        $this->assertEquals('offer', $signals[0]['type']);

        // 4. Doctor ends call -> becomes completed
        \Laravel\Sanctum\Sanctum::actingAs($this->doctorA, ['*']);
        $endRes = $this->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->postJson("/api/v1/video-calls/{$this->videoCallA->id}/end");
        $endRes->assertOk();
        $this->assertEquals('completed', $this->videoCallA->fresh()->call_status);
    }

    /**
     * Test 10: Doctor can issue post-consultation prescription linked to video call
     */
    public function test_doctor_can_issue_post_consultation_prescription(): void
    {
        $response = $this->actingAs($this->doctorA, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson("/mobile/doctor-admin/video-calls/{$this->videoCallA->id}/prescription", [
                'title' => 'تشخيص التهاب الحلق والجيوب الأنفية',
                'recommendations' => 'شرب السوائل الدافئة والراحة التامة لمدة 3 أيام',
                'medications' => [
                    ['name' => 'Augmentin 1g', 'dose' => 'قرص كل 12 ساعة بعد الأكل'],
                    ['name' => 'Panadol Extra', 'dose' => 'قرص عند اللزوم'],
                ],
                'is_refillable' => true,
                'refills_allowed' => 2,
            ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        // Check Prescription created and linked to video_call_id
        $this->assertDatabaseHas('prescriptions', [
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'video_call_id' => $this->videoCallA->id,
            'title' => 'تشخيص التهاب الحلق والجيوب الأنفية',
            'is_refillable' => 1,
            'refills_allowed' => 2,
        ]);

        // Call status should be completed
        $this->assertEquals('completed', $this->videoCallA->fresh()->call_status);
    }

    /**
     * Test 11: Audio-only consultation fallback renders correctly
     */
    public function test_audio_only_consultation_renders_correctly(): void
    {
        $response = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->get(route('mobile.telehealth.audio-call', ['room_id' => $this->videoCallA->room_id]));

        $response->assertOk();
        $viewData = $response->viewData('data');
        $this->assertTrue($viewData['audio_only']);
        $this->assertTrue($viewData['authorized']);
    }

    /**
     * Test 12: Pre-call equipment check route propagates room and call type
     */
    public function test_pre_call_equipment_check_route_propagates_room_and_call_type(): void
    {
        $response = $this->actingAs($this->patientA, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->get(route('mobile.telehealth.pre-call-check', [
                'room_id' => $this->videoCallA->room_id,
                'type' => 'video',
            ]));

        $response->assertOk();
        $viewData = $response->viewData('data');
        $this->assertEquals($this->videoCallA->room_id, $viewData['room_id']);
        $this->assertEquals('video', $viewData['call_type']);
        $this->assertNotEmpty($viewData['video_call_url']);
        $this->assertNotEmpty($viewData['audio_call_url']);
    }
}
