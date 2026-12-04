<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Middleware\EnsureDoctorAdminAccess;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Regression tests for the unauthenticated simulator preview bypass (C1).
 *
 * The simulator preview must never authenticate a guest as a real doctor
 * outside local/testing environments, regardless of ?simulator=1 or the
 * X-Simulator header.
 */
class EnsureDoctorAdminAccessSimulatorTest extends TestCase
{
    public function test_simulator_query_is_blocked_in_production(): void
    {
        app()->instance('env', 'production');

        $request = Request::create('/mobile/doctor-admin/patients?simulator=1&clinic_id=1', 'GET');
        $request->headers->set('Accept', 'application/json');

        $response = $this->runMiddleware($request);

        $this->assertSame(401, $response->getStatusCode());
    }

    public function test_simulator_header_is_blocked_in_production(): void
    {
        app()->instance('env', 'production');

        $request = Request::create('/mobile/doctor-admin/patients', 'GET');
        $request->headers->set('X-Simulator', 'true');
        $request->headers->set('Accept', 'application/json');

        $response = $this->runMiddleware($request);

        $this->assertSame(401, $response->getStatusCode());
    }

    public function test_production_guest_without_simulator_is_blocked(): void
    {
        app()->instance('env', 'production');

        $request = Request::create('/mobile/doctor-admin/patients', 'GET');
        $request->headers->set('Accept', 'application/json');

        $response = $this->runMiddleware($request);

        $this->assertSame(401, $response->getStatusCode());
    }

    public function test_simulator_preview_still_passes_in_local_environment(): void
    {
        app()->instance('env', 'local');

        $request = Request::create('/mobile/doctor-admin/patients?simulator=1&clinic_id=1', 'GET');

        $response = $this->runMiddleware($request);

        $this->assertSame('simulator-preview-passed', $response->getContent());
    }

    public function test_unit_test_environment_keeps_preview_for_existing_feature_tests(): void
    {
        // The default testing environment keeps the preview path so existing
        // feature tests relying on simulator preview continue to work.
        $request = Request::create('/mobile/doctor-admin/patients?simulator=1', 'GET');

        $response = $this->runMiddleware($request);

        $this->assertSame('simulator-preview-passed', $response->getContent());
    }

    private function runMiddleware(Request $request)
    {
        $middleware = new EnsureDoctorAdminAccess();

        return $middleware->handle($request, function () {
            return response('simulator-preview-passed');
        });
    }
}
