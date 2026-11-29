<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicStaff as LegacyClinicStaff;
use App\Models\DeviceToken;
use App\Models\Patient as LegacyPatient;
use App\Models\PlatformBroadcast;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Modules\VideoCall\Models\VideoCall;

class PlatformMonitorService
{
    public function devices(): array
    {
        $types = [Patient::class, LegacyPatient::class, ClinicStaff::class, LegacyClinicStaff::class];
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
        $campaigns = PlatformBroadcast::with('clinic:id,name')
            ->select(['id', 'clinic_id', 'title', 'platform', 'tokens_count', 'status', 'created_at'])
            ->latest()
            ->paginate(10, ['*'], 'campaign_page');

        return compact('stats', 'recentTokens', 'campaigns');
    }

    public function telehealth(): array
    {
        $calls = VideoCall::withoutGlobalScopes();
        $active = (clone $calls)->where('status', 'ongoing')->count();
        $month = (clone $calls)->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
        $driver = (new VideoCall())->getConnection()->getDriverName();
        $diffMinutesExpr = match ($driver) {
            'sqlite' => "CAST((strftime('%s', ended_at) - strftime('%s', started_at)) / 60 AS INTEGER)",
            'pgsql' => 'FLOOR(EXTRACT(EPOCH FROM (ended_at - started_at)) / 60)',
            default => 'TIMESTAMPDIFF(MINUTE, started_at, ended_at)',
        };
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
        $clinics = Clinic::orderBy('name')->get(['id', 'name']);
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

    public function updateMode(ClinicApp $clinicApp, string $mode): void
    {
        $clinicApp->update(['app_mode' => $mode]);
    }

    public function modes()
    {
        return ClinicApp::with('clinic:id,name')
            ->select(['id', 'clinic_id', 'app_name', 'app_mode'])
            ->orderBy('id')
            ->paginate(20);
    }
}
