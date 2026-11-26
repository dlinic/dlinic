<?php

declare(strict_types=1);

namespace Modules\Auth\Services\Admin;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Modules\Auth\Models\BlockedPhone;
use Modules\Auth\Models\PatientGlobalProfile;
use Modules\Auth\Models\PatientOtp;
use Modules\Auth\Services\UnifiedAuthService;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;

class SmsMonitorService
{
    public function gatewayStatus(): array
    {
        return [
            'twilioConfigured' => !empty(env('TWILIO_SID')) && !empty(env('TWILIO_AUTH_TOKEN')),
            'ultramsgConfigured' => !empty(env('ULTRAMSG_INSTANCE_ID')) && !empty(env('ULTRAMSG_TOKEN')),
        ];
    }

    public function metrics(): array
    {
        $todayOtps = $monthOtps = $usedOtps = $totalOtps = 0;
        $successRate = 0.0;
        $suspiciousNumbers = collect();
        $blockedPhoneNumbers = collect();

        if (Schema::hasTable('patient_otps')) {
            $agg = PatientOtp::query()
                ->selectRaw(
                    'COUNT(*) as total_otps, SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as today_otps, SUM(CASE WHEN created_at >= ? AND created_at <= ? THEN 1 ELSE 0 END) as month_otps, SUM(CASE WHEN is_used = 1 THEN 1 ELSE 0 END) as used_otps',
                    [now()->startOfDay(), now()->startOfMonth(), now()->endOfMonth()]
                )
                ->first();

            $totalOtps = (int) ($agg->total_otps ?? 0);
            $todayOtps = (int) ($agg->today_otps ?? 0);
            $monthOtps = (int) ($agg->month_otps ?? 0);
            $usedOtps = (int) ($agg->used_otps ?? 0);
            $successRate = $totalOtps > 0 ? round(($usedOtps / $totalOtps) * 100, 1) : 0.0;

            $suspiciousNumbers = PatientOtp::select('phone', DB::raw('count(*) as attempts_count'), DB::raw('max(created_at) as last_attempt_at'))
                ->where('created_at', '>=', now()->subHours(24))
                ->groupBy('phone')
                ->having('attempts_count', '>=', 3)
                ->orderByDesc('attempts_count')
                ->limit(20)
                ->get();

            $rawPhones = $suspiciousNumbers->pluck('phone')->filter()->all();
            if ($rawPhones !== [] && Schema::hasTable('blocked_phones')) {
                $normalizedPhones = array_map(static fn (string $p): string => (string) preg_replace('/[^\d+]/', '', $p), $rawPhones);
                $lookupPhones = array_values(array_unique(array_merge($rawPhones, $normalizedPhones)));

                $blockedPhoneNumbers = BlockedPhone::query()
                    ->whereIn('phone', $lookupPhones)
                    ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                    ->pluck('phone')
                    ->flip();
            }
        }

        return compact('todayOtps', 'monthOtps', 'usedOtps', 'totalOtps', 'successRate', 'suspiciousNumbers', 'blockedPhoneNumbers');
    }

    public function blockedPhones()
    {
        return BlockedPhone::select(['id', 'phone', 'reason', 'expires_at', 'created_at'])
            ->latest()
            ->paginate(15);
    }

    public function blockPhone(array $data, ?int $actorId): string
    {
        $expiresAt = !empty($data['expiry_days']) ? now()->addDays((int) $data['expiry_days']) : null;
        $phone = UnifiedAuthService::normalizePhone($data['phone']);

        BlockedPhone::updateOrCreate(
            ['phone' => $phone],
            ['reason' => $data['reason'], 'blocked_by' => $actorId, 'expires_at' => $expiresAt]
        );

        $this->revokeSessionsForPhone($phone);

        return $phone;
    }

    public function unblockPhone(int $id): string
    {
        $blocked = BlockedPhone::findOrFail($id);
        $phone = $blocked->phone;
        $blocked->delete();

        return $phone;
    }

    private function revokeSessionsForPhone(string $phone): void
    {
        $tenantManager = app(TenantManager::class);
        $clinics = Clinic::on(config('tenancy.central_connection', 'central'))
            ->select(['id', 'database_name'])
            ->get();

        try {
            PatientGlobalProfile::on(config('tenancy.central_connection', 'central'))
                ->where('phone', $phone)->get()->each(fn ($profile) => $profile->tokens()->delete());

            if (config('tenancy.multi_database', true) && !app()->runningUnitTests()) {
                foreach ($clinics as $clinic) {
                    try {
                        $tenantManager->setTenant($clinic);
                        $this->revokeTenantTokens($phone);
                    } catch (\Throwable $e) {
                        Log::warning('Unable to revoke blocked phone tokens for a tenant.', ['clinic_id' => $clinic->id]);
                    }
                }
            } else {
                $this->revokeTenantTokens($phone);
            }
        } finally {
            $tenantManager->forget();
        }
    }

    private function revokeTenantTokens(string $phone): void
    {
        ClinicStaff::withoutGlobalScopes()->where('phone', $phone)->get()->each(fn ($staff) => $staff->tokens()->delete());
        Patient::withoutGlobalScopes()->where('phone', $phone)->get()->each(fn ($patient) => $patient->tokens()->delete());
    }
}
