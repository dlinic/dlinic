<?php

namespace Tests\Unit\Middleware;

use App\Http\Middleware\EnsureNativeAppRequest;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * On the phone, tapping "download" on a prescription or lab result sends a plain
 * request without the app's headers. The app-only page used to answer it with 404.
 */
class NativeAppDownloadExemptionTest extends TestCase
{
    private function statusFor(string $path): int
    {
        $this->app['env'] = 'production';
        config(['nativephp-internal.running' => false, 'clinicapps.public_site_url' => '']);

        $request = Request::create($path, 'GET', [], [], [], [
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (Linux; Android 17; SM-A356E; wv) AppleWebKit/537.36 Chrome/158.0 Mobile Safari/537.36',
        ]);

        return (new EnsureNativeAppRequest())
            ->handle($request, fn () => response('passed', 200))
            ->getStatusCode();
    }

    public function test_medical_file_downloads_pass_without_app_headers(): void
    {
        $this->assertSame(200, $this->statusFor('/mobile/profile/prescriptions/5/download'));
        $this->assertSame(200, $this->statusFor('/mobile/profile/lab-reports/7/download'));
    }

    public function test_other_app_screens_still_get_the_app_only_page(): void
    {
        $this->assertSame(404, $this->statusFor('/mobile/profile/prescriptions'));
        $this->assertSame(404, $this->statusFor('/mobile/profile/prescriptions/5/download/extra'));
    }
}
