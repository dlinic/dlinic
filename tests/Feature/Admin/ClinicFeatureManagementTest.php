<?php

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\Feature;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicFeatureManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Clinic $clinic;

    protected Feature $activeFeature;

    protected Feature $inactiveFeature;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);

        $specialty = Specialty::create([
            'name' => 'طب الأسنان',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. خالد سليم',
            'doctor_phone' => '01099887766',
            'name' => 'عيادة الأسنان الحديثة',
            'primary_color' => '#654321',
            'app_type' => 'workspace',
            'status' => 'active',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 year')),
        ]);

        // Active system feature in catalog
        $this->activeFeature = Feature::create([
            'name' => 'الحجز أونلاين',
            'key' => 'online_booking',
            'description' => 'ميزة حجز الكشوفات عبر الإنترنت للمرضى',
            'price' => 150.00,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);

        // Inactive system feature in catalog
        $this->inactiveFeature = Feature::create([
            'name' => 'الاستشارات المرئية',
            'key' => 'video_consultations',
            'description' => 'ميزة مكالمات الفيديو والاستشارات الطبية عن بعد',
            'price' => 300.00,
            'price_type' => 'monthly',
            'is_active' => false,
        ]);

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
    }

    /**
     * Test admin can view features flags page.
     */
    public function test_admin_can_view_features_flags_index(): void
    {
        $response = $this->actingAs($this->admin)
            ->get('/admin/clinic-features');

        $response->assertOk();
    }

    /**
     * Test admin can enable an active system feature for a clinic.
     */
    public function test_admin_can_enable_active_feature_for_clinic(): void
    {
        $data = [
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->activeFeature->id,
            'is_enabled' => 1,
            'price' => 120.00, // custom price
            'notes' => 'سعر مخصص للفرع الجديد',
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.clinic-features.toggle'), $data);

        $response->assertRedirect();
        $this->assertDatabaseHas('clinic_features', [
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->activeFeature->id,
            'is_enabled' => true,
            'price' => 120.00,
        ]);
    }

    /**
     * Test admin cannot enable a feature disabled system-wide.
     */
    public function test_admin_cannot_enable_system_disabled_feature(): void
    {
        $data = [
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->inactiveFeature->id,
            'is_enabled' => 1,
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.clinic-features.toggle'), $data);

        $response->assertSessionHasErrors(['feature_id']);
        $this->assertDatabaseMissing('clinic_features', [
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->inactiveFeature->id,
            'is_enabled' => true,
        ]);
    }

    /**
     * Test admin cannot disable a feature without providing notes/reason.
     */
    public function test_admin_cannot_disable_feature_without_notes(): void
    {
        // First enable the feature flag
        ClinicFeature::create([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->activeFeature->id,
            'is_enabled' => true,
            'price' => 150.00,
        ]);

        $data = [
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->activeFeature->id,
            'is_enabled' => 0,
            'notes' => '', // empty notes
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.clinic-features.toggle'), $data);

        $response->assertSessionHasErrors(['notes']);

        // Check it remains active
        $this->assertDatabaseHas('clinic_features', [
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->activeFeature->id,
            'is_enabled' => true,
        ]);
    }

    /**
     * Test admin can disable a feature when notes/reason is provided.
     */
    public function test_admin_can_disable_feature_with_notes(): void
    {
        // First enable the feature flag
        ClinicFeature::create([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->activeFeature->id,
            'is_enabled' => true,
            'price' => 150.00,
        ]);

        $data = [
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->activeFeature->id,
            'is_enabled' => 0,
            'notes' => 'تم تعطيل الميزة بناء على طلب الطبيب لعدم الحاجة إليها حالياً.',
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.clinic-features.toggle'), $data);

        $response->assertRedirect();
        $this->assertDatabaseHas('clinic_features', [
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->activeFeature->id,
            'is_enabled' => false,
            'notes' => 'تم تعطيل الميزة بناء على طلب الطبيب لعدم الحاجة إليها حالياً.',
        ]);
    }
}
