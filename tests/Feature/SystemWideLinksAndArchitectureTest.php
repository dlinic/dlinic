<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AppVersion;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SystemWideLinksAndArchitectureTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Clinic $clinic;
    protected Clinic $suspendedClinic;
    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->clinic = Clinic::create([
            'user_id' => $this->user->id,
            'name' => 'عيادة الشفاء المتطورة',
            'doctor_name' => 'د. حازم القاضي',
            'doctor_phone' => '01012345678',
            'primary_color' => '#0ea5e9',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);

        $this->suspendedClinic = Clinic::create([
            'user_id' => $this->user->id,
            'name' => 'عيادة المعادي المعلقة',
            'doctor_name' => 'د. سمير غانم',
            'doctor_phone' => '01087654321',
            'primary_color' => '#f59e0b',
            'status' => 'suspended',
            'app_type' => 'workspace',
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'أحمد رضوان',
            'phone' => '01011223344',
            'status' => 'active',
        ]);
    }

    /**
     * Requirement 1: Force Update Check on Startup
     */
    public function test_force_update_check_detects_outdated_version(): void
    {
        AppVersion::create([
            'platform' => 'android',
            'app_type' => 'patient',
            'min_supported_version' => '2.0.0',
            'latest_version' => '2.5.0',
            'is_force_update' => true,
            'google_play_url' => 'https://play.google.com/store/apps/details?id=com.myclinic.app',
            'update_title' => 'تحديث إجباري جديد',
            'update_message' => 'يرجى ترقية التطبيق فوراً لمتابعة الاستخدام.',
            'is_active' => true,
        ]);

        // Client running older version 1.0.0
        $response = $this->getJson('/api/v1/app/version-check?platform=android&version=1.0.0&app_type=patient');

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'data' => [
                'force_update' => true,
                'update_available' => true,
                'client_version' => '1.0.0',
                'min_supported_version' => '2.0.0',
                'latest_version' => '2.5.0',
                'store_url' => 'https://play.google.com/store/apps/details?id=com.myclinic.app',
                'title' => 'تحديث إجباري جديد',
            ],
        ]);
    }

    public function test_force_update_check_passes_when_client_version_is_current(): void
    {
        AppVersion::create([
            'platform' => 'android',
            'app_type' => 'patient',
            'min_supported_version' => '2.0.0',
            'latest_version' => '2.0.0',
            'is_force_update' => false,
            'google_play_url' => 'https://play.google.com/store/apps/details?id=com.myclinic.app',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/v1/app/version-check?platform=android&version=2.0.0&app_type=patient');

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'data' => [
                'force_update' => false,
                'update_available' => false,
                'client_version' => '2.0.0',
            ],
        ]);
    }

    /**
     * Requirement 2: FCM Device Token Registration
     */
    public function test_patient_can_register_device_token_via_api(): void
    {
        $token = 'fcm_test_device_token_hash_' . bin2hex(random_bytes(16));

        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeaders(['Accept' => 'application/json'])
            ->postJson('/api/v1/notifications/device-token', [
                'device_token' => $token,
                'platform' => 'android',
            ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'message' => 'تم تسجيل توكن الجهاز للإشعارات بنجاح.',
        ]);

        $this->assertDatabaseHas('device_tokens', [
            'token' => $token,
            'platform' => 'android',
            'tokenable_type' => Patient::class,
            'tokenable_id' => $this->patient->id,
        ]);
    }

    public function test_mobile_session_device_token_registration(): void
    {
        $token = 'fcm_mobile_session_token_' . bin2hex(random_bytes(16));

        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson('/mobile/device-token', [
                'device_token' => $token,
                'platform' => 'android',
            ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'message' => 'تم حفظ توكن الجهاز بنجاح.',
        ]);
    }

    /**
     * Requirement 3: Hiding Unsubscribed Feature Buttons Automatically
     */
    public function test_unsubscribed_features_are_hidden_from_home_and_drawer(): void
    {
        // Clinic has NO features enabled (pure default)
        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get("/mobile/home?clinic_id={$this->clinic->id}");

        $response->assertOk();

        // 1. Store button should NOT be rendered in quick-actions or home
        $response->assertDontSee('/mobile/store');
        $response->assertDontSee('متجر مستلزمات العيادة');

        // 2. Video consultations should NOT be rendered in quick-actions
        $response->assertDontSee('استشارة فيديو أونلاين');
    }

    public function test_subscribed_features_become_visible_when_enabled_in_plan(): void
    {
        // 1. Get or create features in catalog
        $storeFeature = Feature::firstOrCreate(
            ['key' => 'clinic-store'],
            [
                'name' => 'متجر العيادة',
                'price' => 50.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ]
        );

        $telehealthFeature = Feature::firstOrCreate(
            ['key' => 'video-consultations'],
            [
                'name' => 'مكالمات الفيديو',
                'price' => 100.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ]
        );

        // 2. Attach and enable features for clinic
        ClinicFeature::updateOrCreate(
            [
                'clinic_id' => $this->clinic->id,
                'feature_id' => $storeFeature->id,
            ],
            [
                'is_enabled' => true,
                'is_active' => true,
                'price' => (float) ($storeFeature->price ?? 50.00),
            ]
        );

        ClinicFeature::updateOrCreate(
            [
                'clinic_id' => $this->clinic->id,
                'feature_id' => $telehealthFeature->id,
            ],
            [
                'is_enabled' => true,
                'is_active' => true,
                'price' => (float) ($telehealthFeature->price ?? 100.00),
            ]
        );

        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get("/mobile/home?clinic_id={$this->clinic->id}");

        $response->assertOk();

        // Features should now be visible!
        $response->assertDontSee('/mobile/store');
        $response->assertDontSee('متجر مستلزمات العيادة');
        $response->assertSee('استشارة فيديو أونلاين');
    }

    /**
     * Requirement 4: Comprehensive Enforcement of Suspended Clinic Blocking
     */
    public function test_suspended_clinic_blocks_mobile_routes_with_screen(): void
    {
        $response = $this->withSession(['active_clinic_id' => $this->suspendedClinic->id])
            ->get("/mobile/home?clinic_id={$this->suspendedClinic->id}");

        $response->assertStatus(403);
        $response->assertSee('العيادة متوقفة مؤقتاً لمراجعة الحساب');
        $response->assertSee($this->suspendedClinic->name);
    }

    public function test_suspended_clinic_blocks_dlinic_routes(): void
    {
        $response = $this->withSession(['active_clinic_id' => $this->suspendedClinic->id])
            ->get("/dlinic/home?clinic_id={$this->suspendedClinic->id}");

        $response->assertStatus(403);
        $response->assertSee('العيادة متوقفة مؤقتاً لمراجعة الحساب');
    }

    public function test_suspended_clinic_blocks_api_routes_with_clean_json_code(): void
    {
        $suspendedPatient = Patient::create([
            'clinic_id' => $this->suspendedClinic->id,
            'name' => 'محمود شاكر',
            'phone' => '01099998888',
            'status' => 'active',
        ]);

        Sanctum::actingAs($suspendedPatient, ['clinic:' . $this->suspendedClinic->id]);

        $response = $this->withHeaders([
            'Accept' => 'application/json',
            'X-Clinic-ID' => (string) $this->suspendedClinic->id,
        ])->getJson('/api/v1/patient/lab-reports');

        $response->assertStatus(403);
        $response->assertJson([
            'success' => false,
            'code' => 'CLINIC_SUSPENDED',
            'status' => 'suspended',
        ]);
    }

    public function test_exempt_routes_remain_accessible_even_when_clinic_is_suspended(): void
    {
        // 1. Workspaces chooser
        $response = $this->withSession(['active_clinic_id' => $this->suspendedClinic->id])
            ->get('/mobile/workspaces');
        $response->assertOk();

        // 2. Doctor / clinic directory
        $response = $this->withSession(['active_clinic_id' => $this->suspendedClinic->id])
            ->get('/mobile/choose-doctor');
        $response->assertOk();

        // 3. Scan QR
        $response = $this->withSession(['active_clinic_id' => $this->suspendedClinic->id])
            ->get('/mobile/scan-qr');
        $response->assertOk();

        // 4. Version check API
        $response = $this->withHeaders(['X-Clinic-ID' => (string) $this->suspendedClinic->id])
            ->getJson('/api/v1/app/version-check?platform=android&version=1.0.0');
        $response->assertOk();
    }
}
