<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Auth\Models\BlockedPhone;
use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Auth\Models\PatientOtp;

class SmsMonitorController extends Controller
{
    /**
     * Display SMS gateway metrics, OTP consumption and anti-spam monitoring.
     */
    public function index(Request $request): View
    {
        // 1. Gateway status indicators
        $twilioConfigured = ! empty(env('TWILIO_SID')) && ! empty(env('TWILIO_AUTH_TOKEN'));
        $ultramsgConfigured = ! empty(env('ULTRAMSG_INSTANCE_ID')) && ! empty(env('ULTRAMSG_TOKEN'));

        // 2. Metrics calculation
        $todayOtps = 0;
        $monthOtps = 0;
        $usedOtps = 0;
        $totalOtps = 0;
        $successRate = 0.0;

        if (\Illuminate\Support\Facades\Schema::hasTable('patient_otps')) {
            $totalOtps = PatientOtp::count();
            $todayOtps = PatientOtp::whereDate('created_at', today())->count();
            $monthOtps = PatientOtp::whereMonth('created_at', now()->month)
                                   ->whereYear('created_at', now()->year)
                                   ->count();
            $usedOtps = PatientOtp::where('is_used', true)->count();
            $successRate = $totalOtps > 0 ? round(($usedOtps / $totalOtps) * 100, 1) : 0.0;
        }

        // 3. Suspicious phone detection (requiring >= 3 OTPs today)
        $suspiciousNumbers = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('patient_otps')) {
            $suspiciousNumbers = PatientOtp::select('phone', DB::raw('count(*) as attempts_count'), DB::raw('max(created_at) as last_attempt_at'))
                ->where('created_at', '>=', now()->subHours(24))
                ->groupBy('phone')
                ->having('attempts_count', '>=', 3)
                ->orderByDesc('attempts_count')
                ->limit(20)
                ->get();
        }

        // 4. Blocked numbers list
        $blockedPhones = BlockedPhone::latest()->paginate(15);

        return view('admin.sms_monitor.index', compact(
            'twilioConfigured',
            'ultramsgConfigured',
            'todayOtps',
            'monthOtps',
            'usedOtps',
            'totalOtps',
            'successRate',
            'suspiciousNumbers',
            'blockedPhones'
        ));
    }

    /**
     * Add a phone number to blacklist.
     */
    public function blockPhone(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'phone'       => ['required', 'string', 'max:30'],
            'reason'      => ['required', 'string', 'max:255'],
            'expiry_days' => ['nullable', 'integer', 'min:1'],
        ]);

        $expiresAt = ! empty($validated['expiry_days'])
            ? now()->addDays((int) $validated['expiry_days'])
            : null;

        $phone = \Modules\Auth\Services\UnifiedAuthService::normalizePhone($validated['phone']);
        BlockedPhone::updateOrCreate(
            ['phone' => $phone],
            [
                'reason'     => $validated['reason'],
                'blocked_by' => auth('web')->id(),
                'expires_at' => $expiresAt,
            ]
        );

        $this->revokeSessionsForPhone($phone);

        return redirect()->route('admin.sms-monitor.index')
            ->with('success', "تم حظر الرقم ({$phone}) ومنعه من تسجيل الدخول واستخدام الجلسات النشطة.");
    }

    /**
     * Remove a phone number from blacklist.
     */
    public function unblockPhone(int $id): RedirectResponse
    {
        $blocked = BlockedPhone::findOrFail($id);
        $phone = $blocked->phone;
        $blocked->delete();

        return redirect()->route('admin.sms-monitor.index')
            ->with('success', "تم فك الحظر عن الرقم ({$phone}) بنجاح.");
    }

    /** Revoke already issued mobile access tokens when a number is blocked. */
    private function revokeSessionsForPhone(string $phone): void
    {
        $tenantManager = app(\App\Services\Tenancy\TenantManager::class);
        $clinics = Clinic::on(config('tenancy.central_connection', 'central'))->get();

        try {
            \Modules\Auth\Models\PatientGlobalProfile::on(config('tenancy.central_connection', 'central'))
                ->where('phone', $phone)->get()->each(fn ($profile) => $profile->tokens()->delete());

            if (config('tenancy.multi_database', true) && ! app()->runningUnitTests()) {
                foreach ($clinics as $clinic) {
                    try {
                        $tenantManager->setTenant($clinic);
                        ClinicStaff::withoutGlobalScopes()->where('phone', $phone)->get()->each(fn ($staff) => $staff->tokens()->delete());
                        Patient::withoutGlobalScopes()->where('phone', $phone)->get()->each(fn ($patient) => $patient->tokens()->delete());
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning('Unable to revoke blocked phone tokens for a tenant.', ['clinic_id' => $clinic->id]);
                    }
                }
            } else {
                ClinicStaff::withoutGlobalScopes()->where('phone', $phone)->get()->each(fn ($staff) => $staff->tokens()->delete());
                Patient::withoutGlobalScopes()->where('phone', $phone)->get()->each(fn ($patient) => $patient->tokens()->delete());
            }
        } finally {
            $tenantManager->forget();
        }
    }
}
