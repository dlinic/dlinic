<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\ChatConversation;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Service;
use App\Models\Specialty;
use App\Services\Mobile\DoctorAdminHubService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DoctorAdminOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicA;

    protected Clinic $clinicB;

    protected ClinicStaff $doctorA;

    protected ClinicStaff $doctorB;

    protected Patient $patientA;

    protected Branch $branchA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => 'Modules/Clinic/database/migrations/tenant/2026_10_29_000002_create_clinic_store_tables.php',
        ]);

        $specialty = Specialty::create([
            'name' => 'طب الأطفال',
            'is_active' => true,
        ]);

        $this->clinicA = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'مجمع الأمل الطبي للأطفال',
            'doctor_name' => 'د. سارة أحمد حسن',
            'doctor_phone' => '01000000001',
            'primary_color' => '#0284c7',
            'slug' => 'hope-clinic',
            'status' => 'active',
        ]);

        $this->clinicB = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشفاء التخصصية',
            'doctor_name' => 'د. أحمد محمود',
            'doctor_phone' => '01000000002',
            'primary_color' => '#10b981',
            'slug' => 'shifa-clinic',
            'status' => 'active',
        ]);

        // The doctor-panel store screens need the clinic's store feature.
        $storeFeature = \App\Models\Feature::firstOrCreate(['key' => 'clinic-store'], [
            'name' => 'متجر العيادة',
            'price' => 0,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);
        \App\Models\ClinicFeature::create([
            'clinic_id' => $this->clinicA->id,
            'feature_id' => $storeFeature->id,
            'price' => 0,
            'is_enabled' => true,
            'is_active' => true,
        ]);

        $this->branchA = Branch::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'الفرع الرئيسي',
            'phone' => '01000000003',
            'address' => 'القاهرة، المعادي',
            'is_active' => true,
        ]);

        $roleA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'طبيب مالك',
            'is_default' => true,
        ]);

        $roleB = Role::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'طبيب مالك',
            'is_default' => true,
        ]);

        $this->doctorA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $roleA->id,
            'name' => 'د. سارة أحمد حسن',
            'email' => 'sara@example.com',
            'phone' => '01000000001',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'status' => 'active',
        ]);
        $this->doctorA->branches()->sync([$this->branchA->id]);

        $this->doctorB = ClinicStaff::create([
            'clinic_id' => $this->clinicB->id,
            'role_id' => $roleB->id,
            'name' => 'د. أحمد محمود',
            'email' => 'ahmed@example.com',
            'phone' => '01000000002',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'status' => 'active',
        ]);

        $this->patientA = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'علي محمود',
            'phone' => '01200000001',
            'password' => bcrypt('password123'),
        ]);
    }

    public function test_doctor_sends_chat_message_and_persists_with_staff_sender_type(): void
    {
        $conversation = ChatConversation::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
        ]);
        $service = Service::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'title' => 'كشف متابعة',
            'price' => 300,
            'is_active' => true,
        ]);
        \App\Models\Appointment::factory()->create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $service->id,
            'appointment_date' => today()->toDateString(),
            'status' => 'confirmed',
        ]);

        $response = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->postJson(route('mobile.doctor-admin.chat.send'), [
                'chat_id' => $conversation->id,
                'message' => 'مرحباً، نتيجة الفحص مطمئنة والجرعة مناسبة تماماً.',
            ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('chat_messages', [
            'sender_type' => 'staff',
            'message' => 'مرحباً، نتيجة الفحص مطمئنة والجرعة مناسبة تماماً.',
        ]);
    }

    public function test_non_existent_store_order_status_update_returns_404_json(): void
    {
        $response = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->postJson(route('mobile.doctor-admin.store-orders.status', 'ORD-NON-EXISTING-999'), [
                'status' => 'delivered',
            ]);

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'error_code' => 404,
            ]);
    }

    public function test_non_existent_qa_reply_returns_404_json(): void
    {
        $response = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->postJson(route('mobile.doctor-admin.qa.reply', 'QA-NON-EXISTING-999'), [
                'answer' => 'الرد الطبي التخصصي',
            ]);

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'error_code' => 404,
            ]);
    }

    public function test_doctor_settings_enforces_allowlist_and_filters_unauthorized_keys(): void
    {
        $hubService = app(DoctorAdminHubService::class);

        $response = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->post(route('mobile.doctor-admin.settings.update'), [
                'slot_duration' => 20,
                'instant_booking' => '1',
                'live_status' => 'busy',
                'unauthorized_backdoor_field' => 'should_be_stripped',
            ]);

        $response->assertRedirect();

        $settings = $hubService->getSettingsData();

        $this->assertEquals(20, $settings['slot_duration']);
        $this->assertTrue($settings['instant_booking']);
        $this->assertEquals('busy', $settings['live_status']);
        $this->assertArrayNotHasKey('unauthorized_backdoor_field', $settings);
    }

    public function test_doctor_cannot_update_delete_or_toggle_service_of_another_clinic(): void
    {
        $serviceB = Service::create([
            'clinic_id' => $this->clinicB->id,
            'title' => 'خدمة عيادة الشفاء الخاصة',
            'price' => 500,
            'is_active' => true,
        ]);

        // Attempting to update another clinic's service must return 404
        $updateResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->put(route('mobile.doctor-admin.services.update', $serviceB->id), [
                'title' => 'محاولة تعديل غير مصرح بها',
                'price' => 10,
            ]);

        $updateResponse->assertNotFound();

        // Attempting to delete another clinic's service must return 404
        $deleteResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->delete(route('mobile.doctor-admin.services.delete', $serviceB->id));

        $deleteResponse->assertNotFound();

        // Attempting to toggle status of another clinic's service must return 404
        $toggleResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->patch(route('mobile.doctor-admin.services.toggle-status', $serviceB->id));

        $toggleResponse->assertNotFound();

        // Verify service in Clinic B remains untouched
        $this->assertDatabaseHas('services', [
            'id' => $serviceB->id,
            'clinic_id' => $this->clinicB->id,
            'title' => 'خدمة عيادة الشفاء الخاصة',
            'price' => 500,
        ]);
    }

    public function test_doctor_can_manage_own_clinic_services(): void
    {
        $serviceA = Service::create([
            'clinic_id' => $this->clinicA->id,
            'title' => 'كشف أطفال عام',
            'price' => 300,
            'is_active' => true,
        ]);

        $updateResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->put(route('mobile.doctor-admin.services.update', $serviceA->id), [
                'title' => 'كشف أطفال استشاري',
                'price' => 450,
            ]);

        $updateResponse->assertRedirect(route('mobile.doctor-admin.services-pricing'));

        $this->assertDatabaseHas('services', [
            'id' => $serviceA->id,
            'clinic_id' => $this->clinicA->id,
            'title' => 'كشف أطفال استشاري',
            'price' => 450,
        ]);
    }

    public function test_broadcast_reporting_honesty(): void
    {
        $broadcastResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->postJson(route('mobile.doctor-admin.broadcast.send'), [
                'title' => 'حملة التطعيمات الموسمية',
                'message' => 'تتوفر الآن تطعيمات الإنفلونزا بمقر العيادة.',
                'target_audience' => 'infants',
            ]);

        $broadcastResponse->assertOk()
            ->assertJsonStructure([
                'success',
                'message',
                'sent',
                'failed',
                'total',
                'dispatched_count',
                'failed_count',
            ]);
    }

    public function test_store_product_creation_and_visibility_toggle(): void
    {
        $createResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->postJson(route('mobile.doctor-admin.store-products.store'), [
                'name' => 'جهاز قياس ضغط الدم للأطفال',
                'category' => 'أجهزة قياس الحرارة',
                'price' => '850',
                'stock' => 15,
            ]);

        $createResponse->assertOk()
            ->assertJson([
                'success' => true,
            ]);

        $toggleResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->postJson(route('mobile.doctor-admin.store-products.toggle'), [
                // The created product's real id: MySQL ids keep counting across tests.
                'id' => $createResponse->json('product.id'),
            ]);

        $toggleResponse->assertOk()
            ->assertJsonStructure([
                'success',
                'message',
                'is_visible',
            ]);
    }

    public function test_store_order_status_progression(): void
    {
        $order = \Modules\Clinic\Models\StoreOrder::create([
            'clinic_id' => $this->clinicA->id,
            'order_number' => 'ORD-9480',
            'customer_name' => 'أحمد محمود سالم',
            'customer_phone' => '01000000001',
            'delivery_address' => 'القاهرة',
            'subtotal' => 500,
            'shipping' => 50,
            'total' => 550,
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'status' => 'preparing',
        ]);

        $statusResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->postJson(route('mobile.doctor-admin.store-orders.status', 'ORD-9480'), [
                'status' => 'shipping',
            ]);

        $statusResponse->assertOk()
            ->assertJson([
                'success' => true,
            ]);
    }

    public function test_story_upload_requires_video_file_and_validates_input(): void
    {
        $storyResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->postJson(route('mobile.doctor-admin.stories-upload.store'), [
                'title' => 'نصائح التغذية السليمة للرضع',
                'caption' => 'فيديو توعوي مدته 45 ثانية يشرح مواعيد إدخال الطعام الصلب.',
                'type' => 'video',
                // Missing required 'video' file
            ]);

        $storyResponse->assertStatus(422)
            ->assertJsonValidationErrors(['video']);
    }

    public function test_broadcast_actually_filters_audience_by_age(): void
    {
        $pushMock = $this->mock(\App\Services\PushNotificationService::class);
        $pushMock->shouldReceive('sendToUser')->andReturn(true);

        // Patient 1: Infant (Age 2)
        Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'رضيع علي',
            'phone' => '01211111111',
            'birth_date' => now()->subYears(2)->toDateString(),
            'age' => 2,
        ]);

        // Patient 2: Young Child (Age 4)
        Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'طفل عمر',
            'phone' => '01222222222',
            'birth_date' => now()->subYears(4)->toDateString(),
            'age' => 4,
        ]);

        // Patient 3: Older Child (Age 11) - should be EXCLUDED from 'infants' audience
        Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'يافع كريم',
            'phone' => '01233333333',
            'birth_date' => now()->subYears(11)->toDateString(),
            'age' => 11,
        ]);

        // Patient 4: Exactly 5 Years Old - MUST be EXCLUDED from under 5 ("تحت سن 5")
        Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'طفل خمس سنوات',
            'phone' => '01244444444',
            'birth_date' => now()->subYears(5)->toDateString(),
            'age' => 5,
        ]);

        // 1. Test filtering by 'infants'
        $infantsResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->postJson(route('mobile.doctor-admin.broadcast.send'), [
                'title' => 'تنبيه تطعيمات الرضع',
                'message' => 'نذكركم بتوافر جرعات التطعيم للأطفال دون سن 5 سنوات.',
                'target_audience' => 'infants',
            ]);

        $infantsResponse->assertOk();
        // Exactly the 2 young children (ages 2 and 4) must be targeted, strictly excluding age 5, age 11, and patientA (null age)
        $this->assertEquals(2, $infantsResponse->json('targeted_count'));
        $this->assertEquals(2, $infantsResponse->json('total'));

        // 2. Test targeting 'all'
        $allResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->postJson(route('mobile.doctor-admin.broadcast.send'), [
                'title' => 'تنبيه عام للجميع',
                'message' => 'مواعيد العمل خلال العطلة الرسمية.',
                'target_audience' => 'all',
            ]);

        $allResponse->assertOk();
        // All 5 patients of clinicA (patientA + the 4 above) must be targeted
        $this->assertEquals(5, $allResponse->json('targeted_count'));
        $this->assertEquals(5, $allResponse->json('total'));
    }

    public function test_store_product_update_persists_in_state(): void
    {
        $product = \Modules\Clinic\Models\StoreProduct::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'جهاز قياس ضغط الدم للأطفال',
            'category' => 'أجهزة طبية',
            'price' => 1500,
            'stock' => 10,
            'is_visible' => true,
        ]);

        $updateResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->postJson(route('mobile.doctor-admin.store-products.update', $product->id), [
                'price' => '1,890',
                'stock' => 25,
            ]);

        $updateResponse->assertOk()
            ->assertJson([
                'success' => true,
                'product' => [
                    'id' => $product->id,
                    'stock' => 25,
                ],
            ]);

        // Non-existent product ID returns 404
        $notFoundResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->postJson(route('mobile.doctor-admin.store-products.update', 99999), [
                'price' => '500',
                'stock' => 5,
            ]);

        $notFoundResponse->assertStatus(404)
            ->assertJson([
                'success' => false,
                'error_code' => 404,
            ]);
    }

    public function test_store_product_price_validation_rejects_negative_or_invalid(): void
    {
        $invalidResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->postJson(route('mobile.doctor-admin.store-products.update', 1), [
                'price' => '-250',
                'stock' => 5,
            ]);

        $invalidResponse->assertStatus(422)
            ->assertJsonValidationErrors(['price']);
    }

    public function test_story_upload_with_file_creates_story_model_with_24h_expiry(): void
    {
        Storage::fake('public');

        $fakeVideo = UploadedFile::fake()->create('medical_tip.mp4', 5000, 'video/mp4');

        $response = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->post(route('mobile.doctor-admin.stories-upload.store'), [
                'title' => 'فيديو شرح استخدام قطارة الفيتامين',
                'caption' => 'إرشادات الجرعة السليمة للأطفال',
                'video' => $fakeVideo,
                'branch_id' => $this->branchA->id,
                'duration' => 35,
            ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('stories', [
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'title' => 'فيديو شرح استخدام قطارة الفيتامين',
            'duration_seconds' => 35,
        ]);

        $createdStory = \App\Models\Story::where('title', 'فيديو شرح استخدام قطارة الفيتامين')->first();
        $this->assertNotNull($createdStory);
        $this->assertNotNull($createdStory->expires_at);
        $hoursUntilExpiry = now()->diffInHours($createdStory->expires_at, false);
        $this->assertGreaterThanOrEqual(23, $hoursUntilExpiry);
        $this->assertLessThanOrEqual(25, $hoursUntilExpiry);

        // Branch belonging check: providing a foreign branch returns 422
        $branchB = Branch::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'فرع عيادة أخرى',
            'phone' => '01099999999',
            'address' => 'الجيزة',
            'is_active' => true,
        ]);

        $foreignBranchVideo = UploadedFile::fake()->create('tip2.mp4', 2000, 'video/mp4');
        $foreignBranchResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->post(route('mobile.doctor-admin.stories-upload.store'), [
                'title' => 'فيديو فرع خاطئ',
                'video' => $foreignBranchVideo,
                'branch_id' => $branchB->id,
            ], ['Accept' => 'application/json']);

        $foreignBranchResponse->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error_code' => 422,
            ]);
    }

    public function test_story_lifecycle_upload_display_and_delete(): void
    {
        Storage::fake('public');

        $video = UploadedFile::fake()->create('lifecycle_story.mp4', 4000, 'video/mp4');

        // 1. Upload Story
        $uploadResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->post(route('mobile.doctor-admin.stories-upload.store'), [
                'title' => 'قصة توعوية دورية للتطعيمات',
                'caption' => 'شرح مواعيد الجرعات',
                'video' => $video,
                'branch_id' => $this->branchA->id,
                'duration' => 45,
            ], ['Accept' => 'application/json']);

        $uploadResponse->assertOk()->assertJson(['success' => true]);

        $story = \App\Models\Story::where('clinic_id', $this->clinicA->id)
            ->where('title', 'قصة توعوية دورية للتطعيمات')
            ->first();

        $this->assertNotNull($story);
        $this->assertTrue(Storage::disk('public')->exists($story->video_path));

        // 2. Verify it appears on the Stories Upload page
        $pageResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->get(route('mobile.doctor-admin.stories-upload'));

        $pageResponse->assertOk()
            ->assertSee('قصة توعوية دورية للتطعيمات');

        // 3. Delete Story via DELETE API
        $deleteResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->delete(route('mobile.doctor-admin.stories.delete', $story->id), [], ['Accept' => 'application/json']);

        $deleteResponse->assertOk()
            ->assertJson([
                'success' => true,
            ]);

        // 4. Verify Absence from DB and Disk
        $this->assertDatabaseMissing('stories', ['id' => $story->id]);
        $this->assertFalse(Storage::disk('public')->exists($story->video_path));

        // 5. Verify it no longer appears on the page
        $afterPageResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->get(route('mobile.doctor-admin.stories-upload'));

        $afterPageResponse->assertOk()
            ->assertDontSee('قصة توعوية دورية للتطعيمات');
    }

    public function test_cross_clinic_story_delete_forbidden(): void
    {
        Storage::fake('public');

        $video = UploadedFile::fake()->create('clinic_a_video.mp4', 3000, 'video/mp4');

        $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->post(route('mobile.doctor-admin.stories-upload.store'), [
                'title' => 'فيديو عيادة أ الحصري',
                'video' => $video,
                'branch_id' => $this->branchA->id,
                'duration' => 20,
            ], ['Accept' => 'application/json']);

        $storyA = \App\Models\Story::where('title', 'فيديو عيادة أ الحصري')->firstOrFail();
        $this->assertTrue(Storage::disk('public')->exists($storyA->video_path));

        // Doctor B from Clinic B tries to delete Clinic A's story
        $crossDeleteResponse = $this->withSession([
            'active_clinic_id' => $this->clinicB->id,
            'active_doctor_id' => $this->doctorB->id,
        ])->actingAs($this->doctorB, 'staff')
            ->delete(route('mobile.doctor-admin.stories.delete', $storyA->id), [], ['Accept' => 'application/json']);

        $crossDeleteResponse->assertStatus(404)
            ->assertJson([
                'success' => false,
                'error_code' => 404,
            ]);

        // Assert story and file are intact
        $this->assertDatabaseHas('stories', ['id' => $storyA->id]);
        $this->assertTrue(Storage::disk('public')->exists($storyA->video_path));
    }

    public function test_specialty_switching_pediatrics_vs_dentistry_vs_psychiatry(): void
    {
        // 1. Pediatric Clinic Check
        $pediaResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->get(route('mobile.doctor-admin.dashboard'));

        $pediaResponse->assertOk()
            ->assertSee('طب الأطفال')
            ->assertSee('محادثات وصور تحاليل الأمهات');

        // 2. Dentistry Clinic Setup and Check
        $dentalSpecialty = Specialty::create([
            'name' => 'طب الأسنان',
            'slug' => 'dentistry',
            'is_active' => true,
        ]);

        $dentalClinic = Clinic::create([
            'specialty_id' => $dentalSpecialty->id,
            'name' => 'مركز ابتسامة لطب الأسنان',
            'doctor_name' => 'د. خالد الزيات',
            'doctor_phone' => '01055555555',
            'primary_color' => '#0d9488',
            'slug' => 'ebtesama-dental',
            'status' => 'active',
        ]);

        $dentalRole = Role::create([
            'clinic_id' => $dentalClinic->id,
            'name' => 'طبيب أسنان استشاري',
            'is_default' => true,
        ]);

        $dentalDoctor = ClinicStaff::create([
            'clinic_id' => $dentalClinic->id,
            'role_id' => $dentalRole->id,
            'name' => 'د. خالد الزيات',
            'email' => 'khaled.dental@example.com',
            'phone' => '01055555555',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'status' => 'active',
        ]);

        $dentalResponse = $this->withSession([
            'active_clinic_id' => $dentalClinic->id,
            'active_doctor_id' => $dentalDoctor->id,
        ])->actingAs($dentalDoctor, 'staff')
            ->get(route('mobile.doctor-admin.dashboard'));

        $dentalResponse->assertOk()
            ->assertSee('طب الأسنان')
            ->assertSee('استشارات الفيديو كول')
            ->assertDontSee('محادثات وصور تحاليل الأمهات');

        // 3. Psychiatry Clinic Setup and Check
        $psychSpecialty = Specialty::create([
            'name' => 'الطب النفسي',
            'slug' => 'psychiatry',
            'is_active' => true,
        ]);

        $psychClinic = Clinic::create([
            'specialty_id' => $psychSpecialty->id,
            'name' => 'مركز سكينة للصحة النفسية',
            'doctor_name' => 'د. ياسمين فهمي',
            'doctor_phone' => '01066666666',
            'primary_color' => '#6366f1',
            'slug' => 'sakina-psychiatry',
            'status' => 'active',
        ]);

        $psychRole = Role::create([
            'clinic_id' => $psychClinic->id,
            'name' => 'استشاري طب نفسي',
            'is_default' => true,
        ]);

        $psychDoctor = ClinicStaff::create([
            'clinic_id' => $psychClinic->id,
            'role_id' => $psychRole->id,
            'name' => 'د. ياسمين فهمي',
            'email' => 'yasmeen.psych@example.com',
            'phone' => '01066666666',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'status' => 'active',
        ]);

        $psychResponse = $this->withSession([
            'active_clinic_id' => $psychClinic->id,
            'active_doctor_id' => $psychDoctor->id,
        ])->actingAs($psychDoctor, 'staff')
            ->get(route('mobile.doctor-admin.dashboard'));

        $psychResponse->assertOk()
            ->assertSee('الطب النفسي')
            ->assertSee('استشارات الفيديو كول')
            ->assertDontSee('جلسة استشارة وتقييم نفسي شامل');
    }

    public function test_specialty_switching_gynecology_and_internal_medicine(): void
    {
        // 1. Gynecology (نساء وتوليد)
        $gynSpecialty = Specialty::firstOrCreate(
            ['slug' => 'gynecology'],
            ['name' => 'النساء والتوليد ورعاية الحمل', 'is_active' => true]
        );

        $gynClinic = Clinic::firstOrCreate(
            ['slug' => 'dr-sara-gyn-test'],
            [
                'specialty_id' => $gynSpecialty->id,
                'doctor_name' => 'د. سارة أحمد حسن',
                'doctor_phone' => '01011229988',
                'name' => 'عيادة د. سارة للرعاية المتكاملة للنساء والتوليد',
                'primary_color' => '#BE185D',
                'status' => 'active',
            ]
        );

        $gynRole = Role::firstOrCreate(
            ['clinic_id' => $gynClinic->id, 'name' => 'استشاري نساء وتوليد'],
            ['is_default' => true]
        );

        $gynDoctor = ClinicStaff::firstOrCreate(
            ['clinic_id' => $gynClinic->id, 'staff_type' => 'doctor'],
            [
                'role_id' => $gynRole->id,
                'name' => 'د. سارة أحمد حسن',
                'email' => 'sara.gyn.test@example.com',
                'phone' => '01011229988',
                'password' => bcrypt('password123'),
                'title' => 'استشاري أمراض النساء والتوليد ورعاية الحمل الحرج',
                'specialty' => 'النساء والتوليد ورعاية الحمل',
                'status' => 'active',
            ]
        );

        $gynResponse = $this->withSession([
            'active_clinic_id' => $gynClinic->id,
            'active_doctor_id' => $gynDoctor->id,
        ])->actingAs($gynDoctor, 'staff')
            ->get(route('mobile.doctor-admin.dashboard'));

        $gynResponse->assertOk()
            ->assertSee('النساء والتوليد')
            ->assertSee('مريضات')
            ->assertDontSee('أمل محمود الشربيني')
            ->assertDontSee('متابعة حمل وسونار')
            ->assertDontSee('مخزون وجدول التطعيمات');

        // 2. Internal Medicine (أمراض الباطنة)
        $intSpecialty = Specialty::firstOrCreate(
            ['slug' => 'internal'],
            ['name' => 'الأمراض الباطنة والسكري', 'is_active' => true]
        );

        $intClinic = Clinic::firstOrCreate(
            ['slug' => 'dr-sara-int-test'],
            [
                'specialty_id' => $intSpecialty->id,
                'doctor_name' => 'د. سارة أحمد حسن',
                'doctor_phone' => '01033448877',
                'name' => 'عيادة د. سارة للأمراض الباطنة والسكري',
                'primary_color' => '#0D9488',
                'status' => 'active',
            ]
        );

        $intRole = Role::firstOrCreate(
            ['clinic_id' => $intClinic->id, 'name' => 'استشاري أمراض باطنة'],
            ['is_default' => true]
        );

        $intDoctor = ClinicStaff::firstOrCreate(
            ['clinic_id' => $intClinic->id, 'staff_type' => 'doctor'],
            [
                'role_id' => $intRole->id,
                'name' => 'د. سارة أحمد حسن',
                'email' => 'sara.int.test@example.com',
                'phone' => '01033448877',
                'password' => bcrypt('password123'),
                'title' => 'استشاري الأمراض الباطنة والسكري',
                'specialty' => 'أمراض الباطنة والسكري',
                'status' => 'active',
            ]
        );

        $intResponse = $this->withSession([
            'active_clinic_id' => $intClinic->id,
            'active_doctor_id' => $intDoctor->id,
        ])->actingAs($intDoctor, 'staff')
            ->get(route('mobile.doctor-admin.dashboard'));

        $intResponse->assertOk()
            ->assertSee('الأمراض الباطنة')
            ->assertSee('المرضى')
            ->assertSee('استشارات الفيديو كول')
            ->assertDontSee('محمد سالم الديب')
            ->assertDontSee('متابعة السكري والضغط')
            ->assertDontSee('مخزون وجدول التطعيمات');
    }

    public function test_white_label_branding_reflects_active_clinic_and_doctor(): void
    {
        $dermaSpecialty = Specialty::create([
            'name' => 'الجلدية والتجميل',
            'slug' => 'dermatology',
            'is_active' => true,
        ]);

        $dermaClinic = Clinic::create([
            'specialty_id' => $dermaSpecialty->id,
            'name' => 'عيادة د. فريدة الشاذلي للجلدية',
            'doctor_name' => 'د. فريدة الشاذلي',
            'doctor_phone' => '01077777777',
            'primary_color' => '#ec4899',
            'slug' => 'derma-shazly',
            'status' => 'active',
        ]);

        $dermaRole = Role::create([
            'clinic_id' => $dermaClinic->id,
            'name' => 'استشاري جلدية وتجميل',
            'is_default' => true,
        ]);

        $dermaDoctor = ClinicStaff::create([
            'clinic_id' => $dermaClinic->id,
            'role_id' => $dermaRole->id,
            'name' => 'د. فريدة الشاذلي',
            'email' => 'farida.derma@example.com',
            'phone' => '01077777777',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'status' => 'active',
        ]);

        $response = $this->withSession([
            'active_clinic_id' => $dermaClinic->id,
            'active_doctor_id' => $dermaDoctor->id,
        ])->actingAs($dermaDoctor, 'staff')
            ->get(route('mobile.doctor-admin.dashboard'));

        $response->assertOk()
            ->assertSee('د. فريدة الشاذلي')
            ->assertSee('الجلدية والتجميل');
    }

    public function test_default_fallback_is_general_and_not_pediatric(): void
    {
        // 1. Clinic where specialty relationship returns null (e.g. unassigned or decoupled)
        $clinicNoSpecialty = Clinic::create([
            'name' => 'مركز النور الطبي العام',
            'specialty_id' => null, // Unassigned specialty (relationship resolves to null)
            'doctor_name' => 'طبيب العيادة المعالج',
            'doctor_phone' => '01011112233',
            'primary_color' => '#0284c7',
            'status' => 'active',
        ]);

        $hub = app(DoctorAdminHubService::class);
        session(['active_clinic_id' => $clinicNoSpecialty->id]);

        $this->assertEquals('general', $hub->getClinicSpecialtySlug());
        $this->assertEquals('الطب العام والاستشارات', $hub->getClinicSpecialtyName());
        $this->assertFalse($hub->isPediatricClinic());

        // 2. Pure global fallback when no clinic exists in DB or session
        session()->forget(['active_clinic_id', 'active_doctor_id']);
        Clinic::query()->delete();

        $this->assertEquals('general', $hub->getClinicSpecialtySlug());
        $this->assertEquals('الطب العام والاستشارات', $hub->getClinicSpecialtyName());
        $this->assertFalse($hub->isPediatricClinic());
        $this->assertEquals('طبيب العيادة المعالج', $hub->getActiveDoctorName());
        $this->assertEquals('/images/default-doctor.svg', $hub->getActiveDoctorAvatar());
    }

    public function test_all_section_6_screens_render_for_non_pediatric_clinic(): void
    {
        $dentalSpecialty = Specialty::create([
            'name' => 'طب وجراحة الفم والأسنان',
            'slug' => 'dentistry',
            'is_active' => true,
        ]);

        $dentalClinic = Clinic::create([
            'specialty_id' => $dentalSpecialty->id,
            'name' => 'مركز النخبة لطب وجراحة الأسنان',
            'doctor_name' => 'د. حازم المنشاوي',
            'doctor_phone' => '01099998888',
            'primary_color' => '#0ea5e9',
            'slug' => 'elite-dental',
            'status' => 'active',
        ]);

        \App\Models\ClinicFeature::create([
            'clinic_id' => $dentalClinic->id,
            'feature_id' => \App\Models\Feature::where('key', 'clinic-store')->value('id'),
            'price' => 0,
            'is_enabled' => true,
            'is_active' => true,
        ]);

        $dentalBranch = Branch::create([
            'clinic_id' => $dentalClinic->id,
            'name' => 'فرع التجمع الخامس',
            'phone' => '01099998889',
            'address' => 'التجمع الخامس - ميديكال هيلث',
            'is_active' => true,
        ]);

        $dentalRole = Role::create([
            'clinic_id' => $dentalClinic->id,
            'name' => 'استشاري جراحة وزراعة الأسنان',
            'is_default' => true,
        ]);

        $dentalDoctor = ClinicStaff::create([
            'clinic_id' => $dentalClinic->id,
            'branch_id' => $dentalBranch->id,
            'role_id' => $dentalRole->id,
            'name' => 'د. حازم المنشاوي',
            'email' => 'hazem.dental@example.com',
            'phone' => '01099998888',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'status' => 'active',
        ]);

        $authSession = [
            'active_clinic_id' => $dentalClinic->id,
            'active_doctor_id' => $dentalDoctor->id,
        ];

        // Loop through all active Section 6 screens
        $screens = [
            'dashboard', 'settings', 'chat-inbox', 'video-calls',
            'qa-management',
            'staff', 'schedules', 'services-pricing', 'service-categories',
            'features-toggle', 'branding', 'stories-upload', 'finance', 'broadcast',
            'coupons', 'store-products',
        ];

        foreach ($screens as $screen) {
            $resp = $this->withSession($authSession)->actingAs($dentalDoctor, 'staff')
                ->get(route('mobile.doctor-admin.'.$screen));
            $resp->assertOk()
                ->assertDontSee('د. سارة أحمد')
                ->assertDontSee('09_DoctorVaccinesColdChainTracker')
                ->assertDontSee('سجل التطعيمات ومخزون الأمصال')
                ->assertDontSee('سجل البروتوكولات الوقائية واللقاحات')
                ->assertDontSee('استشارات الشات الطبي للأمهات')
                ->assertDontSee('بنك الأسئلة واستشارات الأمهات')
                ->assertDontSee('سجل وملفات الأطفال');
        }

        $settings = $this->withSession($authSession)->actingAs($dentalDoctor, 'staff')
            ->get(route('mobile.doctor-admin.settings'));
        $settings->assertOk()
            ->assertDontSee('رسالة التنبيه التي تظهر لأولياء الأمور');

        $store = $this->withSession($authSession)->actingAs($dentalDoctor, 'staff')
            ->get(route('mobile.doctor-admin.store-products'));
        $store->assertOk()
            ->assertDontSee('متجر الأمهات');

        $video = $this->withSession($authSession)->actingAs($dentalDoctor, 'staff')
            ->get(route('mobile.doctor-admin.video-calls'));
        $video->assertOk()
            ->assertDontSee('مع أولياء الأمور');

        $broadcast = $this->withSession($authSession)->actingAs($dentalDoctor, 'staff')
            ->get(route('mobile.doctor-admin.broadcast'));
        $broadcast->assertOk()
            ->assertDontSee('أمهات الرضع');
    }

    public function test_pediatric_clinic_renders_pediatric_navigation(): void
    {
        $authSession = [
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ];

        $dash = $this->withSession($authSession)->actingAs($this->doctorA, 'staff')
            ->get(route('mobile.doctor-admin.dashboard'));
        $dash->assertOk()
            ->assertDontSee('09_DoctorVaccinesColdChainTracker')
            ->assertDontSee('سجل التطعيمات ومخزون الأمصال')
            ->assertSee('محادثات وصور تحاليل الأمهات');

        $vax = $this->withSession($authSession)->actingAs($this->doctorA, 'staff')
            ->get('/mobile/doctor-admin/vaccines-tracker');
        $vax->assertNotFound();
    }

    public function test_real_database_appointments_drive_queue_with_isolation(): void
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'خالد مصطفى العبد',
            'phone' => '01044445555',
            'date_of_birth' => now()->subYears(30)->toDateString(),
            'gender' => 'male',
        ]);

        $service = Service::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'title' => 'فحص إكلينيكي وتشخيص دقيق',
            'price' => 350.00,
            'is_active' => true,
        ]);

        $appointment = \App\Models\Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $patient->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $service->id,
            'appointment_date' => now()->toDateString(),
            'start_time' => now()->format('H:i:s'),
            'end_time' => now()->addMinutes(30)->format('H:i:s'),
            'status' => 'confirmed',
            // The day is renumbered by time on save, so the only booking of the day is number 1.
            'queue_number' => 7,
            'queue_status' => 'serving',
        ]);

        $hub = app(DoctorAdminHubService::class);

        // 1. Doctor A in Clinic A sees real appointment
        $hub->setActiveDoctorContext($this->clinicA, $this->doctorA);
        $queueA = $hub->getSpecialtyQueueData();
        $this->assertEquals('1', $queueA['current_ticket']);
        $this->assertStringContainsString('خالد مصطفى العبد', $queueA['current_patient']);
        $this->assertEquals('فحص إكلينيكي وتشخيص دقيق', $queueA['current_service']);

        // 2. Doctor 2 in the SAME Clinic A (has 0 appointments) MUST NOT see Doctor A's appointments
        $doctor2A = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'role_id' => $this->doctorA->role_id,
            'name' => 'د. سمير النجار',
            'email' => 'samir.najjar@example.com',
            'phone' => '01066667777',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'status' => 'active',
        ]);

        $hub->setActiveDoctorContext($this->clinicA, $doctor2A);
        $queueDoctor2 = $hub->getSpecialtyQueueData();
        $this->assertEquals('-', $queueDoctor2['current_ticket']);
        $this->assertStringNotContainsString('خالد مصطفى العبد', $queueDoctor2['current_patient']);
        $this->assertEquals(0, $queueDoctor2['waiting_count']);

        // 3. Queue in Clinic B does NOT see Clinic A's appointment
        $hub->setActiveDoctorContext($this->clinicB, $this->doctorB);
        $queueB = $hub->getSpecialtyQueueData();
        $this->assertNotEquals('1', $queueB['current_ticket']);
        $this->assertStringNotContainsString('خالد مصطفى العبد', $queueB['current_patient']);
    }

    public function test_queue_manager_dedicated_screen_and_walkin_modal(): void
    {
        $authSession = [
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ];

        // 1. Dashboard links directly to queue manager screen
        $dash = $this->withSession($authSession)->actingAs($this->doctorA, 'staff')
            ->get(route('mobile.doctor-admin.dashboard'));
        $dash->assertOk()
            ->assertSee(route('mobile.doctor-admin.queue-manager'))
            ->assertDontSee('id="live-queue-drawer"', false);

        // 2. Queue Manager renders full screen with Walk-in modal and controls
        $service = Service::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'title' => 'كشف انتظار',
            'price' => 300,
            'is_active' => true,
        ]);
        \App\Models\Appointment::factory()->create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $service->id,
            'appointment_date' => today()->toDateString(),
            'status' => 'confirmed',
            'queue_status' => 'waiting',
            'queue_number' => 1,
        ]);
        $queueScreen = $this->withSession($authSession)->actingAs($this->doctorA, 'staff')
            ->get(route('mobile.doctor-admin.queue-manager'));
        $queueScreen->assertOk()
            ->assertSee('إدارة وتنظيم طابور العيادة')
            ->assertSee('حجز مباشر بالعيادة (Walk-in)')
            ->assertSee('id="walkin-modal"', false)
            ->assertSee('drag_indicator')
            ->assertSee('meeting_room')
            ->assertSee('notifications_active')
            ->assertDontSee('class="patient-queue-card" data-has-rx', false);
    }

    public function test_dashboard_and_staff_screens_show_the_clinics_real_data(): void
    {
        $session = ['active_clinic_id' => $this->clinicA->id, 'active_doctor_id' => $this->doctorA->id];

        // No unread chats: no badge, and never the old fixed "3".
        $this->withSession($session)->actingAs($this->doctorA, 'staff')
            ->get('/mobile/doctor-admin/dashboard')
            ->assertOk()
            ->assertDontSee('3 غير مقروء')
            ->assertDontSee('dose-calc-modal', false);

        $conversation = ChatConversation::create(['clinic_id' => $this->clinicA->id, 'patient_id' => $this->patientA->id]);
        foreach ([false, false, true] as $read) {
            \Modules\Chat\Models\ChatMessage::create([
                'chat_conversation_id' => $conversation->id,
                'sender_type' => 'patient',
                'sender_id' => $this->patientA->id,
                'type' => 'text',
                'message' => 'سؤال',
                'is_read' => $read,
            ]);
        }

        $this->withSession($session)->actingAs($this->doctorA, 'staff')
            ->get('/mobile/doctor-admin/dashboard')
            ->assertOk()
            ->assertSee('2 غير مقروء');

        $staff = $this->withSession($session)->actingAs($this->doctorA, 'staff')
            ->get('/mobile/doctor-admin/staff')
            ->assertOk();
        // The branch list is handed to the page script, where Arabic is \u-escaped.
        $staff->assertSee((string) \Illuminate\Support\Js::from([['id' => $this->branchA->id, 'name' => 'الفرع الرئيسي']]), false);
        $staff->assertDontSee('فرع التجمع الخامس');
        $staff->assertDontSee('فرع مدينة نصر');

        $this->withSession($session)->actingAs($this->doctorA, 'staff')
            ->get('/mobile/doctor-admin/chat-inbox')
            ->assertOk()
            ->assertDontSee('8.9 كجم')
            ->assertDontSee('35 سنة');
    }

    public function test_every_doctor_screen_opens_in_english(): void
    {
        config(['clinicapps.multi_language_enabled' => true]);
        $this->doctorA->forceFill(['locale' => 'en'])->save();

        $pages = [
            'dashboard', 'analytics', 'broadcast', 'calendar', 'chat-inbox', 'clinic-profile', 'contact-us',
            'coupons', 'doctor-certificates', 'features-toggle', 'finance', 'lab-reports', 'patients',
            'payment-methods', 'payments', 'pending-approvals', 'prescriptions', 'prescriptions/create',
            'qa-management', 'queue-manager', 'referrals', 'refills', 'revenue-report', 'roles', 'schedules',
            'service-categories', 'services-pricing', 'settings', 'branding', 'staff', 'store-orders',
            'store-products', 'stories', 'subscription', 'subscription/plans', 'subscription/renew',
            'video-calls', 'video-categories', 'videos-upload',
        ];

        foreach ($pages as $page) {
            $response = $this->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_doctor_id' => $this->doctorA->id,
                'locale' => 'en',
            ])->actingAs($this->doctorA, 'staff')->get('/mobile/doctor-admin/'.$page);

            $this->assertLessThan(500, $response->status(), "/mobile/doctor-admin/{$page} failed in English");
            if ($response->status() === 200) {
                $html = $response->getContent();
                $this->assertStringContainsString('lang="en"', $html, "{$page} is not in English");
                // Text escaped twice shows up as &amp;amp; or &amp;#039; on screen.
                $this->assertStringNotContainsString('&amp;#039;', $html, "{$page} escapes text twice");
                $this->assertStringNotContainsString('&amp;amp;', $html, "{$page} escapes text twice");
                if ($page === 'dashboard') {
                    // The doctor can switch the app language from the side menu.
                    $this->assertStringContainsString('data-open-language-modal', $html);
                }
            }
        }
    }
}
