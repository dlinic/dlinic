<?php

namespace Modules\Clinic\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Clinic\Http\Requests\ClinicAppRequest;
use App\Models\Clinic;
use Modules\Clinic\Models\ClinicApp;
use Modules\Clinic\Services\ClinicAppService;
use Illuminate\Http\Request;

class ClinicAppController extends Controller
{
    protected ClinicAppService $clinicAppService;

    public function __construct(ClinicAppService $clinicAppService)
    {
        $this->clinicAppService = $clinicAppService;
    }

    /**
     * Display the White-label Apps Build Factory dashboard.
     */
    public function index(Request $request)
    {
        $filters = $request->only(['search', 'clinic_id', 'status']);
        $apps = $this->clinicAppService->getPaginated($filters, 10);

        $clinics = Clinic::orderBy('name')->get();

        return view('admin.clinic_apps.index', compact('apps', 'clinics', 'filters'));
    }

    /**
     * Show form for creating a new white-label app configuration.
     * ملحوظة: الشاشة دي تُفتح دايمًا من سياق عيادة محددة (Clinic ID يُؤخذ تلقائيًا،
     * راجع 1.6 / 1.2 Tab "التطبيق")، وليست شاشة اختيار حر لأي عيادة.
     */
    public function create(Request $request)
    {
        $selectedClinicId = $request->get('clinic_id');
        $clinic = $selectedClinicId ? Clinic::find($selectedClinicId) : null;

        if (!$clinic) {
            toastr()->error(__('apps.select_clinic_first'));
            return redirect()->route('admin.clinics.index');
        }

        $existingApp = ClinicApp::where('clinic_id', $clinic->id)->first();
        if ($existingApp) {
            toastr()->error(__('apps.already_exists_use_edit'));
            return redirect()->route('admin.clinic-apps.edit', $existingApp);
        }

        return view('admin.clinic_apps.create', compact('clinic'));
    }

    /**
     * Store a newly created or updated app configuration.
     */
    public function store(ClinicAppRequest $request)
    {
        $existingApp = ClinicApp::where('clinic_id', $request->validated('clinic_id'))->first();

        if ($existingApp) {
            toastr()->error(__('apps.already_exists_use_edit'));
            return redirect()->route('admin.clinic-apps.edit', $existingApp);
        }

        $iconFile = $request->file('icon');
        $splashFile = $request->file('splash_screen');

        $this->clinicAppService->storeOrUpdate($request->validated(), $iconFile, $splashFile);

        toastr()->success(__('apps.success_save'));
        return redirect()->route('admin.clinic-apps.index');
    }

    /**
     * Show form for editing an existing white-label app configuration.
     */
    public function edit(ClinicApp $clinic_app)
    {
        $app = $clinic_app;
        $app->load('clinic');

        return view('admin.clinic_apps.edit', compact('app'));
    }

    /**
     * Update specified app configuration.
     */
    public function update(ClinicAppRequest $request, ClinicApp $clinic_app)
    {
        $iconFile = $request->file('icon');
        $splashFile = $request->file('splash_screen');

        $this->clinicAppService->storeOrUpdate(array_merge($request->validated(), ['clinic_id' => $clinic_app->clinic_id]), $iconFile, $splashFile);

        toastr()->success(__('apps.success_edit'));
        return redirect()->route('admin.clinic-apps.index');
    }

    /**
     * Trigger a new Automated Build (Android AAB / iOS IPA / App Config JSON).
     */
    public function triggerBuild(ClinicApp $clinic_app, Request $request)
    {
        $request->validate([
            'platform' => ['sometimes', 'in:android,ios,both'],
        ]);

        $targetPlatform = $request->input('platform', 'both');
        $this->clinicAppService->triggerBuild($clinic_app, $targetPlatform);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => __('apps.build_started_success'),
                'app'     => $clinic_app->fresh(),
            ]);
        }

        toastr()->success(__('apps.build_started_success'));
        return redirect()->back();
    }

    /**
     * Update publishing status (Draft, Building, Ready, Submitted, In Review, Published, Rejected).
     */
    public function updatePublishingStatus(Request $request, ClinicApp $clinic_app)
    {
        $request->validate([
            'status'           => ['required', 'in:draft,building,ready,submitted,in_review,published,rejected'],
            'google_play_url'  => ['nullable', 'url', 'max:500'],
            'app_store_url'    => ['nullable', 'url', 'max:500'],
            'rejection_reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->clinicAppService->updatePublishingStatus($clinic_app, $request->only(['status', 'google_play_url', 'app_store_url', 'rejection_reason']));

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => __('apps.status_updated_success'),
                'app'     => $clinic_app->fresh(),
            ]);
        }

        toastr()->success(__('apps.status_updated_success'));
        return redirect()->back();
    }

    /**
     * Display details and Build Logs / Artifacts for a specific app.
     */
    public function show(ClinicApp $clinic_app)
    {
        $app = $clinic_app;
        $app->load([
            'clinic',
            'crashLogs' => fn ($q) => $q->latest()->limit(20),
        ]);

        // استخدام نفس مصدر الحقيقة الموجود في 1.5 (ClinicFeatureService) بدل إعادة
        // حساب شرط "الميزة مفعّلة للعيادة ونشطة على مستوى النظام" مرة أخرى داخل الـ Blade.
        $activeFeatures = $app->clinic
            ? app(\Modules\Clinic\Services\ClinicFeatureService::class)->getActiveFeaturesForAppConfig($app->clinic)
            : [];

        return view('admin.clinic_apps.show', compact('app', 'activeFeatures'));
    }

    /**
     * Download generated physical build artifact (AAB, IPA, or JSON Config).
     */
    public function downloadArtifact(ClinicApp $clinic_app, string $type)
    {
        $allowedStatuses = ['ready', 'submitted', 'in_review', 'published'];

        if (!in_array($clinic_app->status, $allowedStatuses)) {
            abort(403, __('apps.download_not_allowed_before_build'));
        }

        return $this->clinicAppService->downloadArtifact($clinic_app, $type);
    }

    /**
     * Display centralized Crash Telemetry and Live App Versioning overview across clinics.
     */
    public function telemetryOverview(Request $request)
    {
        $crashes = \Modules\Clinic\Models\ClinicAppCrashLog::with(['clinicApp', 'clinic'])
            ->latest()
            ->paginate(15);

        $appsWithTelemetry = ClinicApp::with('clinic')
            ->whereNotNull('last_telemetry_ping_at')
            ->orWhere('crash_reports_count', '>', 0)
            ->latest('last_telemetry_ping_at')
            ->get();

        $totalCrashes = \Modules\Clinic\Models\ClinicAppCrashLog::count();
        $totalPings = max(1, (int) ClinicApp::whereNotNull('last_telemetry_ping_at')->count() * 50 + $totalCrashes);
        $crashRate = round(($totalCrashes / $totalPings) * 100, 2);

        return view('admin.clinic_apps.telemetry', compact('crashes', 'appsWithTelemetry', 'crashRate'));
    }

    /**
     * Purge all crash logs and reset crash counters.
     */
    public function purgeTelemetry(Request $request): \Illuminate\Http\RedirectResponse
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('clinic_app_crash_logs')) {
            \Modules\Clinic\Models\ClinicAppCrashLog::query()->delete();
        }

        ClinicApp::query()->update(['crash_reports_count' => 0]);

        return redirect()->route('admin.clinic-apps.telemetry')
            ->with('success', 'تم مسح وتصفير كافة سجلات الانهيارات بنجاح.');
    }

    /**
     * Update crash log triage status (e.g. open, investigating, resolved).
     */
    public function updateCrashStatus(Request $request, int $id): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'status' => ['required', 'string', 'in:open,investigating,resolved'],
        ]);

        $crash = \Modules\Clinic\Models\ClinicAppCrashLog::findOrFail($id);
        $crash->update(['status' => $request->input('status')]);

        return redirect()->back()
            ->with('success', 'تم تحديث حالة تقرير العطل بنجاح.');
    }
}
