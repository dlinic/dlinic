<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicFeatureMobileGateTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected Patient $patient;
    protected Feature $telehealthFeature;
    protected Feature $storeFeature;
    protected Feature $trackerFeature;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();

        $this->clinic = Clinic::create([
            'user_id' => $user->id,
            'name' => 'عيادة الحياة الطبية',
            'doctor_name' => 'د. أحمد فتحي',
            'doctor_phone' => '01011112222',
            'primary_color' => '#0ea5e9',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'محمود علي',
            'phone' => '01099998888',
            'status' => 'active',
        ]);

        $this->telehealthFeature = Feature::firstOrCreate(['key' => 'video-consultations'], [
            'name' => 'مكالمات الفيديو الطبية',
            'price' => 500.00,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);

        $this->storeFeature = Feature::firstOrCreate(['key' => 'clinic-store'], [
            'name' => 'متجر العيادة والمستلزمات الطبية',
            'price' => 350.00,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);

        $this->trackerFeature = Feature::firstOrCreate(['key' => 'health-tracker'], [
            'name' => 'تتبع الضغط والمؤشرات الحيوية',
            'price' => 200.00,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);
    }

    /**
     * @test
     */
    public function patient_is_blocked_from_telehealth_when_feature_disabled_for_clinic(): void
    {
        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/telehealth/video-call');

        $response->assertStatus(403);
        $response->assertSee('هذه الميزة غير مفعلة للعيادة');
    }

    /**
     * @test
     */
    public function patient_can_access_telehealth_when_feature_is_enabled_for_clinic(): void
    {
        ClinicFeature::create([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->telehealthFeature->id,
            'price' => 500.00,
            'is_enabled' => true,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/telehealth/video-call');

        $response->assertStatus(200);
    }

    /**
     * @test
     */
    public function patient_is_blocked_from_clinic_store_when_feature_disabled(): void
    {
        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/store');

        $response->assertStatus(403);
        $response->assertSee('هذه الميزة غير مفعلة للعيادة');
    }

    /**
     * @test
     */
    public function patient_can_access_clinic_store_when_feature_is_enabled(): void
    {
        ClinicFeature::create([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->storeFeature->id,
            'price' => 350.00,
            'is_enabled' => true,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/store');

        $response->assertStatus(200);
    }

    /**
     * The store is on hold: with the platform switch off nobody reaches it or
     * sees a link to it, even when the clinic has the feature turned on.
     *
     * @test
     */
    public function store_is_hidden_from_everyone_when_platform_switch_is_off(): void
    {
        config(['dlinic.store_enabled' => false]);

        ClinicFeature::create([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->storeFeature->id,
            'price' => 350.00,
            'is_enabled' => true,
            'is_active' => true,
        ]);

        $this->assertFalse($this->clinic->fresh()->hasFeature('clinic-store'));

        $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/store')
            ->assertNotFound();

        $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/store/orders-history')
            ->assertNotFound();

        $home = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/home');
        $home->assertOk();
        $home->assertDontSee('href="/mobile/store', false);

        $profile = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/profile');
        $profile->assertDontSee('/mobile/store/orders-history', false);
    }

    /**
     * @test
     */
    public function patient_is_blocked_from_blood_pressure_tracker_when_feature_disabled(): void
    {
        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/profile/blood-pressure');

        $response->assertStatus(403);
        $response->assertSee('هذه الميزة غير مفعلة للعيادة');
    }

    /**
     * @test
     */
    public function json_request_to_disabled_feature_returns_clean_403_json(): void
    {
        $response = $this->actingAs($this->patient, 'patient')
            ->withHeaders(['Accept' => 'application/json'])
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->getJson('/mobile/telehealth/video-call');

        $response->assertStatus(403);
        $response->assertJson([
            'success' => false,
            'code' => 'FEATURE_DISABLED',
            'feature' => 'video-consultations',
        ]);
    }
}
