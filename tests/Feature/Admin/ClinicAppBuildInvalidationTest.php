<?php

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Clinic\Services\ClinicAppService;
use Tests\TestCase;

/**
 * Regression test for stale build artifacts (M6):
 * editing build-relevant white-label config after a successful build
 * must reset readiness and mark the stored artifact as superseded.
 */
class ClinicAppBuildInvalidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_editing_config_after_build_resets_status_and_marks_artifact_superseded(): void
    {
        $clinic = Clinic::create([
            'name' => 'عيادة إبطال البناء',
            'doctor_name' => 'د. فاتن رضا',
            'doctor_phone' => '01077774401',
            'slug' => 'build-invalidation-clinic',
            'primary_color' => '#0875D1',
            'status' => 'active',
            'app_type' => 'white_label',
        ]);

        $app = ClinicApp::create([
            'clinic_id' => $clinic->id,
            'app_mode' => 'white_label',
            'app_name' => 'تطبيق العيادة',
            'android_package_name' => 'com.myclinic.invalid',
            'ios_bundle_id' => 'com.myclinic.invalid.ios',
            'version' => '1.2.0',
            'build_number' => 3,
            'primary_color' => '#0875D1',
            'status' => 'ready',
            'build_artifacts' => [
                'build_number' => 3,
                'platform' => 'android',
            ],
        ]);

        app(ClinicAppService::class)->storeOrUpdate([
            'clinic_id' => $clinic->id,
            'app_name' => 'تطبيق العيادة المعدل',
            'android_package_name' => 'com.myclinic.invalid.new',
            'ios_bundle_id' => 'com.myclinic.invalid.ios',
            'version' => '1.2.0',
            'primary_color' => '#0875D1',
            'secondary_color' => '#E0F2FE',
        ]);

        $app->refresh();

        $this->assertSame('draft', $app->status, 'A config edit must invalidate build readiness.');
        $this->assertTrue((bool) ($app->build_artifacts['superseded'] ?? false), 'The old artifact must be marked superseded.');
        $this->assertStringContainsString('superseded', (string) $app->build_logs);
        $this->assertSame(3, (int) $app->build_number, 'Build number history is preserved.');
    }

    public function test_non_branding_edit_keeps_build_ready(): void
    {
        $clinic = Clinic::create([
            'name' => 'عيادة إبقاء البناء',
            'doctor_name' => 'د. فاتن رضا الثانية',
            'doctor_phone' => '01077774402',
            'slug' => 'build-keep-clinic',
            'primary_color' => '#0875D1',
            'status' => 'active',
            'app_type' => 'white_label',
        ]);

        ClinicApp::create([
            'clinic_id' => $clinic->id,
            'app_mode' => 'white_label',
            'app_name' => 'تطبيق العيادة الثانية',
            'android_package_name' => 'com.myclinic.keep',
            'ios_bundle_id' => 'com.myclinic.keep.ios',
            'version' => '1.2.0',
            'build_number' => 2,
            'primary_color' => '#0875D1',
            'secondary_color' => '#E0F2FE',
            'status' => 'ready',
            'store_description' => 'وصف قديم',
            'store_keywords' => 'كلمات قديمة',
        ]);

        app(ClinicAppService::class)->storeOrUpdate([
            'clinic_id' => $clinic->id,
            'app_name' => 'تطبيق العيادة الثانية',
            'android_package_name' => 'com.myclinic.keep',
            'ios_bundle_id' => 'com.myclinic.keep.ios',
            'version' => '1.2.0',
            'primary_color' => '#0875D1',
            'secondary_color' => '#E0F2FE',
            'store_description' => 'وصف متجر جديد فقط لا يمس البناء',
            'store_keywords' => 'كلمات جديدة',
        ]);

        $app = ClinicApp::withoutGlobalScopes()->where('clinic_id', $clinic->id)->first();

        $this->assertSame('ready', $app->fresh()->status, 'Store listing edits must not invalidate the build.');
    }

    public function test_build_requires_platform_identifiers_and_version(): void
    {
        $clinic = Clinic::create([
            'name' => 'عيادة بيانات ناقصة',
            'doctor_name' => 'د. ناقص بيانات',
            'doctor_phone' => '01077774403',
            'slug' => 'missing-build-requirements-clinic',
            'primary_color' => '#0875D1',
            'status' => 'active',
            'app_type' => 'white_label',
        ]);

        $app = ClinicApp::create([
            'clinic_id' => $clinic->id,
            'app_mode' => 'white_label',
            'app_name' => 'تطبيق بلا معرفات',
            // android_package_name + ios_bundle_id intentionally missing.
            'primary_color' => '#0875D1',
            'build_number' => 0,
            'status' => 'draft',
        ]);

        try {
            app(ClinicAppService::class)->triggerBuild($app, 'android');
            $this->fail('A build without package id and version must be rejected.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertStringContainsString('Package Name', collect($e->errors())->flatten()->first());
        }

        $app->refresh();
        $this->assertSame('draft', $app->status, 'A rejected build must not change status or burn a build number.');
        $this->assertSame(0, (int) $app->build_number);
    }

    public function test_stale_building_apps_are_reaped_back_to_draft(): void
    {
        $clinic = Clinic::create([
            'name' => 'عيادة بناء عالق',
            'doctor_name' => 'د. بناء عالق',
            'doctor_phone' => '01077774404',
            'slug' => 'stale-build-clinic',
            'primary_color' => '#0875D1',
            'status' => 'active',
            'app_type' => 'white_label',
        ]);

        $staleApp = ClinicApp::create([
            'clinic_id' => $clinic->id,
            'app_mode' => 'white_label',
            'app_name' => 'تطبيق عالق',
            'android_package_name' => 'com.myclinic.stale',
            'ios_bundle_id' => 'com.myclinic.stale.ios',
            'version' => '1.2.0',
            'build_number' => 4,
            'primary_color' => '#0875D1',
            'status' => 'building',
        ]);

        // Eloquent overwrites timestamps on create; force the stale marker directly.
        ClinicApp::withoutGlobalScopes()
            ->whereKey($staleApp->id)
            ->update(['updated_at' => now()->subHours(5)]);

        $freshApp = ClinicApp::create([
            'clinic_id' => $clinic->id,
            'app_mode' => 'white_label',
            'app_name' => 'تطبيق يبنى الآن',
            'android_package_name' => 'com.myclinic.fresh',
            'ios_bundle_id' => 'com.myclinic.fresh.ios',
            'version' => '1.2.0',
            'build_number' => 1,
            'primary_color' => '#0875D1',
            'status' => 'building',
        ]);

        $this->artisan('clinic-apps:reap-stale-builds', ['--hours' => 2])->assertSuccessful();

        $this->assertSame('draft', $staleApp->fresh()->status, 'A build stuck for hours must be reverted to draft.');
        $this->assertSame('building', $freshApp->fresh()->status, 'An in-flight build must not be touched.');
    }
}
