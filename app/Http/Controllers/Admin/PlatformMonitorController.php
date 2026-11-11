<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicStaff;
use App\Models\DeviceToken;
use App\Models\Patient;
use App\Models\PlatformBroadcast;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\VideoCall\Models\VideoCall;

class PlatformMonitorController extends Controller
{
    public function devices()
    {
        $types = [Patient::class, \Modules\Patient\Models\Patient::class, ClinicStaff::class, \Modules\Clinic\Models\ClinicStaff::class];
        $tokens = DeviceToken::query();
        $stats = [
            'total' => (clone $tokens)->count(),
            'ios' => (clone $tokens)->where('platform', 'ios')->count(),
            'android' => (clone $tokens)->where('platform', 'android')->count(),
            'unknown' => (clone $tokens)->whereNull('platform')->count(),
        ];
        $recentTokens = DeviceToken::whereIn('tokenable_type', $types)->latest()->paginate(20);
        $campaigns = PlatformBroadcast::with('clinic')->latest()->paginate(10, ['*'], 'campaign_page');

        return view('admin.platform-monitor.devices', compact('stats', 'recentTokens', 'campaigns'));
    }

    public function telehealth()
    {
        $calls = VideoCall::withoutGlobalScopes();
        $active = (clone $calls)->where('status', 'ongoing')->count();
        $month = (clone $calls)->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
        $minutes = (clone $month)->whereNotNull('ended_at')->selectRaw('COALESCE(SUM(TIMESTAMPDIFF(MINUTE, started_at, ended_at)), 0) as total')->value('total') ?? 0;
        $monthlyByClinic = (clone $month)->whereNotNull('ended_at')->select('clinic_id')->selectRaw('COUNT(*) as calls_count, COALESCE(SUM(TIMESTAMPDIFF(MINUTE, started_at, ended_at)), 0) as minutes')->groupBy('clinic_id')->get()->keyBy('clinic_id');
        $clinics = Clinic::orderBy('name')->get(['id', 'name']);
        $recentCalls = (clone $calls)->with('clinic')->latest()->paginate(20);
        $monthlyCalls = (clone $month)->count();
        $disconnectRate = $monthlyCalls ? round((clone $month)->where('status', 'missed')->count() * 100 / $monthlyCalls, 1) : 0;

        return view('admin.platform-monitor.telehealth', compact('active', 'minutes', 'clinics', 'monthlyByClinic', 'recentCalls', 'disconnectRate'));
    }

    public function updateMode(Request $request, ClinicApp $clinicApp)
    {
        $data = $request->validate(['app_mode' => ['required', 'in:aggregator,white_label']]);
        $clinicApp->update($data);

        return back()->with('success', 'تم تحديث نمط التطبيق للعيادة.');
    }

    public function modes()
    {
        $clinics = ClinicApp::with('clinic')->orderBy('id')->paginate(20);

        return view('admin.platform-monitor.modes', compact('clinics'));
    }
}
