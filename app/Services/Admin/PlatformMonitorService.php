<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicStaff as LegacyClinicStaff;
use App\Models\DeviceToken;
use App\Models\Patient as LegacyPatient;
use App\Models\PlatformBroadcast;
use App\Services\Tenancy\TenantManager;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Modules\VideoCall\Models\VideoCall;

class PlatformMonitorService
{
    public const DEVICE_STATS_CACHE_KEY = 'admin_platform_monitor_device_stats_v1';

    public const TELEHEALTH_STATS_CACHE_KEY = 'admin_platform_monitor_telehealth_stats_v1';

    public static function forgetDeviceStatsCache(): void
    {
        Cache::forget(self::DEVICE_STATS_CACHE_KEY.':single');
        Cache::forget(self::DEVICE_STATS_CACHE_KEY.':multi');
    }

    public static function forgetTelehealthStatsCache(): void
    {
        Cache::forget(self::TELEHEALTH_STATS_CACHE_KEY.':single');
        Cache::forget(self::TELEHEALTH_STATS_CACHE_KEY.':multi');
    }

    /**
     * @return array{total: int, ios: int, android: int, unknown: int}
     */
    private function getCachedDeviceStats(TenantManager $tenantManager): array
    {
        $isMultiDb = $tenantManager->isMultiDatabaseEnabled();
        $cacheKey = self::DEVICE_STATS_CACHE_KEY.':'.($isMultiDb ? 'multi' : 'single');

        return Cache::remember($cacheKey, 120, static function () use ($tenantManager, $isMultiDb): array {
            $stats = ['total' => 0, 'ios' => 0, 'android' => 0, 'unknown' => 0];
            $accumulate = static function () use (&$stats): void {
                $agg = DeviceToken::query()
                    ->selectRaw("COUNT(*) as total, SUM(CASE WHEN platform = 'ios' THEN 1 ELSE 0 END) as ios, SUM(CASE WHEN platform = 'android' THEN 1 ELSE 0 END) as android, SUM(CASE WHEN platform IS NULL THEN 1 ELSE 0 END) as unknown")
                    ->first();

                $stats['total'] += (int) ($agg->total ?? 0);
                $stats['ios'] += (int) ($agg->ios ?? 0);
                $stats['android'] += (int) ($agg->android ?? 0);
                $stats['unknown'] += (int) ($agg->unknown ?? 0);
            };

            if (! $isMultiDb) {
                $accumulate();

                return $stats;
            }

            $tenantManager->forEachDatabase($accumulate);

            return $stats;
        });
    }

    public function devices(): array
    {
        $types = [Patient::class, LegacyPatient::class, ClinicStaff::class, LegacyClinicStaff::class];
        $tenantManager = app(TenantManager::class);

        $campaigns = PlatformBroadcast::with('clinic:id,name')
            ->select(['id', 'clinic_id', 'title', 'platform', 'tokens_count', 'status', 'created_at'])
            ->latest()
            ->paginate(10, ['*'], 'campaign_page');

        $stats = $this->getCachedDeviceStats($tenantManager);

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $recentTokens = DeviceToken::whereIn('tokenable_type', $types)
                ->select(['id', 'platform', 'tokenable_type', 'tokenable_id', 'created_at'])
                ->latest()
                ->paginate(20);

            return compact('stats', 'recentTokens', 'campaigns');
        }

        $recentTokens = $tenantManager->paginateAcrossDatabases(
            queryFactory: static fn () => DeviceToken::query()
                ->whereIn('tokenable_type', $types)
                ->select(['id', 'platform', 'tokenable_type', 'tokenable_id', 'created_at']),
            perPage: 20,
            orderBy: [['created_at', 'desc'], ['id', 'desc']]
        );

        return compact('stats', 'recentTokens', 'campaigns');
    }

    /**
     * @return array{active: int, minutes: int, monthlyByClinic: \Illuminate\Support\Collection<int, object{clinic_id: int, calls_count: int, minutes: int}>, disconnectRate: float}
     */
    private function getCachedTelehealthStats(TenantManager $tenantManager): array
    {
        $isMultiDb = $tenantManager->isMultiDatabaseEnabled();
        $cacheKey = self::TELEHEALTH_STATS_CACHE_KEY.':'.($isMultiDb ? 'multi' : 'single');

        $cached = Cache::remember($cacheKey, 60, function () use ($tenantManager, $isMultiDb): array {
            $active = 0;
            $minutes = 0;
            $monthlyCalls = 0;
            $missedCalls = 0;
            $monthlyByClinicMap = [];
            $monthStart = now()->startOfMonth();
            $monthEnd = now()->endOfMonth();

            $accumulate = function () use (
                $monthStart,
                $monthEnd,
                &$active,
                &$minutes,
                &$monthlyCalls,
                &$missedCalls,
                &$monthlyByClinicMap
            ): void {
                $calls = VideoCall::withoutGlobalScopes();
                $active += (clone $calls)->where('status', 'ongoing')->count();
                $month = (clone $calls)->whereBetween('created_at', [$monthStart, $monthEnd]);
                $diffMinutesExpr = $this->videoCallDiffMinutesExpression((new VideoCall())->getConnection()->getDriverName());

                $completedThisMonth = (clone $month)
                    ->whereNotNull('started_at')
                    ->whereNotNull('ended_at');

                $minutes += (int) ((clone $completedThisMonth)
                    ->selectRaw("COALESCE(SUM({$diffMinutesExpr}), 0) as total")
                    ->value('total') ?? 0);

                $dbByClinic = (clone $completedThisMonth)
                    ->select('clinic_id')
                    ->selectRaw("COUNT(*) as calls_count, COALESCE(SUM({$diffMinutesExpr}), 0) as minutes")
                    ->groupBy('clinic_id')
                    ->get();

                foreach ($dbByClinic as $row) {
                    $cId = (int) $row->clinic_id;
                    if (! isset($monthlyByClinicMap[$cId])) {
                        $monthlyByClinicMap[$cId] = [
                            'clinic_id' => $cId,
                            'calls_count' => 0,
                            'minutes' => 0,
                        ];
                    }
                    $monthlyByClinicMap[$cId]['calls_count'] += (int) $row->calls_count;
                    $monthlyByClinicMap[$cId]['minutes'] += (int) $row->minutes;
                }

                $monthStats = (clone $month)
                    ->selectRaw("COUNT(*) as total_calls, SUM(CASE WHEN status = 'missed' THEN 1 ELSE 0 END) as missed_calls")
                    ->first();
                $monthlyCalls += (int) ($monthStats->total_calls ?? 0);
                $missedCalls += (int) ($monthStats->missed_calls ?? 0);
            };

            if (! $isMultiDb) {
                $accumulate();
            } else {
                $tenantManager->forEachDatabase($accumulate);
            }

            $disconnectRate = $monthlyCalls ? round($missedCalls * 100 / $monthlyCalls, 1) : 0.0;

            return [
                'active' => $active,
                'minutes' => $minutes,
                'monthlyByClinic' => array_values($monthlyByClinicMap),
                'disconnectRate' => (float) $disconnectRate,
            ];
        });

        return [
            'active' => (int) ($cached['active'] ?? 0),
            'minutes' => (int) ($cached['minutes'] ?? 0),
            'monthlyByClinic' => collect($cached['monthlyByClinic'] ?? [])
                ->map(static fn (array $row): object => (object) $row)
                ->keyBy('clinic_id'),
            'disconnectRate' => (float) ($cached['disconnectRate'] ?? 0.0),
        ];
    }

    public function telehealth(): array
    {
        $tenantManager = app(TenantManager::class);
        $clinics = app(ClinicService::class)->getDropdownOptions();
        $cachedStats = $this->getCachedTelehealthStats($tenantManager);
        $active = $cachedStats['active'];
        $minutes = $cachedStats['minutes'];
        $monthlyByClinic = $cachedStats['monthlyByClinic'];
        $disconnectRate = $cachedStats['disconnectRate'];

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $recentCalls = VideoCall::withoutGlobalScopes()
                ->with('clinic:id,name')
                ->select(['id', 'clinic_id', 'patient_name', 'status', 'started_at', 'ended_at', 'created_at'])
                ->latest()
                ->paginate(20);

            return compact('active', 'minutes', 'clinics', 'monthlyByClinic', 'recentCalls', 'disconnectRate');
        }

        $recentCalls = $tenantManager->paginateAcrossDatabases(
            queryFactory: static fn () => VideoCall::withoutGlobalScopes()
                ->select(['id', 'clinic_id', 'patient_name', 'status', 'started_at', 'ended_at', 'created_at']),
            perPage: 20,
            orderBy: [['created_at', 'desc'], ['id', 'desc']]
        );

        $pageClinicIds = $recentCalls->getCollection()->pluck('clinic_id')->filter()->unique()->values()->all();
        $clinicsById = $pageClinicIds !== []
            ? Clinic::select(['id', 'name'])->whereIn('id', $pageClinicIds)->get()->keyBy('id')
            : collect();
        foreach ($recentCalls->getCollection() as $call) {
            $call->setRelation('clinic', $clinicsById->get($call->clinic_id));
        }

        return compact('active', 'minutes', 'clinics', 'monthlyByClinic', 'recentCalls', 'disconnectRate');
    }

    public function updateMode(ClinicApp $clinicApp, string $mode): void
    {
        app(TenantManager::class)->runForClinicId(
            $clinicApp->clinic_id ? (int) $clinicApp->clinic_id : null,
            fn () => $clinicApp->update(['app_mode' => $mode])
        );
    }

    public function modes()
    {
        $tenantManager = app(TenantManager::class);

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            return ClinicApp::with('clinic:id,name')
                ->select(['id', 'clinic_id', 'app_name', 'app_mode'])
                ->orderBy('id')
                ->paginate(20);
        }

        $apps = $tenantManager->paginateAcrossDatabases(
            queryFactory: static fn () => ClinicApp::withoutGlobalScopes()
                ->select(['id', 'clinic_id', 'app_name', 'app_mode']),
            perPage: 20,
            orderBy: [['clinic_id', 'asc'], ['id', 'asc']]
        );

        $pageClinicIds = $apps->getCollection()->pluck('clinic_id')->filter()->unique()->values()->all();
        $clinicsById = $pageClinicIds !== []
            ? Clinic::select(['id', 'name'])->whereIn('id', $pageClinicIds)->get()->keyBy('id')
            : collect();

        foreach ($apps->getCollection() as $app) {
            $app->setRelation('clinic', $clinicsById->get($app->clinic_id));
        }

        return $apps;
    }

    protected function videoCallDiffMinutesExpression(string $driver): string
    {
        return match ($driver) {
            'sqlite' => "CAST((strftime('%s', ended_at) - strftime('%s', started_at)) / 60 AS INTEGER)",
            'pgsql' => 'FLOOR(EXTRACT(EPOCH FROM (ended_at - started_at)) / 60)',
            default => 'TIMESTAMPDIFF(MINUTE, started_at, ended_at)',
        };
    }
}
