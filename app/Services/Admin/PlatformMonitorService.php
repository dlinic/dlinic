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
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Modules\VideoCall\Models\VideoCall;

class PlatformMonitorService
{
    public function devices(): array
    {
        $types = [Patient::class, LegacyPatient::class, ClinicStaff::class, LegacyClinicStaff::class];
        $tenantManager = app(TenantManager::class);

        $campaigns = PlatformBroadcast::with('clinic:id,name')
            ->select(['id', 'clinic_id', 'title', 'platform', 'tokens_count', 'status', 'created_at'])
            ->latest()
            ->paginate(10, ['*'], 'campaign_page');

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $agg = DeviceToken::query()
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN platform = 'ios' THEN 1 ELSE 0 END) as ios, SUM(CASE WHEN platform = 'android' THEN 1 ELSE 0 END) as android, SUM(CASE WHEN platform IS NULL THEN 1 ELSE 0 END) as unknown")
                ->first();

            $stats = [
                'total' => (int) ($agg->total ?? 0),
                'ios' => (int) ($agg->ios ?? 0),
                'android' => (int) ($agg->android ?? 0),
                'unknown' => (int) ($agg->unknown ?? 0),
            ];
            $recentTokens = DeviceToken::whereIn('tokenable_type', $types)
                ->select(['id', 'platform', 'tokenable_type', 'tokenable_id', 'created_at'])
                ->latest()
                ->paginate(20);

            return compact('stats', 'recentTokens', 'campaigns');
        }

        $stats = ['total' => 0, 'ios' => 0, 'android' => 0, 'unknown' => 0];
        $collectedTokens = collect();

        $tenantManager->forEachDatabase(function () use ($types, &$stats, &$collectedTokens): void {
            $agg = DeviceToken::query()
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN platform = 'ios' THEN 1 ELSE 0 END) as ios, SUM(CASE WHEN platform = 'android' THEN 1 ELSE 0 END) as android, SUM(CASE WHEN platform IS NULL THEN 1 ELSE 0 END) as unknown")
                ->first();

            $stats['total'] += (int) ($agg->total ?? 0);
            $stats['ios'] += (int) ($agg->ios ?? 0);
            $stats['android'] += (int) ($agg->android ?? 0);
            $stats['unknown'] += (int) ($agg->unknown ?? 0);

            $rows = DeviceToken::whereIn('tokenable_type', $types)
                ->select(['id', 'platform', 'tokenable_type', 'tokenable_id', 'created_at'])
                ->latest()
                ->limit(40)
                ->get();

            foreach ($rows as $row) {
                $collectedTokens->push($row);
            }
        });

        $sortedTokens = $collectedTokens->sortByDesc('created_at')->values();
        $perPage = 20;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $recentTokens = (new LengthAwarePaginator(
            $sortedTokens->slice(($page - 1) * $perPage, $perPage)->values(),
            $sortedTokens->count(),
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath()]
        ))->withQueryString();

        return compact('stats', 'recentTokens', 'campaigns');
    }

    public function telehealth(): array
    {
        $tenantManager = app(TenantManager::class);
        $clinics = Clinic::orderBy('name')->get(['id', 'name']);

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $calls = VideoCall::withoutGlobalScopes();
            $active = (clone $calls)->where('status', 'ongoing')->count();
            $month = (clone $calls)->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
            $diffMinutesExpr = $this->videoCallDiffMinutesExpression((new VideoCall())->getConnection()->getDriverName());
            $completedThisMonth = (clone $month)
                ->whereNotNull('started_at')
                ->whereNotNull('ended_at');
            $minutes = (int) ((clone $completedThisMonth)
                ->selectRaw("COALESCE(SUM({$diffMinutesExpr}), 0) as total")
                ->value('total') ?? 0);
            $monthlyByClinic = (clone $completedThisMonth)
                ->select('clinic_id')
                ->selectRaw("COUNT(*) as calls_count, COALESCE(SUM({$diffMinutesExpr}), 0) as minutes")
                ->groupBy('clinic_id')
                ->get()
                ->keyBy('clinic_id');
            $recentCalls = (clone $calls)->with('clinic:id,name')
                ->select(['id', 'clinic_id', 'patient_name', 'status', 'started_at', 'ended_at', 'created_at'])
                ->latest()
                ->paginate(20);
            $monthStats = (clone $month)
                ->selectRaw("COUNT(*) as total_calls, SUM(CASE WHEN status = 'missed' THEN 1 ELSE 0 END) as missed_calls")
                ->first();
            $monthlyCalls = (int) ($monthStats->total_calls ?? 0);
            $disconnectRate = $monthlyCalls ? round(((int) ($monthStats->missed_calls ?? 0)) * 100 / $monthlyCalls, 1) : 0;

            return compact('active', 'minutes', 'clinics', 'monthlyByClinic', 'recentCalls', 'disconnectRate');
        }

        $clinicsById = $clinics->keyBy('id');
        $active = 0;
        $minutes = 0;
        $monthlyCalls = 0;
        $missedCalls = 0;
        $monthlyByClinic = collect();
        $collectedCalls = collect();
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        $tenantManager->forEachDatabase(function () use (
            $clinicsById,
            $monthStart,
            $monthEnd,
            &$active,
            &$minutes,
            &$monthlyCalls,
            &$missedCalls,
            &$monthlyByClinic,
            &$collectedCalls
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
                $existing = $monthlyByClinic->get($row->clinic_id);
                if ($existing) {
                    $existing->calls_count = (int) $existing->calls_count + (int) $row->calls_count;
                    $existing->minutes = (int) $existing->minutes + (int) $row->minutes;
                } else {
                    $monthlyByClinic->put($row->clinic_id, (object) [
                        'clinic_id' => $row->clinic_id,
                        'calls_count' => (int) $row->calls_count,
                        'minutes' => (int) $row->minutes,
                    ]);
                }
            }

            $monthStats = (clone $month)
                ->selectRaw("COUNT(*) as total_calls, SUM(CASE WHEN status = 'missed' THEN 1 ELSE 0 END) as missed_calls")
                ->first();
            $monthlyCalls += (int) ($monthStats->total_calls ?? 0);
            $missedCalls += (int) ($monthStats->missed_calls ?? 0);

            $recent = (clone $calls)
                ->select(['id', 'clinic_id', 'patient_name', 'status', 'started_at', 'ended_at', 'created_at'])
                ->latest()
                ->limit(40)
                ->get();

            foreach ($recent as $call) {
                $call->setRelation('clinic', $clinicsById->get($call->clinic_id));
                $collectedCalls->push($call);
            }
        });

        $sortedCalls = $collectedCalls->sortBy([['created_at', 'desc'], ['id', 'desc']])->values();
        $perPage = 20;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $recentCalls = (new LengthAwarePaginator(
            $sortedCalls->slice(($page - 1) * $perPage, $perPage)->values(),
            $sortedCalls->count(),
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath()]
        ))->withQueryString();

        $disconnectRate = $monthlyCalls ? round($missedCalls * 100 / $monthlyCalls, 1) : 0;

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

        $clinicsById = Clinic::select(['id', 'name'])->get()->keyBy('id');
        $collected = collect();

        $tenantManager->forEachDatabase(function () use ($clinicsById, &$collected): void {
            $rows = ClinicApp::withoutGlobalScopes()
                ->select(['id', 'clinic_id', 'app_name', 'app_mode'])
                ->get();

            foreach ($rows as $row) {
                $row->setRelation('clinic', $clinicsById->get($row->clinic_id));
                $collected->push($row);
            }
        });

        $sorted = $collected->sortBy('clinic_id')->values();
        $perPage = 20;
        $page = LengthAwarePaginator::resolveCurrentPage();

        return (new LengthAwarePaginator(
            $sorted->slice(($page - 1) * $perPage, $perPage)->values(),
            $sorted->count(),
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath()]
        ))->withQueryString();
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
