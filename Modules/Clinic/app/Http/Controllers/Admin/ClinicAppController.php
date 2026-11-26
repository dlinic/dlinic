<?php

namespace Modules\Clinic\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Clinic\Http\Requests\ClinicAppRequest;
use Modules\Clinic\Http\Requests\UpdateAppBuildPlatformRequest;
use Modules\Clinic\Http\Requests\UpdateAppPublishingStatusRequest;
use Modules\Clinic\Http\Requests\UpdateClinicAppCrashStatusRequest;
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

        $clinics = Clinic::select(['id', 'name', 'doctor_name'])->orderBy('name')->get();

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
    public function triggerBuild(ClinicApp $clinic_app, UpdateAppBuildPlatformRequest $request)
    {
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
    public function updatePublishingStatus(UpdateAppPublishingStatusRequest $request, ClinicApp $clinic_app)
    {
        $this->clinicAppService->updatePublishingStatus($clinic_app, $request->validated());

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
            'clinic:id,name,slug,doctor_name,app_type,primary_color,secondary_color,logo,description,status',
            'crashLogs' => fn ($q) => $q->select([
                'id', 'clinic_app_id', 'app_version', 'build_id', 'platform',
                'error_message', 'stack_trace', 'created_at',
            ])->latest()->limit(20),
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
        $crashes = \Modules\Clinic\Models\ClinicAppCrashLog::select([
            'id', 'clinic_app_id', 'clinic_id', 'app_version', 'build_id',
            'platform', 'error_message', 'status', 'device_info', 'stack_trace', 'created_at',
        ])
            ->with(['clinicApp:id,app_name', 'clinic:id,name'])
            ->latest()
            ->paginate(15);

        $appsWithTelemetry = ClinicApp::select([
            'id', 'clinic_id', 'app_name', 'version',
            'last_reported_version', 'last_reported_build_id',
            'last_telemetry_ping_at', 'crash_reports_count',
        ])
            ->with('clinic:id,name')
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
    public function updateCrashStatus(UpdateClinicAppCrashStatusRequest $request, int $id): \Illuminate\Http\RedirectResponse
    {
        $crash = \Modules\Clinic\Models\ClinicAppCrashLog::findOrFail($id);
        $crash->update(['status' => $request->validated('status')]);

        return redirect()->back()
            ->with('success', 'تم تحديث حالة تقرير العطل بنجاح.');
    }
}
