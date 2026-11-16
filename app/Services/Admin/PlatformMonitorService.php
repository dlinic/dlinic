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
        $tokens = DeviceToken::query();
        $stats = [
            'total' => (clone $tokens)->count(),
            'ios' => (clone $tokens)->where('platform', 'ios')->count(),
            'android' => (clone $tokens)->where('platform', 'android')->count(),
            'unknown' => (clone $tokens)->whereNull('platform')->count(),
        ];
        $recentTokens = DeviceToken::whereIn('tokenable_type', $types)->latest()->paginate(20);
        $campaigns = PlatformBroadcast::with('clinic')->latest()->paginate(10, ['*'], 'campaign_page');

        return compact('stats', 'recentTokens', 'campaigns');
    }

    public function telehealth(): array
    {
        $calls = VideoCall::withoutGlobalScopes();
        $active = (clone $calls)->where('status', 'ongoing')->count();
        $month = (clone $calls)->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
        $minutes = (clone $month)->whereNotNull('ended_at')
            ->selectRaw('COALESCE(SUM(TIMESTAMPDIFF(MINUTE, started_at, ended_at)), 0) as total')
            ->value('total') ?? 0;
        $monthlyByClinic = (clone $month)->whereNotNull('ended_at')->select('clinic_id')
            ->selectRaw('COUNT(*) as calls_count, COALESCE(SUM(TIMESTAMPDIFF(MINUTE, started_at, ended_at)), 0) as minutes')
            ->groupBy('clinic_id')->get()->keyBy('clinic_id');
        $clinics = Clinic::orderBy('name')->get(['id', 'name']);
        $recentCalls = (clone $calls)->with('clinic')->latest()->paginate(20);
        $monthlyCalls = (clone $month)->count();
        $disconnectRate = $monthlyCalls ? round((clone $month)->where('status', 'missed')->count() * 100 / $monthlyCalls, 1) : 0;

        return compact('active', 'minutes', 'clinics', 'monthlyByClinic', 'recentCalls', 'disconnectRate');
    }

    public function updateMode(ClinicApp $clinicApp, string $mode): void
    {
        $clinicApp->update(['app_mode' => $mode]);
    }

    public function modes()
    {
        return ClinicApp::with('clinic')->orderBy('id')->paginate(20);
    }
}
