<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicBilling;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Package;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClinicProfileTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected ClinicStaff $doctor;
    protected Package $package;
    protected Feature $feature;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name'      => 'طب وجراحة العيون',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id'    => $specialty->id,
            'name'            => 'عيادة النور للعيون',
            'doctor_name'     => 'د. حازم القاضي',
            'doctor_phone'    => '01011112222',
            'doctor_email'    => 'hazem@alnoor.com',
            'description'     => 'مركز متخصص في جراحات العيون وتصحيح الإبصار.',
            'primary_color'   => '#1E6BFF',
            'secondary_color' => '#E2E8F0',
            'slug'            => 'alnoor-eye-center',
            'status'          => 'active',
            'app_type'        => 'white_label',
            'starts_at'       => now()->toDateString(),
            'ends_at'         => now()->addMonths(6)->toDateString(),
        ]);

        $doctorRole = Role::create([
            'clinic_id'  => $this->clinic->id,
            'name'       => 'طبيب مالك',
            'is_default' => true,
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id'   => $this->clinic->id,
            'role_id'     => $doctorRole->id,
            'staff_type'  => 'doctor',
            'name'        => 'د. حازم القاضي',
            'phone'       => '01011112222',
            'password'    => bcrypt('password123'),
            'is_active'   => true,
        ]);

        $this->package = Package::create([
            'name'          => 'باقة التميز الطبي',
            'slug'          => 'excellence-package',
            'price'         => 3500.00,
            'billing_cycle' => 'monthly',
            'is_active'     => true,
        ]);

        ClinicBilling::create([
            'clinic_id'      => $this->clinic->id,
            'package_id'     => $this->package->id,
            'amount'         => 3500.00,
            'net_amount'     => 3500.00,
            'billing_cycle'  => 'monthly',
            'starts_at'      => now()->toDateString(),
            'ends_at'        => now()->addMonths(6)->toDateString(),
            'auto_renew'     => true,
            'payment_status' => 'paid',
        ]);

        $this->feature = Feature::create([
            'name'        => 'الاستشارات المرئية',
            'key'         => 'telehealth',
            'description' => 'كشف أونلاين عبر مكالمات الفيديو',
            'price'       => 0,
            'price_type'  => 'monthly',
            'is_active'   => true,
        ]);

        ClinicFeature::create([
            'clinic_id'  => $this->clinic->id,
            'feature_id' => $this->feature->id,
            'is_enabled' => true,
            'price'      => 0,
            'enabled_at' => now(),
        ]);
    }

    /**
     * Test retrieving clinic profile via API.
     */
    public function test_can_get_clinic_profile_with_subscription_and_enabled_features(): void
    {
        $token = $this->doctor->createToken('doctor-token', ['clinic:' . $this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/clinic/profile');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'clinic' => [
                        'id'            => $this->clinic->id,
                        'name'          => 'عيادة النور للعيون',
                        'primary_color' => '#1E6BFF',
                    ],
                    'subscription' => [
                        'package_name' => 'باقة التميز الطبي',
                        'is_read_only' => true,
                        'status'       => 'active',
                    ],
                    'permissions' => [
                        'can_edit' => true,
                    ],
                ],
            ]);

        $this->assertCount(1, $response->json('data.features'));
        $this->assertEquals('telehealth', $response->json('data.features.0.key'));
        $this->assertTrue($response->json('data.features.0.is_read_only'));
    }

    /**
     * Test doctor can update clinic profile and changes sync with ClinicApp and ActivityLog.
     */
    public function test_doctor_can_update_clinic_profile_and_syncs_with_master_dashboard(): void
    {
        $clinicApp = ClinicApp::create([
            'clinic_id'       => $this->clinic->id,
            'app_name'        => $this->clinic->name,
            'primary_color'   => $this->clinic->primary_color,
            'secondary_color' => $this->clinic->secondary_color,
            'status'          => 'draft',
        ]);

        $token = $this->doctor->createToken('doctor-token', ['clinic:' . $this->clinic->id])->plainTextToken;

        $payload = [
            'name'            => 'مستشفى النور التخصصي للعيون والليزك',
            'description'     => 'أكبر صرح طبي لجراحات العيون بالشرق الأوسط.',
            'primary_color'   => '#0D9488',
            'secondary_color' => '#F0FDFA',
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/clinic/profile', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'clinic' => [
                        'name'          => 'مستشفى النور التخصصي للعيون والليزك',
                        'primary_color' => '#0D9488',
                    ],
                    'synchronized_with_master' => true,
                ],
            ]);

        // Verify clinic database update
        $this->assertDatabaseHas('clinics', [
            'id'            => $this->clinic->id,
            'name'          => 'مستشفى النور التخصصي للعيون والليزك',
            'primary_color' => '#0D9488',
        ]);

        // Verify ClinicApp synchronization
        $this->assertDatabaseHas('clinic_apps', [
            'id'            => $clinicApp->id,
            'app_name'      => 'مستشفى النور التخصصي للعيون والليزك',
            'primary_color' => '#0D9488',
        ]);

        // Verify ActivityLog was recorded
        $this->assertDatabaseHas('activity_logs', [
            'clinic_id' => $this->clinic->id,
            'action'    => 'update_clinic_profile',
        ]);
    }

    /**
     * Test updating published clinic sets needs_update status for Master Dashboard.
     */
    public function test_updating_published_clinic_marks_app_as_needs_update(): void
    {
        $this->clinic->update([
            'app_store_status'   => 'published',
            'google_play_status' => 'published',
        ]);

        $token = $this->doctor->createToken('doctor-token', ['clinic:' . $this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/clinic/profile', [
                'name'          => 'عيادة النور المتطورة',
                'primary_color' => '#2563EB',
            ]);

        $response->assertStatus(200);

        $this->clinic->refresh();
        $this->assertEquals('needs_update', $this->clinic->app_store_status);
        $this->assertEquals('needs_update', $this->clinic->google_play_status);
    }

    /**
     * Test staff without permission is denied from updating clinic profile.
     */
    public function test_unauthorized_staff_without_permission_cannot_update_clinic_profile(): void
    {
        $staffRole = Role::create([
            'clinic_id'  => $this->clinic->id,
            'name'       => 'سكرتير استقبال',
            'is_default' => false,
        ]);

        $staff = ClinicStaff::create([
            'clinic_id'  => $this->clinic->id,
            'role_id'    => $staffRole->id,
            'staff_type' => 'secretary',
            'name'       => 'موظف الاستقبال',
            'phone'      => '01099998888',
            'password'   => bcrypt('password123'),
            'is_active'  => true,
        ]);

        $token = $staff->createToken('staff-token', ['clinic:' . $this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/clinic/profile', [
                'name'          => 'تعديل غير مصرح',
                'primary_color' => '#112233',
            ]);

        $response->assertStatus(403);
    }

    /**
     * Test staff with manage_clinic_settings permission can update clinic profile.
     */
    public function test_authorized_staff_with_manage_clinic_settings_can_update_clinic_profile(): void
    {
        $permission = Permission::firstOrCreate(
            ['key' => 'manage_clinic_settings'],
            ['name' => 'إدارة وتعديل الملف الشخصي للعيادة', 'is_active' => true]
        );

        $managerRole = Role::create([
            'clinic_id'  => $this->clinic->id,
            'name'       => 'مدير العيادة الإداري',
            'is_default' => false,
        ]);
        $managerRole->permissions()->attach($permission->id);

        $manager = ClinicStaff::create([
            'clinic_id'  => $this->clinic->id,
            'role_id'    => $managerRole->id,
            'staff_type' => 'secretary',
            'name'       => 'أ/ محمود الإداري',
            'phone'      => '01055554444',
            'password'   => bcrypt('password123'),
            'is_active'  => true,
        ]);

        $token = $manager->createToken('manager-token', ['clinic:' . $this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/clinic/profile', [
                'name'          => 'عيادة النور بعد التحديث الإداري',
                'primary_color' => '#3B82F6',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'clinic' => [
                        'name' => 'عيادة النور بعد التحديث الإداري',
                    ],
                ],
            ]);
    }

    /**
     * Test mobile Blade route is accessible.
     */
    public function test_mobile_blade_clinic_profile_screen_is_accessible(): void
    {
        $response = $this->get('/mobile/doctor-admin/clinic-profile');

        $response->assertStatus(200)
            ->assertSee('الملف الشخصي للعيادة')
            ->assertSee('حالة اشتراك العيادة')
            ->assertSee('قراءة فقط من داخل التطبيق')
            ->assertSee('الميزات المفعّلة للعيادة');
    }
}
