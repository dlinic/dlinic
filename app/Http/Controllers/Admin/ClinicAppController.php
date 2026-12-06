<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Clinic\Http\Requests\ClinicAppRequest;
use Modules\Clinic\Http\Requests\PurgeTelemetryRequest;
use Modules\Clinic\Http\Requests\UpdateAppBuildPlatformRequest;
use Modules\Clinic\Http\Requests\UpdateAppPublishingStatusRequest;
use Modules\Clinic\Http\Requests\UpdateClinicAppCrashStatusRequest;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicAppCrashLog;
use App\Services\ActivityLogService;
use App\Services\Admin\ClinicAppService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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

        $clinics = app(\App\Services\Admin\ClinicService::class)->getDropdownOptions();
        $iosBuildSupported = $this->clinicAppService->isIosBuildSupported();

        return view('admin.clinic_apps.index', compact('apps', 'clinics', 'filters', 'iosBuildSupported'));
    }

    /**
     * Show form for creating a new white-label app configuration.
     * ملحوظة: الشاشة دي تُفتح دايمًا من سياق عيادة محددة (Clinic ID يُؤخذ تلقائيًا،
     * راجع 1.6 / 1.2 Tab "التطبيق")، وليست شاشة اختيار حر لأي عيادة.
     */
    public function create(Request $request)
    {
        $selectedClinicId = $request->get('clinic_id');
        $clinic = $selectedClinicId
            ? Clinic::select(['id', 'name', 'doctor_name', 'primary_color', 'secondary_color', 'database_name'])->find($selectedClinicId)
            : null;

        if (!$clinic) {
            toastr()->error(__('apps.select_clinic_first'));
            return redirect()->route('admin.clinics.index');
        }

        $existingApp = app(TenantManager::class)->runInDatabase(
            $clinic->getDatabaseName(),
            fn () => ClinicApp::where('clinic_id', $clinic->id)->select(['id', 'clinic_id'])->first()
        );
        if ($existingApp) {
            toastr()->error(__('apps.already_exists_use_edit'));
            return redirect()->route('admin.clinic-apps.edit', ['clinic_app' => $existingApp, 'clinic_id' => $clinic->id]);
        }

        return view('admin.clinic_apps.create', compact('clinic'));
    }

    /**
     * Store a newly created or updated app configuration.
     */
    public function store(ClinicAppRequest $request)
    {
        $clinicId = (int) $request->validated('clinic_id');
        $existingApp = app(TenantManager::class)->runForClinicId(
            $clinicId,
            fn () => ClinicApp::where('clinic_id', $clinicId)->select(['id', 'clinic_id'])->first()
        );

        if ($existingApp) {
            toastr()->error(__('apps.already_exists_use_edit'));
            return redirect()->route('admin.clinic-apps.edit', ['clinic_app' => $existingApp, 'clinic_id' => $clinicId]);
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
        $app->load('clinic:id,name,doctor_name');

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
        $updatedApp = $this->clinicAppService->triggerBuild($clinic_app, $targetPlatform);

        $message = $updatedApp->status === 'building'
            ? __('apps.build_queued_success')
            : (! empty(($updatedApp->build_artifacts ?? [])['simulated']) ? __('apps.simulated_build_notice') : __('apps.build_started_success'));

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'app'     => $updatedApp,
            ]);
        }

        toastr()->success($message);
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
            'clinic:id,name,slug,doctor_name,app_type,database_name,primary_color,secondary_color,logo,description,status',
            'crashLogs' => fn ($q) => $q->when(! \App\Support\AdminAccess::allows(auth('web')->user(), 'admin.telemetry.view'), fn ($q) => $q->whereRaw('1 = 0'))->select([
                'id', 'clinic_app_id', 'app_version', 'build_id', 'platform',
                'error_message', 'stack_trace', 'created_at',
            ])->latest()->limit(20),
        ]);

        // Load active features from the clinic's active tenant database via ClinicFeatureService
        $activeFeatures = \App\Support\AdminAccess::allows(auth('web')->user(), 'admin.clinic-features.view') && $app->clinic
            ? app(\App\Services\Admin\ClinicFeatureService::class)->getActiveFeaturesForAppConfig($app->clinic)
            : [];
        $iosBuildSupported = $this->clinicAppService->isIosBuildSupported();

        return view('admin.clinic_apps.show', compact('app', 'activeFeatures', 'iosBuildSupported'));
    }

    /**
     * Download generated physical build artifact (AAB, IPA, or JSON Config).
     */
    public function downloadArtifact(ClinicApp $clinic_app, string $type)
    {
        $allowedStatuses = ['ready', 'submitted', 'in_review', 'published'];
        $artifacts = $clinic_app->build_artifacts ?? [];
        $partialBuild = $clinic_app->status === 'failed'
            && (int) ($artifacts['build_number'] ?? 0) === (int) $clinic_app->build_number
            && ! empty($artifacts['failed_platforms']);

        if (! in_array($clinic_app->status, $allowedStatuses, true) && ! $partialBuild) {
            abort(403, __('apps.download_not_allowed_before_build'));
        }

        return $this->clinicAppService->downloadArtifact($clinic_app, $type);
    }

    /**
     * Display centralized Crash Telemetry and Live App Versioning overview across clinics.
     */
    public function telemetryOverview(Request $request)
    {
        $tenantManager = app(TenantManager::class);

        $crashes = \App\Models\ClinicAppCrashLog::select([
            'id', 'clinic_app_id', 'clinic_id', 'app_version', 'build_id',
            'platform', 'error_message', 'status', 'device_info', 'created_at',
        ])
            ->selectRaw("CASE WHEN stack_trace IS NOT NULL AND stack_trace != '' THEN 1 ELSE 0 END as has_stack_trace")
            ->with(['clinic:id,name'])
            ->latest()
            ->simplePaginate(15)
            ->withQueryString();

        $pingedAppsCount = 0;

        $appsWithTelemetry = $tenantManager->paginateAcrossDatabases(
            queryFactory: static fn () => ClinicApp::withoutGlobalScopes()
                ->select([
                    'id', 'clinic_id', 'app_name', 'version',
                    'last_reported_version', 'last_reported_build_id',
                    'last_telemetry_ping_at', 'crash_reports_count',
                ])
                ->where(function ($q): void {
                    $q->whereNotNull('last_telemetry_ping_at')
                        ->orWhere('crash_reports_count', '>', 0);
                }),
            perPage: 15,
            orderBy: [['last_telemetry_ping_at', 'desc'], ['id', 'desc']],
            onDatabase: static function () use (&$pingedAppsCount): void {
                $pingedAppsCount += ClinicApp::withoutGlobalScopes()
                    ->whereNotNull('last_telemetry_ping_at')
                    ->count();
            },
            pageName: 'apps_page'
        );

        $pageClinicIds = $appsWithTelemetry->getCollection()->pluck('clinic_id')->filter()->unique()->values()->all();
        $clinicsById = $pageClinicIds !== []
            ? Clinic::select(['id', 'name'])->whereIn('id', $pageClinicIds)->get()->keyBy('id')
            : collect();

        $appsByClinicAndId = [];
        foreach ($appsWithTelemetry->getCollection() as $dbApp) {
            $dbApp->setRelation('clinic', $clinicsById->get($dbApp->clinic_id));
            $appsByClinicAndId["{$dbApp->clinic_id}:{$dbApp->id}"] = $dbApp;
        }

        $missingAppIdsByClinic = [];
        foreach ($crashes as $crash) {
            if (! $crash->clinic_app_id) {
                continue;
            }
            $key = "{$crash->clinic_id}:{$crash->clinic_app_id}";
            if (! isset($appsByClinicAndId[$key])) {
                $missingAppIdsByClinic[(int) ($crash->clinic_id ?? 0)][] = (int) $crash->clinic_app_id;
            }
        }

        if ($missingAppIdsByClinic !== []) {
            if (! $tenantManager->isMultiDatabaseEnabled()) {
                $allMissingAppIds = array_values(array_unique(array_merge(...array_values($missingAppIdsByClinic))));
                ClinicApp::withoutGlobalScopes()
                    ->select(['id', 'clinic_id', 'app_name'])
                    ->whereIn('id', $allMissingAppIds)
                    ->get()
                    ->each(static function ($app) use (&$appsByClinicAndId): void {
                        $appsByClinicAndId["{$app->clinic_id}:{$app->id}"] ??= $app;
                    });
            } else {
                $missingClinicIds = array_values(array_filter(array_keys($missingAppIdsByClinic)));
                $clinicDbMap = $missingClinicIds !== []
                    ? Clinic::select(['id', 'database_name'])
                        ->whereIn('id', $missingClinicIds)
                        ->get()
                        ->mapWithKeys(static fn (Clinic $c): array => [(int) $c->id => $c->getDatabaseName()])
                        ->all()
                    : [];

                $defaultDb = $tenantManager->getDefaultTenantDatabaseName();
                $appIdsByDb = [];
                foreach ($missingAppIdsByClinic as $cId => $appIds) {
                    $dbName = $cId > 0 && isset($clinicDbMap[$cId]) ? $clinicDbMap[$cId] : $defaultDb;
                    foreach ($appIds as $appId) {
                        $appIdsByDb[$dbName][$appId] = $appId;
                    }
                }

                foreach ($appIdsByDb as $dbName => $dbAppIds) {
                    $tenantManager->runInDatabase((string) $dbName, static function () use ($dbAppIds, &$appsByClinicAndId): void {
                        ClinicApp::withoutGlobalScopes()
                            ->select(['id', 'clinic_id', 'app_name'])
                            ->whereIn('id', array_values($dbAppIds))
                            ->get()
                            ->each(static function ($app) use (&$appsByClinicAndId): void {
                                $appsByClinicAndId["{$app->clinic_id}:{$app->id}"] ??= $app;
                            });
                    });
                }
            }
        }

        foreach ($crashes as $crash) {
            $crash->setRelation('clinicApp', $appsByClinicAndId["{$crash->clinic_id}:{$crash->clinic_app_id}"] ?? null);
        }

        $crashStats = \App\Models\ClinicAppCrashLog::query()
            ->selectRaw("COUNT(*) as total_crashes, SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open_crashes")
            ->first();
        $totalCrashes = (int) ($crashStats->total_crashes ?? 0);
        $openCrashesCount = (int) ($crashStats->open_crashes ?? 0);
        $totalPings = max(1, $pingedAppsCount * 50 + $totalCrashes);
        $crashRate = round(($totalCrashes / $totalPings) * 100, 2);

        return view('admin.clinic_apps.telemetry', compact('crashes', 'appsWithTelemetry', 'crashRate', 'openCrashesCount', 'totalCrashes'));
    }

    /**
     * Lazy-load full stack trace & device diagnostics for a single crash log row.
     */
    public function crashDetails(int $id): \Illuminate\Http\JsonResponse
    {
        $crash = ClinicAppCrashLog::select(['id', 'device_info', 'stack_trace'])->findOrFail($id);
        $deviceInfo = is_array($crash->device_info) ? $crash->device_info : [];

        return response()->json([
            'id' => $crash->id,
            'device_info' => [
                'userAgent' => $deviceInfo['userAgent'] ?? null,
                'screenWidth' => $deviceInfo['screenWidth'] ?? null,
                'screenHeight' => $deviceInfo['screenHeight'] ?? null,
                'url' => $deviceInfo['url'] ?? null,
            ],
            'stack_trace' => $crash->stack_trace,
        ]);
    }

    /**
     * Purge crash logs after password confirmation and record an audit log entry.
     */
    public function purgeTelemetry(PurgeTelemetryRequest $request, ActivityLogService $activityLogService): \Illuminate\Http\RedirectResponse
    {
        $scope = (string) ($request->validated('scope') ?? 'all');
        $tenantManager = app(TenantManager::class);

        $purgedCount = DB::transaction(function () use ($scope, $tenantManager): int {
            $deleted = 0;
            $crashLogConn = (new ClinicAppCrashLog())->getConnectionName();
            $hasCrashLogsTable = Schema::connection($crashLogConn)->hasTable('clinic_app_crash_logs');

            if ($hasCrashLogsTable) {
                $query = ClinicAppCrashLog::query();
                if ($scope === 'resolved') {
                    $query->where('status', 'resolved');
                }

                $deleted = $query->count();
                $query->delete();
            }

            if ($scope === 'all') {
                $tenantManager->forEachDatabase(function (): void {
                    ClinicApp::withoutGlobalScopes()->update(['crash_reports_count' => 0]);
                });
            } elseif ($hasCrashLogsTable) {
                $remainingByClinicApp = ClinicAppCrashLog::query()
                    ->selectRaw('clinic_id, clinic_app_id, COUNT(*) as aggregate_count')
                    ->whereNotNull('clinic_app_id')
                    ->groupBy('clinic_id', 'clinic_app_id')
                    ->get();

                $defaultDb = $tenantManager->getDefaultTenantDatabaseName();
                $clinicIds = $remainingByClinicApp->pluck('clinic_id')->filter()->unique()->values()->all();
                $clinicDbMap = $tenantManager->isMultiDatabaseEnabled() && $clinicIds !== []
                    ? Clinic::whereIn('id', $clinicIds)
                        ->get(['id', 'database_name'])
                        ->mapWithKeys(static fn (Clinic $c): array => [(int) $c->id => $c->getDatabaseName()])
                        ->all()
                    : [];

                $rowsByDatabase = $remainingByClinicApp->groupBy(
                    static fn ($row): string => $row->clinic_id && isset($clinicDbMap[(int) $row->clinic_id])
                        ? $clinicDbMap[(int) $row->clinic_id]
                        : $defaultDb
                );

                $tenantManager->forEachDatabase(function (string $databaseName) use ($rowsByDatabase): void {
                    ClinicApp::withoutGlobalScopes()->update(['crash_reports_count' => 0]);

                    $rowsForDb = $rowsByDatabase->get($databaseName);
                    if (! $rowsForDb || $rowsForDb->isEmpty()) {
                        return;
                    }

                    $conn = (new ClinicApp())->getConnectionName();
                    $table = (new ClinicApp())->getTable();

                    foreach ($rowsForDb->chunk(200) as $chunk) {
                        $cases = [];
                        $bindings = [];
                        $ids = [];

                        foreach ($chunk as $row) {
                            $appId = (int) $row->clinic_app_id;
                            $count = (int) $row->aggregate_count;
                            $ids[] = $appId;

                            if ($row->clinic_id) {
                                $cases[] = 'WHEN id = ? AND clinic_id = ? THEN ?';
                                $bindings[] = $appId;
                                $bindings[] = (int) $row->clinic_id;
                                $bindings[] = $count;
                            } else {
                                $cases[] = 'WHEN id = ? THEN ?';
                                $bindings[] = $appId;
                                $bindings[] = $count;
                            }
                        }

                        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
                        $bindings = array_merge($bindings, $ids);

                        DB::connection($conn)->update(
                            "UPDATE {$table} SET crash_reports_count = CASE " . implode(' ', $cases) . " ELSE crash_reports_count END WHERE id IN ({$placeholders})",
                            $bindings
                        );
                    }
                });
            }

            return $deleted;
        });

        $admin = $request->user('web');
        $activityLogService->log(
            clinicId: null,
            action: 'telemetry.purged',
            description: __('admin.messages.telemetry_purged_audit', ['count' => $purgedCount, 'scope' => $scope]),
            subject: null,
            causerType: $admin ? get_class($admin) : null,
            causerId: $admin?->getKey(),
            result: 'success',
            metadata: [
                'scope' => $scope,
                'purged_count' => $purgedCount,
                'ip_address' => $request->ip(),
            ]
        );

        return redirect()->route('admin.clinic-apps.telemetry')
            ->with('success', $scope === 'resolved'
                ? __('admin.messages.telemetry_purged_resolved', ['count' => $purgedCount])
                : __('admin.messages.telemetry_purged_all', ['count' => $purgedCount]));
    }

    /**
     * Update crash log triage status (e.g. open, investigating, resolved).
     */
    public function updateCrashStatus(UpdateClinicAppCrashStatusRequest $request, int $id, ActivityLogService $activityLogService): \Illuminate\Http\RedirectResponse
    {
        $crash = \App\Models\ClinicAppCrashLog::select(['id', 'clinic_id', 'status'])->findOrFail($id);
        $oldStatus = (string) $crash->status;
        $newStatus = (string) $request->validated('status');
        $crash->update(['status' => $newStatus]);

        $admin = $request->user('web');
        $activityLogService->log(
            clinicId: $crash->clinic_id ? (int) $crash->clinic_id : null,
            action: 'telemetry.crash_status_updated',
            description: __('admin.messages.crash_status_audit', ['id' => $crash->id, 'old' => $oldStatus, 'new' => $newStatus]),
            subject: $crash,
            causerType: $admin ? get_class($admin) : null,
            causerId: $admin?->getKey(),
            result: 'success',
            metadata: ['ip_address' => $request->ip()],
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $newStatus]
        );

        return redirect()->back()
            ->with('success', __('admin.messages.crash_status_updated'));
    }
}
