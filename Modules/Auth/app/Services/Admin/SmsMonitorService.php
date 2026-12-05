<?php

declare(strict_types=1);

namespace Modules\Auth\Services\Admin;

use App\Models\User;
use App\Services\ActivityLogService;
use App\Support\SchemaCache;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Jobs\RevokeBlockedPhoneTokensJob;
use Modules\Auth\Models\BlockedPhone;
use Modules\Auth\Models\PatientGlobalProfile;
use Modules\Auth\Models\PatientOtp;
use Modules\Auth\Services\UnifiedAuthService;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;

class SmsMonitorService
{
    public const METRICS_CACHE_KEY = 'admin_sms_monitor_metrics_v1';

    public static function forgetMetricsCache(): void
    {
        Cache::forget(self::METRICS_CACHE_KEY);
    }

    public function gatewayStatus(): array
    {
        return [
            'twilioConfigured' => !empty(config('services.twilio.sid')) && !empty(config('services.twilio.auth_token')),
            'ultramsgConfigured' => !empty(config('services.ultramsg.instance_id')) && !empty(config('services.ultramsg.token')),
        ];
    }

    public function metrics(): array
    {
        $cached = Cache::remember(self::METRICS_CACHE_KEY, 60, static function (): array {
            $todayOtps = $monthOtps = $usedOtps = $totalOtps = 0;
            $successRate = 0.0;
            $suspiciousNumbers = [];
            $blockedPhoneNumbers = [];

            if (SchemaCache::hasTable('patient_otps', (new PatientOtp())->getConnectionName())) {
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

                $rows = PatientOtp::select('phone', DB::raw('count(*) as attempts_count'), DB::raw('max(created_at) as last_attempt_at'))
                    ->where('created_at', '>=', now()->subHours(24))
                    ->groupBy('phone')
                    ->having('attempts_count', '>=', 3)
                    ->orderByDesc('attempts_count')
                    ->limit(20)
                    ->get();

                $suspiciousNumbers = $rows->map(static fn ($row): array => [
                    'phone' => (string) $row->phone,
                    'attempts_count' => (int) $row->attempts_count,
                    'last_attempt_at' => $row->last_attempt_at ? (string) $row->last_attempt_at : null,
                ])->all();

                $rawPhones = array_values(array_filter(array_column($suspiciousNumbers, 'phone')));
                if ($rawPhones !== [] && BlockedPhone::tableExists()) {
                    $lookupPhones = array_values(array_unique(array_merge(
                        ...array_map(static fn (string $p): array => BlockedPhone::lookupVariants($p), $rawPhones)
                    )));

                    $blockedPhoneNumbers = BlockedPhone::query()
                        ->whereIn('phone', $lookupPhones)
                        ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                        ->pluck('phone')
                        ->flip()
                        ->all();
                }
            }

            return compact('todayOtps', 'monthOtps', 'usedOtps', 'totalOtps', 'successRate', 'suspiciousNumbers', 'blockedPhoneNumbers');
        });

        return [
            'todayOtps' => (int) ($cached['todayOtps'] ?? 0),
            'monthOtps' => (int) ($cached['monthOtps'] ?? 0),
            'usedOtps' => (int) ($cached['usedOtps'] ?? 0),
            'totalOtps' => (int) ($cached['totalOtps'] ?? 0),
            'successRate' => (float) ($cached['successRate'] ?? 0.0),
            'suspiciousNumbers' => collect($cached['suspiciousNumbers'] ?? [])->map(static fn (array $row): object => (object) $row),
            'blockedPhoneNumbers' => collect($cached['blockedPhoneNumbers'] ?? []),
        ];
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
        self::forgetMetricsCache();

        app(ActivityLogService::class)->log(
            clinicId: null,
            action: 'sms_monitor.phone_blocked',
            description: "تم حظر رقم الهاتف ({$phone}) ومنعه من الـ OTP والوصول.",
            subject: null,
            causerType: $actorId ? User::class : null,
            causerId: $actorId,
            result: 'success',
            metadata: [
                'phone' => $phone,
                'reason' => $data['reason'] ?? null,
                'expires_at' => $expiresAt?->toIso8601String(),
            ]
        );

        return $phone;
    }

    public function unblockPhone(int $id, ?int $actorId = null): string
    {
        $blocked = BlockedPhone::findOrFail($id);
        $phone = $blocked->phone;
        $blocked->delete();
        self::forgetMetricsCache();

        $resolvedActorId = $actorId ?? auth('web')->id();
        app(ActivityLogService::class)->log(
            clinicId: null,
            action: 'sms_monitor.phone_unblocked',
            description: "تم فك الحظر عن رقم الهاتف ({$phone}).",
            subject: null,
            causerType: $resolvedActorId ? User::class : null,
            causerId: $resolvedActorId,
            result: 'success',
            metadata: ['phone' => $phone]
        );

        return $phone;
    }

    private function revokeSessionsForPhone(string $phone): void
    {
        $globalModel = new PatientGlobalProfile();
        $globalConn = $globalModel->getConnectionName();
        $globalIds = PatientGlobalProfile::query()->where('phone', $phone)->pluck('id');

        if ($globalIds->isNotEmpty()) {
            $globalTypes = array_values(array_unique([
                $globalModel->getMorphClass(),
                PatientGlobalProfile::class,
            ]));

            $globalIds->chunk(500)->each(function ($chunk) use ($globalConn, $globalTypes): void {
                DB::connection($globalConn)
                    ->table('personal_access_tokens')
                    ->whereIn('tokenable_type', $globalTypes)
                    ->whereIn('tokenable_id', $chunk->all())
                    ->delete();
            });
        }

        if (config('tenancy.multi_database', true) && config('database.default') !== 'sqlite' && ! app()->runningUnitTests()) {
            RevokeBlockedPhoneTokensJob::dispatch($phone);

            return;
        }

        $this->revokeTenantTokens($phone);
    }

    public function revokeTenantTokens(string $phone): void
    {
        $this->deleteTokensForModel(ClinicStaff::class, [ClinicStaff::class, \App\Models\ClinicStaff::class], $phone);
        $this->deleteTokensForModel(Patient::class, [Patient::class, \App\Models\Patient::class], $phone);
    }

    /**
     * Bulk-delete Sanctum tokens for all matching tenant records without loading full models.
     *
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $modelClass
     * @param  array<int, string>  $morphTypes
     */
    private function deleteTokensForModel(string $modelClass, array $morphTypes, string $phone): void
    {
        $model = new $modelClass();
        $ids = $modelClass::withoutGlobalScopes()->where('phone', $phone)->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        $resolvedTypes = array_values(array_unique(array_merge([$model->getMorphClass()], $morphTypes)));
        $connection = $model->getConnectionName();

        $ids->chunk(500)->each(function ($chunk) use ($connection, $resolvedTypes): void {
            DB::connection($connection)
                ->table('personal_access_tokens')
                ->whereIn('tokenable_type', $resolvedTypes)
                ->whereIn('tokenable_id', $chunk->all())
                ->delete();
        });
    }
}
