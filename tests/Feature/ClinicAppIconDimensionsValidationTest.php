<?php

namespace Tests\Feature;

use App\Models\Clinic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Modules\Clinic\Http\Requests\ClinicAppRequest;
use Tests\TestCase;

/**
 * Regression test for icon/splash dimension validation (B4):
 * a low-resolution launcher icon (below the 1024x1024 store requirement)
 * must be rejected before it reaches a white-label build.
 */
class ClinicAppIconDimensionsValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_small_launcher_icon_is_rejected(): void
    {
        $clinic = $this->makeClinic();
        $request = ClinicAppRequest::create('/admin/clinic-apps', 'POST');
        $rules = $request->rules();

        $validator = Validator::make([
            'clinic_id' => $clinic->id,
            'app_name' => 'تطبيق اختبار الأبعاد',
            'primary_color' => '#0284c7',
            'android_package_name' => 'com.myclinic.dimensions',
            'ios_bundle_id' => 'com.myclinic.dimensions.ios',
            'version' => '1.0.0',
            'store_description' => 'وصف المتجر',
            'icon' => UploadedFile::fake()->image('icon.png', 64, 64),
            'splash_screen' => UploadedFile::fake()->image('splash.png', 2732, 2732),
        ], $rules);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('icon', $validator->errors()->toArray());
    }

    public function test_full_resolution_icon_and_splash_pass_validation(): void
    {
        $clinic = $this->makeClinic();
        $request = ClinicAppRequest::create('/admin/clinic-apps', 'POST');
        $rules = $request->rules();

        $validator = Validator::make([
            'clinic_id' => $clinic->id,
            'app_name' => 'تطبيق أبعاد سليمة',
            'primary_color' => '#0284c7',
            'android_package_name' => 'com.myclinic.dimensions.ok',
            'ios_bundle_id' => 'com.myclinic.dimensions.ok.ios',
            'version' => '1.0.0',
            'store_description' => 'وصف المتجر',
            'icon' => UploadedFile::fake()->image('icon.png', 1024, 1024),
            'splash_screen' => UploadedFile::fake()->image('splash.png', 2732, 2732),
        ], $rules);

        $this->assertFalse($validator->fails(), json_encode($validator->errors()->toArray(), JSON_UNESCAPED_UNICODE));
    }

    private function makeClinic(): Clinic
    {
        return Clinic::create([
            'name' => 'عيادة أبعاد التطبيق',
            'doctor_name' => 'د. أبعاد',
            'doctor_phone' => '01088880001',
            'slug' => 'icon-dimensions-clinic',
            'primary_color' => '#0284c7',
            'status' => 'active',
        ]);
    }
}
