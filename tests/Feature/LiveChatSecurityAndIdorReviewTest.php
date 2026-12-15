<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LiveChatSecurityAndIdorReviewTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicA;

    protected Clinic $clinicB;

    protected ClinicStaff $doctorA;

    protected ClinicStaff $doctorB;

    protected ClinicStaff $staffWithChatA;

    protected ClinicStaff $staffWithoutChatA;

    protected Patient $patientA1;

    protected Patient $patientA2;

    protected Patient $patientB1;

    protected ChatConversation $conversationA1;

    protected ChatConversation $conversationA2;

    protected ChatConversation $conversationB1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => 'database/migrations/tenant',
            '--force' => true,
        ]);

        Storage::fake('local');
        Storage::fake('public');

        $specialty = Specialty::firstOrCreate(
            ['name' => 'طب الأطفال'],
            ['slug' => 'pediatrics']
        );

        // Clinic A
        $this->clinicA = Clinic::create([
            'name' => 'عيادة الأمل للأطفال',
            'doctor_name' => 'د. سارة محمود',
            'doctor_phone' => '01019998888',
            'primary_color' => '#0284c7',
            'specialty_id' => $specialty->id,
            'status' => 'active',
        ]);

        // Clinic B (Tenant Isolation)
        $this->clinicB = Clinic::create([
            'name' => 'عيادة السلام التخصصية',
            'doctor_name' => 'د. أحمد فتحي',
            'doctor_phone' => '01029997777',
            'primary_color' => '#10b981',
            'specialty_id' => $specialty->id,
            'status' => 'active',
        ]);

        $feature = Feature::firstOrCreate(
            ['key' => 'video-consultations'],
            ['name' => 'الاستشارات المرئية والشات', 'is_active' => true]
        );
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinicA->id, 'feature_id' => $feature->id],
            ['is_enabled' => true, 'price' => 0.00]
        );
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinicB->id, 'feature_id' => $feature->id],
            ['is_enabled' => true, 'price' => 0.00]
        );
        // Patient chat is gated by the medical-chat feature.
        $chatFeature = Feature::firstOrCreate(['key' => 'medical-chat'], ['name' => 'المحادثة الطبية', 'is_active' => true]);
        foreach ([$this->clinicA, $this->clinicB] as $chatClinic) {
            ClinicFeature::updateOrCreate(['clinic_id' => $chatClinic->id, 'feature_id' => $chatFeature->id], ['is_enabled' => true, 'price' => 0.00]);
        }

        // Role Doctor A
        $roleDoctorA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'طبيب',
            'slug' => 'doctor-a',
            'is_system' => true,
        ]);
        $this->doctorA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $roleDoctorA->id,
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'name' => 'د. سارة محمود',
            'email' => 'dr_sara@clinic-a.test',
            'phone' => '01019998888',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        // Role Doctor B
        $roleDoctorB = Role::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'طبيب',
            'slug' => 'doctor-b',
            'is_system' => true,
        ]);
        $this->doctorB = ClinicStaff::create([
            'clinic_id' => $this->clinicB->id,
            'role_id' => $roleDoctorB->id,
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'name' => 'د. أحمد فتحي',
            'email' => 'dr_ahmed@clinic-b.test',
            'phone' => '01029997777',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        // Permission manage_chat
        $permChat = Permission::firstOrCreate([
            'key' => 'manage_chat',
            'name' => 'إدارة الشات الطبي',
            'is_active' => true,
        ]);

        // Staff With Chat A
        $roleStaffWithChat = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'مساعد طبي شات',
            'is_system' => false,
        ]);
        $roleStaffWithChat->permissions()->attach($permChat->id);

        $this->staffWithChatA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $roleStaffWithChat->id,
            'staff_type' => 'nurse',
            'name' => 'ممرضة شات',
            'email' => 'nurse_chat@clinic-a.test',
            'phone' => '01021112222',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        // Staff Without Chat A
        $roleStaffWithoutChat = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'موظف استقبال عادي',
            'is_system' => false,
        ]);
        $this->staffWithoutChatA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $roleStaffWithoutChat->id,
            'staff_type' => 'secretary',
            'name' => 'استقبال عادي',
            'email' => 'reception@clinic-a.test',
            'phone' => '01023334444',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        // Patients
        $this->patientA1 = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'مريم حسن',
            'phone' => '01031111111',
            'is_active' => true,
        ]);

        $this->patientA2 = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'طارق كمال',
            'phone' => '01032222222',
            'is_active' => true,
        ]);

        $this->patientB1 = Patient::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'سامي علي',
            'phone' => '01033333333',
            'is_active' => true,
        ]);

        // Conversations
        $this->conversationA1 = ChatConversation::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA1->id,
            'clinic_staff_id' => $this->doctorA->id,
            'status' => 'open',
            'last_message_at' => now(),
        ]);

        $this->conversationA2 = ChatConversation::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA2->id,
            'clinic_staff_id' => $this->doctorA->id,
            'status' => 'open',
            'last_message_at' => now(),
        ]);

        $this->conversationB1 = ChatConversation::create([
            'clinic_id' => $this->clinicB->id,
            'patient_id' => $this->patientB1->id,
            'clinic_staff_id' => $this->doctorB->id,
            'status' => 'open',
            'last_message_at' => now(),
        ]);
    }

    /**
     * Test 1: Patient A1 cannot view Patient A2's messages via API (IDOR rejection).
     */
    public function test_patient_cannot_view_another_patient_messages_via_api(): void
    {
        $token = $this->patientA1->createToken('patient-token', ['clinic_id:'.$this->clinicA->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->getJson("/api/v1/chat/conversations/{$this->conversationA2->id}/messages");

        $response->assertStatus(403);
        $response->assertJsonPath('success', false);
    }

    /**
     * Test 2: Patient A1 cannot send a message in Patient A2's conversation (IDOR rejection).
     */
    public function test_patient_cannot_send_message_in_another_patient_conversation(): void
    {
        $token = $this->patientA1->createToken('patient-token', ['clinic_id:'.$this->clinicA->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversationA2->id}/messages", [
                'message' => 'محاولة اختراق محادثة مريض آخر',
                'type' => 'text',
            ]);

        $response->assertStatus(403);
        $response->assertJsonPath('success', false);
        $this->assertEncryptedRow(\Modules\Chat\Models\ChatMessage::class, [
            'chat_conversation_id' => $this->conversationA2->id
        ], 'message', 'محاولة اختراق محادثة مريض آخر', false);
    }

    /**
     * Test 3: Patient A1 cannot download Patient A2's attachment via API.
     */
    public function test_patient_cannot_download_another_patient_attachment_via_api(): void
    {
        Storage::disk('local')->put('chat/attachments/secret_report_a2.pdf', 'CONFIDENTIAL-REPORT-A2');

        $message = ChatMessage::create([
            'chat_conversation_id' => $this->conversationA2->id,
            'sender_type' => 'patient',
            'sender_id' => $this->patientA2->id,
            'type' => 'attachment',
            'attachment_path' => 'chat/attachments/secret_report_a2.pdf',
            'file_name' => 'secret_report_a2.pdf',
            'file_size' => '15 KB',
            'is_read' => false,
        ]);

        $token = $this->patientA1->createToken('patient-token', ['clinic_id:'.$this->clinicA->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->get("/api/v1/chat/conversations/{$this->conversationA2->id}/messages/{$message->id}/attachment");

        $response->assertStatus(403);
    }

    /**
     * Test 4: Patient A1 cannot download Patient A2's attachment via Telehealth mobile endpoint.
     */
    public function test_patient_cannot_download_another_patient_attachment_via_mobile_endpoint(): void
    {
        Storage::disk('local')->put('chat/attachments/secret_lab_a2.pdf', 'CONFIDENTIAL-LAB-A2');

        $message = ChatMessage::create([
            'chat_conversation_id' => $this->conversationA2->id,
            'sender_type' => 'patient',
            'sender_id' => $this->patientA2->id,
            'type' => 'attachment',
            'attachment_path' => 'chat/attachments/secret_lab_a2.pdf',
            'file_name' => 'secret_lab_a2.pdf',
            'file_size' => '12 KB',
            'is_read' => false,
        ]);

        $token = $this->patientA1->createToken('patient-token', ['clinic:'.$this->clinicA->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->get("/mobile/telehealth/chat/attachments/{$message->id}?clinic_id={$this->clinicA->id}");

        $response->assertStatus(404);
    }

    /**
     * Test 5: Staff without manage_chat permission cannot access Doctor Admin chat inbox.
     */
    public function test_staff_without_manage_chat_cannot_access_chat_inbox(): void
    {
        $response = $this->actingAs($this->staffWithoutChatA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_staff_id' => $this->staffWithoutChatA->id,
            ])
            ->get('/mobile/doctor-admin/chat-inbox');

        $response->assertStatus(403);
    }

    /**
     * Test 6: Staff without manage_chat permission cannot fetch conversation messages.
     */
    public function test_staff_without_manage_chat_cannot_fetch_messages(): void
    {
        $response = $this->actingAs($this->staffWithoutChatA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_staff_id' => $this->staffWithoutChatA->id,
            ])
            ->getJson("/mobile/doctor-admin/chat/conversations/{$this->conversationA1->id}");

        $response->assertStatus(403);
    }

    /**
     * Test 7: Staff without manage_chat permission cannot send messages in Doctor Admin.
     */
    public function test_staff_without_manage_chat_cannot_send_messages(): void
    {
        $response = $this->actingAs($this->staffWithoutChatA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_staff_id' => $this->staffWithoutChatA->id,
            ])
            ->postJson('/mobile/doctor-admin/chat/send', [
                'chat_id' => $this->conversationA1->id,
                'message' => 'محاولة إرسال غير مصرح بها من موظف استقبال',
            ]);

        $response->assertStatus(403);
        $this->assertEncryptedRow(\Modules\Chat\Models\ChatMessage::class, [
            'chat_conversation_id' => $this->conversationA1->id
        ], 'message', 'محاولة إرسال غير مصرح بها من موظف استقبال', false);
    }

    /**
     * Test 8: Staff without manage_chat permission cannot list API conversations.
     */
    public function test_staff_without_manage_chat_cannot_list_api_conversations(): void
    {
        $token = $this->staffWithoutChatA->createToken('staff-token', ['clinic_id:'.$this->clinicA->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->getJson('/api/v1/chat/conversations');

        $response->assertStatus(403);
        $response->assertJsonPath('success', false);
    }

    /**
     * Test 9: Cross-clinic tenant isolation - Doctor A cannot access Clinic B's conversations.
     */
    public function test_cross_clinic_tenant_isolation_doctor_a_cannot_access_clinic_b_conversation(): void
    {
        $response = $this->actingAs($this->doctorA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_doctor_id' => $this->doctorA->id,
            ])
            ->getJson("/mobile/doctor-admin/chat/conversations/{$this->conversationB1->id}");

        // Must fail with 404/403 (scoped to Clinic A)
        $this->assertTrue(in_array($response->status(), [403, 404], true));
    }

    /**
     * Test 10: Cross-conversation message attachment mismatch is rejected with 404.
     */
    public function test_cross_conversation_attachment_mismatch_is_rejected(): void
    {
        Storage::disk('public')->put('chat/attachments/conv2_file.pdf', 'CONV2-CONTENT');

        $messageInConv2 = ChatMessage::create([
            'chat_conversation_id' => $this->conversationA2->id,
            'sender_type' => 'staff',
            'sender_id' => $this->doctorA->id,
            'type' => 'attachment',
            'attachment_path' => 'chat/attachments/conv2_file.pdf',
            'file_name' => 'conv2_file.pdf',
            'file_size' => '20 KB',
            'is_read' => true,
        ]);

        // Doctor requests attachment using Conversation A1, but providing message ID from Conversation A2
        $response = $this->actingAs($this->doctorA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_doctor_id' => $this->doctorA->id,
            ])
            ->get("/mobile/doctor-admin/chat/conversations/{$this->conversationA1->id}/attachments/{$messageInConv2->id}");

        $response->assertStatus(404);
    }

    /**
     * Test 11: Malicious file extension in Base64 JSON upload is rejected with 422.
     */
    public function test_malicious_file_extension_in_base64_upload_is_rejected(): void
    {
        $token = $this->patientA1->createToken('mobile-token', ['clinic:'.$this->clinicA->id])->plainTextToken;

        $maliciousPayload = 'data:application/x-php;base64,'.base64_encode('<?php echo "evil"; ?>');

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/mobile/telehealth/chat/send', [
                'clinic_id' => $this->clinicA->id,
                'type' => 'attachment',
                'attachment_data' => $maliciousPayload,
                'attachment_name' => 'shell.php',
            ]);

        $response->assertStatus(422);
        $response->assertJsonPath('success', false);
        $response->assertJsonPath('message', 'صيغة الملف المرفق غير مدعومة.');
    }

    /**
     * Test 12: Unauthenticated user cannot download medical attachment.
     */
    public function test_unauthenticated_user_cannot_download_medical_attachment(): void
    {
        Storage::disk('local')->put('chat/attachments/guest_test.pdf', 'GUEST-TEST-CONTENT');

        $message = ChatMessage::create([
            'chat_conversation_id' => $this->conversationA1->id,
            'sender_type' => 'patient',
            'sender_id' => $this->patientA1->id,
            'type' => 'attachment',
            'attachment_path' => 'chat/attachments/guest_test.pdf',
            'file_name' => 'guest_test.pdf',
            'file_size' => '10 KB',
            'is_read' => true,
        ]);

        $response = $this->get("/mobile/telehealth/chat/attachments/{$message->id}?clinic_id={$this->clinicA->id}");

        $response->assertRedirect(route('mobile.login', [
            'return_to' => url("/mobile/telehealth/chat/attachments/{$message->id}?clinic_id={$this->clinicA->id}"),
        ]));
    }
}
