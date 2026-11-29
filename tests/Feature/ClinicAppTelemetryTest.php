<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicAppCrashLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicAppTelemetryTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Clinic $clinic;
    protected ClinicApp $clinicApp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'name' => 'عيادة النخبة للعيون',
            'doctor_name' => 'د. خالد سليم',
            'doctor_phone' => '01033334444',
            'primary_color' => '#10b981',
            'status' => 'active',
            'app_type' => 'white_label',
        ]);

        $this->clinicApp = ClinicApp::create([
            'clinic_id' => $this->clinic->id,
            'app_name' => 'تطبيق عيادة النخبة',
            'primary_color' => '#10b981',
            'android_package_name' => 'com.nokhba.clinic',
            'ios_bundle_id' => 'com.nokhba.ios',
            'version' => '1.0.0',
            'build_number' => 1,
            'status' => 'published',
        ]);

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
    }

    /**
     * @test
     */
    public function client_app_can_report_version_and_build_id_telemetry(): void
    {
        $response = $this->postJson('/api/v1/clinic-app/telemetry', [
            'clinic_id'   => $this->clinic->id,
            'app_version' => '1.0.3',
            'build_id'    => '7',
            'platform'    => 'android',
            'device_info' => [
                'model' => 'Pixel 7',
                'os'    => 'Android 14',
            ],
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data'    => [
                'app_version' => '1.0.3',
                'build_id'    => '7',
                'recorded'    => true,
            ],
        ]);

        $this->clinicApp->refresh();
        $this->assertEquals('1.0.3', $this->clinicApp->last_reported_version);
        $this->assertEquals('7', $this->clinicApp->last_reported_build_id);
        $this->assertNotNull($this->clinicApp->last_telemetry_ping_at);
        $this->assertStringContainsString('Telemetry Ping: App v1.0.3 (Build #7)', $this->clinicApp->build_logs);
    }

    /**
     * @test
     */
    public function client_app_can_report_crash_and_attach_to_build_record(): void
    {
        $response = $this->postJson('/api/v1/clinic-app/crash-report', [
            'clinic_id'     => $this->clinic->id,
            'app_version'   => '1.0.3',
            'build_id'      => '7',
            'platform'      => 'android',
            'error_message' => 'NullPointerException in VideoSessionActivity',
            'stack_trace'   => "java.lang.NullPointerException: Attempt to invoke virtual method on null reference\n at com.nokhba.clinic.VideoSessionActivity.onCreate(VideoSessionActivity.java:42)",
            'device_info'   => ['sdk' => 34],
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('clinic_app_crash_logs', [
            'clinic_id'     => $this->clinic->id,
            'clinic_app_id' => $this->clinicApp->id,
            'app_version'   => '1.0.3',
            'build_id'      => '7',
            'error_message' => 'NullPointerException in VideoSessionActivity',
        ]);

        $this->clinicApp->refresh();
        $this->assertEquals(1, $this->clinicApp->crash_reports_count);
        $this->assertStringContainsString('CRASH REPORT: App v1.0.3 (Build #7)', $this->clinicApp->build_logs);
    }

    /**
     * @test
     */
    public function admin_can_view_central_telemetry_dashboard(): void
    {
        ClinicAppCrashLog::create([
            'clinic_app_id' => $this->clinicApp->id,
            'clinic_id'     => $this->clinic->id,
            'app_version'   => '1.0.0',
            'build_id'      => '1',
            'platform'      => 'android',
            'error_message' => 'Sample Network Timeout Exception',
            'status'        => 'open',
        ]);

        $response = $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinic-apps.telemetry'));

        $response->assertStatus(200);
        $response->assertSee('سجلات الأعطال والقياس عن بُعد (Crash Telemetry)');
        $response->assertSee('Sample Network Timeout Exception');
        $response->assertSee($this->clinic->name);
    }

    /**
     * @test
     */
    public function telemetry_rejects_missing_version_or_build_id(): void
    {
        $response = $this->postJson('/api/v1/clinic-app/telemetry', [
            'clinic_id' => $this->clinic->id,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['app_version', 'build_id']);
    }
}
