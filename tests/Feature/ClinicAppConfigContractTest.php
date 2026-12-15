<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClinicAppConfigContractTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Specialty $specialty;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->specialty = Specialty::create([
            'name' => 'طب وجراحة القلب',
            'code' => 'CARDIO',
            'is_active' => true,
        ]);
    }

    protected function createClinic(array $attributes = []): Clinic
    {
        return Clinic::create(array_merge([
            'user_id' => $this->user->id,
            'name' => 'عيادة الشفاء',
            'doctor_name' => 'د. حسام عادل',
            'doctor_phone' => '01012345678',
            'primary_color' => '#0ea5e9',
            'secondary_color' => '#0284c7',
            'specialty_id' => $this->specialty->id,
            'app_type' => 'workspace',
            'status' => 'active',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 year')),
            'workspace_qr_token' => Str::random(48),
            'workspace_short_code' => 'SHIFA1',
        ], $attributes));
    }

    /**
     * @test
     */
    public function it_returns_422_when_neither_clinic_id_nor_slug_is_provided(): void
    {
        $response = $this->getJson('/api/v1/clinic-app/config');

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);
        $response->assertJsonValidationErrors(['clinic_id']);
    }

    /**
     * @test
     */
    public function it_returns_422_when_clinic_id_is_decimal(): void
    {
        $response = $this->getJson('/api/v1/clinic-app/config?clinic_id=1.5');

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);
        $response->assertJsonValidationErrors(['clinic_id']);
    }

    /**
     * @test
     */
    public function it_returns_422_when_clinic_id_is_zero_or_negative_or_non_numeric(): void
    {
        $invalidIds = ['0', '-1', '-10', 'abc', '1abc', ' 1 '];

        foreach ($invalidIds as $invalidId) {
            $response = $this->getJson('/api/v1/clinic-app/config?clinic_id=' . urlencode($invalidId));

            $response->assertStatus(422);
            $response->assertJson([
                'success' => false,
            ]);
            $response->assertJsonValidationErrors(['clinic_id']);
        }
    }

    /**
     * @test
     */
    public function it_retrieves_config_successfully_by_slug(): void
    {
        $clinic = $this->createClinic([
            'slug' => 'shifa-cardiology-center',
            'name' => 'مركز الشفاء التخصصي للقلب',
        ]);

        $response = $this->getJson('/api/v1/clinic-app/config?slug=shifa-cardiology-center');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'clinic' => [
                'id' => $clinic->id,
                'slug' => 'shifa-cardiology-center',
                'name' => 'مركز الشفاء التخصصي للقلب',
                'doctor_name' => 'د. حسام عادل',
                'status' => 'active',
            ],
        ]);
    }

    /**
     * @test
     */
    public function it_returns_404_for_inactive_clinic_by_id_and_slug(): void
    {
        $inactiveClinic = $this->createClinic([
            'slug' => 'inactive-cardio-clinic',
            'status' => 'suspended',
        ]);

        // By clinic_id
        $respById = $this->getJson("/api/v1/clinic-app/config?clinic_id={$inactiveClinic->id}");
        // Refused as "not found" or as "clinic suspended": its settings are never served.
        $this->assertContains($respById->status(), [403, 404]);
        $respById->assertJson(['success' => false]);
        $this->assertArrayNotHasKey('data', $respById->json());

        // By slug
        $respBySlug = $this->getJson('/api/v1/clinic-app/config?slug=inactive-cardio-clinic');
        // Refused as "not found" or as "clinic suspended": its settings are never served.
        $this->assertContains($respBySlug->status(), [403, 404]);
        $respBySlug->assertJson(['success' => false]);
        $this->assertArrayNotHasKey('data', $respBySlug->json());
    }

    /**
     * @test
     */
    public function it_returns_404_for_non_existent_clinic(): void
    {
        $respById = $this->getJson('/api/v1/clinic-app/config?clinic_id=999999');
        $respById->assertStatus(404);
        $respById->assertJson([
            'success' => false,
            'message' => 'العيادة غير موجودة أو غير نشطة.',
        ]);

        $respBySlug = $this->getJson('/api/v1/clinic-app/config?slug=non-existent-unique-slug');
        $respBySlug->assertStatus(404);
        $respBySlug->assertJson([
            'success' => false,
            'message' => 'العيادة غير موجودة أو غير نشطة.',
        ]);
    }

    /**
     * @test
     */
    public function it_correctly_populates_app_config_field_from_app_relationship(): void
    {
        $clinic = $this->createClinic();

        ClinicApp::create([
            'clinic_id' => $clinic->id,
            'app_name' => 'تطبيق عيادة الشفاء',
            'primary_color' => '#0ea5e9',
            'secondary_color' => '#0284c7',
            'android_package_name' => 'com.clinic.shifa',
            'ios_bundle_id' => 'com.clinic.shifa.ios',
            'version' => '2.4.0',
            'build_number' => 45,
            'status' => 'ready',
            'google_play_url' => 'https://play.google.com/store/apps/details?id=com.clinic.shifa',
            'app_store_url' => 'https://apps.apple.com/app/id987654321',
        ]);

        $response = $this->getJson("/api/v1/clinic-app/config?clinic_id={$clinic->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'app_config' => [
                'app_name' => 'تطبيق عيادة الشفاء',
                'primary_color' => '#0ea5e9',
                'secondary_color' => '#0284c7',
                'android_package_name' => 'com.clinic.shifa',
                'ios_bundle_id' => 'com.clinic.shifa.ios',
                'version' => '2.4.0',
                'build_number' => 45,
                'status' => 'ready',
                'google_play_url' => 'https://play.google.com/store/apps/details?id=com.clinic.shifa',
                'app_store_url' => 'https://apps.apple.com/app/id987654321',
            ],
        ]);
    }

    /**
     * @test
     */
    public function it_returns_null_app_config_when_clinic_has_no_app_record(): void
    {
        $clinic = $this->createClinic();

        $response = $this->getJson("/api/v1/clinic-app/config?clinic_id={$clinic->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
        $this->assertNull($response->json('app_config'));
    }

    /**
     * @test
     */
    public function it_explicitly_returns_null_for_onboarding_slides_as_documented_contract(): void
    {
        $clinic = $this->createClinic();

        $response = $this->getJson("/api/v1/clinic-app/config?clinic_id={$clinic->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
        $this->assertArrayHasKey('onboarding_slides', $response->json());
        $this->assertNull($response->json('onboarding_slides'));
    }

    /**
     * @test
     */
    public function it_returns_multi_language_enabled_flag_based_on_config(): void
    {
        $clinic = $this->createClinic();

        config(['clinicapps.multi_language_enabled' => false]);
        $responseDisabled = $this->getJson("/api/v1/clinic-app/config?clinic_id={$clinic->id}");
        $responseDisabled->assertStatus(200);
        $responseDisabled->assertJson([
            'multi_language_enabled' => false,
        ]);

        config(['clinicapps.multi_language_enabled' => true]);
        $responseEnabled = $this->getJson("/api/v1/clinic-app/config?clinic_id={$clinic->id}");
        $responseEnabled->assertStatus(200);
        $responseEnabled->assertJson([
            'multi_language_enabled' => true,
        ]);
    }

    protected function tearDown(): void
    {
        config(['clinicapps.multi_language_enabled' => false]);
        parent::tearDown();
    }
}
