<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Modules\Clinic\Models\ClinicStaff; // App\Models\ClinicStaff extends it; app sign-ins come back as this class
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTelehealthParticipantAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $staff = auth('staff')->user();
        if (! $staff instanceof ClinicStaff) {
            $staff = app(\App\Services\Mobile\MobileBrowserSession::class)->resolveStaff($request);
        }
        if ($staff instanceof ClinicStaff && $staff->staff_type === 'doctor') {
            session(['active_clinic_id' => $staff->clinic_id, 'active_doctor_id' => $staff->id]);
            return $next($request);
        }

        return app(EnsureMobilePatientAccess::class)->handle($request, $next);
    }
}
