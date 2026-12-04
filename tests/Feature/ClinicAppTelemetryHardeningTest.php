<?php

namespace Tests\Feature;

use App\Models\Clinic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Clinic\Models\ClinicApp;
use Tests\TestCase;

/**
 * Regression tests for the unauthenticated clinic-app telemetry endpoint (H6):
 * no cross-clinic fallback writes, no forged build-log lines, and no
 * unbounded build_logs growth from anonymous callers.
 */
class ClinicAppTelemetryHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_telemetry_never_writes_to_another_clinics_app_row(): void
    {
        $clinicWithApp = Clinic::create([
            'name' => 'عيادة لها تطبيق',
            'doctor_name' => 'د. هالة فهمي',
            'doctor_phone' => '01033334455',
            'slug' => 'telemetry-clinic-with-app',
            'primary_color' => '#0284c7',
            'status' => 'active',
        ]);

        ClinicApp::create([
            'clinic_id' => $clinicWithApp->id,
            'app_mode' => 'workspace',
            'app_name' => 'تطبيق العيادة',
            'primary_color' => '#0284c7',
            'status' => 'draft',
        ]);

        $clinicWithoutApp = Clinic::create([
            'name' => 'عيادة بدون تطبيق',
            'doctor_name' => 'د. عمر حسان',
            'doctor_phone' => '01044445566',
            'slug' => 'telemetry-clinic-without-app',
            'primary_color' => '#0d9488',
            'status' => 'active',
        ]);

        $response = $this->postJson('/api/v1/clinic-app/telemetry', [
            'app_version' => '1.0.9',
            'build_id' => '9',
            'clinic_id' => $clinicWithoutApp->id,
            'platform' => 'android',
        ]);

        $response->assertOk();

        // No silent fallback into an unrelated clinic's app row.
        $this->assertFalse((bool) $response->json('data.recorded'), $response->getContent());

        $appRow = ClinicApp::withoutGlobalScopes()->where('clinic_id', $clinicWithApp->id)->first();
        $this->assertNotNull($appRow);
        $this->assertNull($appRow->last_reported_version);
        $this->assertNull($appRow->last_telemetry_ping_at);
    }

    public function test_telemetry_rejects_newlines_in_version_and_build_id(): void
    {
        $clinic = Clinic::create([
            'name' => 'عيادة حقن السجل',
            'doctor_name' => 'د. نبيل جاد',
            'doctor_phone' => '01055556677',
            'slug' => 'telemetry-log-injection-clinic',
            'primary_color' => '#7c3aed',
            'status' => 'active',
        ]);

        ClinicApp::create([
            'clinic_id' => $clinic->id,
            'app_mode' => 'workspace',
            'app_name' => 'تطبيق الحقن',
            'primary_color' => '#7c3aed',
            'status' => 'draft',
        ]);

        $response = $this->postJson('/api/v1/clinic-app/telemetry', [
            'app_version' => "1.0.0\n[FAKE BUILD] Gradle Build AAB: SUCCESS",
            'build_id' => '7',
            'clinic_id' => $clinic->id,
            'platform' => 'android',
        ]);

        $response->assertStatus(422);

        $appRow = ClinicApp::withoutGlobalScopes()->where('clinic_id', $clinic->id)->first();
        $this->assertStringNotContainsString(
            '[FAKE BUILD]',
            (string) $appRow->build_logs,
            'Caller-supplied text must never inject forged build log lines.'
        );
    }
}
