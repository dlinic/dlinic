<?php

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\DeviceToken;
use App\Models\Patient;
use App\Models\PlatformBroadcast;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PlatformBroadcastManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'broadcasting.default' => 'null',
            'services.fcm.project_id' => null,
            'services.fcm.credentials_file' => null,
            'services.fcm.credentials_json' => null,
            'services.fcm.client_email' => null,
            'services.fcm.private_key' => null,
            'services.fcm.server_key' => null,
        ]);

        Http::fake();

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);

        $this->admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);

        $specialty = Specialty::create([
            'name' => 'طب الأطفال',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. حسام عيسى',
            'doctor_phone' => '01011223344',
            'name' => 'عيادة الأمل التخصصية',
            'primary_color' => '#123456',
            'app_type' => 'white_label',
            'status' => 'active',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 year')),
        ]);
    }

    public function test_guest_cannot_access_platform_broadcasts(): void
    {
        $response = $this->get('/admin/platform-broadcasts');
        $response->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_platform_broadcasts_index_and_stats(): void
    {
        $response = $this->actingAs($this->admin, 'web')->get('/admin/platform-broadcasts');

        $response->assertStatus(200);
        $response->assertViewIs('admin.broadcasts.index');
        $response->assertSee(__('admin.broadcasts.index_header'));
    }

    public function test_admin_can_view_create_broadcast_page(): void
    {
        $response = $this->actingAs($this->admin, 'web')->get('/admin/platform-broadcasts/create');

        $response->assertStatus(200);
        $response->assertViewIs('admin.broadcasts.create');
        $response->assertSee(__('admin.broadcasts.create_header'));
    }

    public function test_admin_can_send_broadcast_to_all_users(): void
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض تجريبي',
            'phone' => '01099887766',
        ]);

        DeviceToken::create([
            'tokenable_type' => Patient::class,
            'tokenable_id' => $patient->id,
            'token' => 'fcm_token_patient_123',
            'platform' => 'android',
        ]);

        $payload = [
            'title' => 'تنبيه صيانة دورية',
            'message' => 'سيتم إيقاف الخدمة لمدة 15 دقيقة الليلة لإجراء ترقية حيوية.',
            'target_audience' => 'all',
            'platform' => 'all',
        ];

        $response = $this->actingAs($this->admin, 'web')
            ->post('/admin/platform-broadcasts', $payload);

        $response->assertRedirect('/admin/platform-broadcasts');

        $this->assertDatabaseHas('platform_broadcasts', [
            'title' => 'تنبيه صيانة دورية',
            'target_audience' => 'all',
            'status' => 'completed',
        ]);
    }

    public function test_admin_can_send_broadcast_targeted_to_clinic(): void
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض العيادة',
            'phone' => '01055554444',
        ]);

        DeviceToken::create([
            'tokenable_type' => Patient::class,
            'tokenable_id' => $patient->id,
            'token' => 'fcm_token_clinic_patient_99',
            'platform' => 'android',
        ]);

        $payload = [
            'title' => 'عرض خاص بمرضى عيادة الأمل',
            'message' => 'خصم 20% على كشوفات طب الأطفال طوال الأسبوع.',
            'target_audience' => 'clinic',
            'clinic_id' => $this->clinic->id,
            'platform' => 'android',
        ];

        $response = $this->actingAs($this->admin, 'web')
            ->post('/admin/platform-broadcasts', $payload);

        $response->assertRedirect('/admin/platform-broadcasts');

        $this->assertDatabaseHas('platform_broadcasts', [
            'title' => 'عرض خاص بمرضى عيادة الأمل',
            'clinic_id' => $this->clinic->id,
        ]);
    }

    public function test_non_clinic_broadcast_discards_a_stale_clinic_selection(): void
    {
        $this->actingAs($this->admin, 'web')->post('/admin/platform-broadcasts', [
            'title' => 'All patients', 'message' => 'Platform notice',
            'target_audience' => 'patients', 'clinic_id' => $this->clinic->id, 'platform' => 'all',
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/platform-broadcasts');
        $this->assertDatabaseHas('platform_broadcasts', [
            'title' => 'All patients', 'target_audience' => 'patients', 'clinic_id' => null,
        ]);
    }

    public function test_broadcast_validation_requires_title_and_message(): void
    {
        $response = $this->actingAs($this->admin, 'web')
            ->post('/admin/platform-broadcasts', [
                'target_audience' => 'all',
                'platform' => 'all',
            ]);

        $response->assertSessionHasErrors(['title', 'message']);
    }

    public function test_admin_can_view_broadcast_details(): void
    {
        $broadcast = PlatformBroadcast::create([
            'user_id' => $this->admin->id,
            'title' => 'إشعار ترحيبي',
            'message' => 'مرحباً بكم في منصة MyClinic',
            'target_audience' => 'all',
            'platform' => 'all',
            'tokens_count' => 5,
            'status' => 'completed',
        ]);

        $response = $this->actingAs($this->admin, 'web')
            ->get("/admin/platform-broadcasts/{$broadcast->id}");

        $response->assertStatus(200);
        $response->assertSee('إشعار ترحيبي');
        $response->assertSee('مرحباً بكم في منصة MyClinic');
    }
}
