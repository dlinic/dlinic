<?php

namespace Modules\Clinic\Services;

use App\Models\ActivityLog;
use App\Models\Clinic;
use App\Services\FileUploadService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Clinic\Jobs\BuildClinicAppJob;
use Modules\Clinic\Models\ClinicApp;

class ClinicAppService
{
    protected FileUploadService $fileUploadService;

    protected ClinicFeatureService $clinicFeatureService;

    public function __construct(FileUploadService $fileUploadService, ClinicFeatureService $clinicFeatureService)
    {
        $this->fileUploadService = $fileUploadService;
        $this->clinicFeatureService = $clinicFeatureService;
    }

    /**
     * Get paginated clinic white-label apps list with filters.
     */
    public function getPaginated(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $tenantManager = app(TenantManager::class);

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $query = ClinicApp::query()
                ->select([
                    'id', 'clinic_id', 'app_name', 'icon', 'android_package_name',
                    'ios_bundle_id', 'version', 'build_number', 'primary_color',
                    'secondary_color', 'status', 'rejection_reason',
                    'google_play_url', 'app_store_url',
                ])
                ->with(['clinic:id,name,name_en,doctor_name,doctor_name_en']);

            if (! empty($filters['search'])) {
                $search = $this->escapeLike((string) $filters['search']);
                $query->where(function ($q) use ($search) {
                    $q->where('app_name', 'like', "%{$search}%")
                        ->orWhere('android_package_name', 'like', "%{$search}%")
                        ->orWhere('ios_bundle_id', 'like', "%{$search}%")
                        ->orWhereHas('clinic', function ($cq) use ($search) {
                            $cq->where('name', 'like', "%{$search}%")
                                ->orWhere('doctor_name', 'like', "%{$search}%");
                        });
                });
            }

            if (! empty($filters['clinic_id'])) {
                $query->where('clinic_id', $filters['clinic_id']);
            }

            if (! empty($filters['status'])) {
                $query->where('status', $filters['status']);
            }

            return $query->latest('id')->paginate($perPage)->withQueryString();
        }

        $targetDatabases = null;
        if (! empty($filters['clinic_id'])) {
            $targetClinic = Clinic::select(['id', 'database_name'])->find((int) $filters['clinic_id']);
            $targetDatabases = $targetClinic ? [$targetClinic->getDatabaseName()] : [];
        }

        $matchingClinicIds = null;
        if (! empty($filters['search'])) {
            $search = $this->escapeLike((string) $filters['search']);
            $matchingClinicIds = Clinic::query()
                ->where('name', 'like', "%{$search}%")
                ->orWhere('doctor_name', 'like', "%{$search}%")
                ->pluck('id')
                ->all();
        }

        $apps = $tenantManager->paginateAcrossDatabases(
            queryFactory: function () use ($filters, $matchingClinicIds) {
                $query = ClinicApp::withoutGlobalScopes()
                    ->select([
                        'id', 'clinic_id', 'app_name', 'icon', 'android_package_name',
                        'ios_bundle_id', 'version', 'build_number', 'primary_color',
                        'secondary_color', 'status', 'rejection_reason',
                        'google_play_url', 'app_store_url',
                    ]);

                if (! empty($filters['search'])) {
                    $search = $this->escapeLike((string) $filters['search']);
                    $clinicIds = $matchingClinicIds ?? [];
                    $query->where(function ($q) use ($search, $clinicIds): void {
                        $q->where('app_name', 'like', "%{$search}%")
                            ->orWhere('android_package_name', 'like', "%{$search}%")
                            ->orWhere('ios_bundle_id', 'like', "%{$search}%")
                            ->orWhereIn('clinic_id', $clinicIds ?: [0]);
                    });
                }

                if (! empty($filters['clinic_id'])) {
                    $query->where('clinic_id', (int) $filters['clinic_id']);
                }

                if (! empty($filters['status'])) {
                    $query->where('status', $filters['status']);
                }

                return $query;
            },
            perPage: $perPage,
            databases: $targetDatabases,
            orderBy: [['id', 'desc']]
        );

        $pageClinicIds = $apps->getCollection()->pluck('clinic_id')->filter()->unique()->values()->all();
        $clinicsById = $pageClinicIds !== []
            ? Clinic::select(['id', 'name', 'name_en', 'doctor_name', 'doctor_name_en'])
                ->whereIn('id', $pageClinicIds)
                ->get()
                ->keyBy('id')
            : collect();

        foreach ($apps->getCollection() as $app) {
            $app->setRelation('clinic', $clinicsById->get($app->clinic_id));
        }

        return $apps;
    }

    /**
     * Store a new Clinic App Config or update existing one for a clinic.
     */
    public function storeOrUpdate(array $data, ?UploadedFile $iconFile = null, ?UploadedFile $splashFile = null): ClinicApp
    {
        $clinic = Clinic::findOrFail($data['clinic_id']);
        $tenantManager = app(TenantManager::class);

        $existingAppId = $tenantManager->runInDatabase(
            $clinic->getDatabaseName(),
            fn (): ?int => ClinicApp::withoutGlobalScopes()->where('clinic_id', $clinic->id)->value('id')
        );

        // Validate unique identifiers across all clinic databases before writing.
        $this->validateUniquePackageAndBundle($data, $existingAppId, (int) $clinic->id);
        $this->validateUniqueAppName($data, $existingAppId, (int) $clinic->id);

        // Stage replacement assets before any DB mutation so existing files are never lost on failure.
        $stagedFiles = [];
        try {
            if ($iconFile) {
                $data['icon'] = $this->fileUploadService->upload(
                    file: $iconFile,
                    folder: 'clinics/apps/icons',
                    disk: 'public',
                    compressionProfile: 'store_asset',
                    ledgerCategory: 'clinic_photo',
                    clinicId: (int) $clinic->id,
                    thumbnailMaxPx: 160
                );
                $stagedFiles[] = $data['icon'];
            }

            if ($splashFile) {
                $data['splash_screen'] = $this->fileUploadService->upload(
                    file: $splashFile,
                    folder: 'clinics/apps/splashes',
                    disk: 'public',
                    compressionProfile: 'store_asset',
                    ledgerCategory: 'clinic_photo',
                    clinicId: (int) $clinic->id,
                    thumbnailMaxPx: 160
                );
                $stagedFiles[] = $data['splash_screen'];
            }
        } catch (\Throwable $e) {
            foreach ($stagedFiles as $stagedPath) {
                try {
                    $this->fileUploadService->delete($stagedPath);
                } catch (\Throwable) {
                }
            }
            throw $e;
        }

        $oldFilesToDelete = [];

        try {
            $savedApp = $tenantManager->runInDatabase($clinic->getDatabaseName(), function () use ($clinic, $data, $iconFile, $splashFile, &$oldFilesToDelete): ClinicApp {
                $tenantConn = (new ClinicApp)->getConnectionName();

                return DB::connection($tenantConn)->transaction(function () use ($clinic, $data, $iconFile, $splashFile, &$oldFilesToDelete): ClinicApp {
                    $app = ClinicApp::withoutGlobalScopes()->where('clinic_id', $clinic->id)->lockForUpdate()->first();

                    if ($app && $app->status === 'building') {
                        throw ValidationException::withMessages(['status' => __('apps.build_already_in_progress')]);
                    }

                    if ($app && ! empty($app->version) && ! empty($data['version']) && version_compare($data['version'], $app->version, '<')) {
                        throw ValidationException::withMessages(['version' => 'لا يمكن تخفيض إصدار التطبيق.']);
                    }

                    if ($iconFile && $app && $app->icon && $app->icon !== ($data['icon'] ?? null)) {
                        $oldFilesToDelete[] = $app->icon;
                    }

                    if ($splashFile && $app && $app->splash_screen && $app->splash_screen !== ($data['splash_screen'] ?? null)) {
                        $oldFilesToDelete[] = $app->splash_screen;
                    }

                    // Publishing state and store links are owned by updatePublishingStatus() and the
                    // build pipeline; the configuration form can never set them.
                    unset($data['status'], $data['google_play_url'], $data['app_store_url'], $data['rejection_reason'], $data['build_artifacts'], $data['build_logs']);
                    $data['status'] = $app ? $app->status : 'draft';
                    $data['version'] = $data['version'] ?? ($app ? $app->version : '1.0.0');

                    unset($data['build_number']);
                    $data['build_number'] = $app ? $app->build_number : 0;

                    if ($app) {
                        // Branding/identifier edits invalidate a previously built
                        // artifact: the stored bundle no longer reflects the config.
                        // Reset readiness so nobody downloads or publishes a stale
                        // build believing it matches the current app settings.
                        $buildRelevantKeys = [
                            'app_name', 'android_package_name', 'ios_bundle_id', 'version',
                            'primary_color', 'secondary_color', 'icon', 'splash_screen', 'app_mode',
                        ];

                        $invalidatesBuild = $app->status !== 'draft'
                            && collect($buildRelevantKeys)
                                ->contains(fn (string $key): bool => array_key_exists($key, $data)
                                    && (string) $data[$key] !== (string) ($app->{$key} ?? ''));

                        if ($invalidatesBuild) {
                            $data['status'] = 'draft';

                            $artifacts = is_array($app->build_artifacts) ? $app->build_artifacts : [];
                            $artifacts['superseded'] = true;
                            $artifacts['superseded_at'] = now()->toIso8601String();
                            $data['build_artifacts'] = $artifacts;

                            $app->update($data);
                            $app->update([
                                'build_logs' => $this->sanitizeBuildLog(
                                    ($app->build_logs ? $app->build_logs."\n" : '')
                                    .'['.now()->format('Y-m-d H:i:s').'] Build #'.$app->build_number
                                    .' marked superseded: app configuration changed after this build.'
                                ),
                            ]);
                        } else {
                            $app->update($data);
                        }
                    } else {
                        $app = ClinicApp::create($data);
                    }

                    // Sync visual branding with main Clinic model if provided
                    $clinic->update([
                        'primary_color' => $data['primary_color'] ?? $clinic->primary_color,
                        'secondary_color' => $data['secondary_color'] ?? $clinic->secondary_color,
                    ]);

                    // Clear related caches
                    ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);

                    ActivityLog::create([
                        'clinic_id' => $clinic->id,
                        'causer_type' => auth()->check() ? get_class(auth()->user()) : null,
                        'causer_id' => auth()->id(),
                        'subject_type' => ClinicApp::class,
                        'subject_id' => $app->id,
                        'action' => 'save_app_config',
                        'description' => "تم حفظ وإعداد بيانات تطبيق White-label '{$app->app_name}' للعيادة '{$clinic->name}'.",
                    ]);

                    return $app;
                });
            });
        } catch (\Throwable $e) {
            foreach ($stagedFiles as $stagedPath) {
                try {
                    $this->fileUploadService->delete($stagedPath);
                } catch (\Throwable) {
                }
            }
            throw $e;
        }

        // Delete superseded assets only after the DB transaction has committed.
        foreach ($oldFilesToDelete as $oldPath) {
            try {
                $this->fileUploadService->delete($oldPath);
            } catch (\Throwable $e) {
                Log::warning('[ClinicAppService] Failed to delete superseded app asset after commit: '.$e->getMessage());
            }
        }

        return $savedApp;
    }

    /**
     * Revert an app stuck in "building" back to draft so new builds can start.
     */
    public function revertStuckBuildingApp(int $clinicAppId, int $buildNumber, string $reason): void
    {
        try {
            $app = ClinicApp::withoutGlobalScopes()->whereKey($clinicAppId)->first();

            if (! $app || $app->status !== 'building') {
                return;
            }

            $timestamp = now()->format('Y-m-d H:i:s');
            $app->update([
                'status' => 'draft',
                'build_logs' => ($app->build_logs ? $app->build_logs."\n" : '')
                    ."[{$timestamp}] Build #{$buildNumber} aborted: {$reason}",
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to revert a stuck clinic app build.', [
                'clinic_app_id' => $clinicAppId,
                'exception' => get_class($e),
            ]);
        }
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($value));
    }

    /**
     * Reap apps stuck in "building" longer than the given threshold without touching locked active builds.
     *
     * @return int Number of reverted apps.
     */
    public function reapStaleBuilds(?int $olderThanHours = null): int
    {
        $minSafeHours = max(3, (int) ceil(((max(60, (int) config('clinicapps.platform_build_timeout', 3600)) * 2) + 900) / 3600));
        $resolvedHours = $olderThanHours !== null ? max(1, $olderThanHours) : $minSafeHours;
        $threshold = now()->subHours($resolvedHours);
        $reverted = 0;

        app(TenantManager::class)->forEachDatabase(function () use ($threshold, &$reverted): void {
            ClinicApp::withoutGlobalScopes()
                ->where('status', 'building')
                ->where('updated_at', '<', $threshold)
                ->get()
                ->each(function (ClinicApp $app) use (&$reverted): void {
                    $lock = Cache::lock($this->buildSessionLockKey((int) $app->clinic_id, (int) $app->id), 60);
                    if (! $lock->get()) {
                        return;
                    }

                    try {
                        $originalConnection = $app->getConnectionName();
                        $originalModelConnection = $app->connection;
                        $app->connection = null;
                        $app->setConnection($originalConnection);
                        $this->revertStuckBuildingApp((int) $app->id, (int) $app->build_number, 'تجاوز مهلة البناء المسموحة بدون اكتمال (stale build reaper).');
                        $app->connection = $originalModelConnection;
                        $reverted++;
                    } finally {
                        $lock->release();
                    }
                });
        });

        return $reverted;
    }

    public function isIosBuildSupported(): bool
    {
        if ((bool) config('clinicapps.simulate_build', false)) {
            return true;
        }

        if (PHP_OS_FAMILY !== 'Darwin' || ! (bool) config('clinicapps.ios_build_enabled', false)) {
            return false;
        }

        $projectPath = config('clinicapps.build_project_path');
        $fastfile = is_string($projectPath) ? $projectPath.DIRECTORY_SEPARATOR.'fastlane'.DIRECTORY_SEPARATOR.'Fastfile' : '';
        if ($fastfile === '' || ! is_file($fastfile)) {
            return false;
        }

        $contents = @file_get_contents($fastfile);

        return is_string($contents) && preg_match('/^\s*platform\s+:ios\b/m', $contents) === 1;
    }

    /**
     * Trigger a new automated build for Android & iOS (Build Factory).
     */
    public function triggerBuild(ClinicApp $app, string $targetPlatform = 'both'): ClinicApp
    {
        $simulate = (bool) config('clinicapps.simulate_build', false);

        // Non-local/non-testing environments must never produce simulated (fake) artifacts marked ready.
        if ($simulate && ! app()->environment(['local', 'testing'])) {
            throw ValidationException::withMessages([
                'status' => 'البناء التجريبي (Simulate) معطل خارج بيئة التطوير والاختبار. عيّن CLINIC_APPS_SIMULATE_BUILD=false أو اربط مشروع Fastlane الحقيقي.',
            ]);
        }
        if (! in_array($targetPlatform, ['android', 'ios', 'both'], true)) {
            throw ValidationException::withMessages(['platform' => 'منصة البناء غير صالحة.']);
        }
        $assetPaths = [];
        if (! $simulate) {
            $this->assertRealBuildReady($targetPlatform);
            $assetPaths = $this->assertBuildAssetsReady($app);
        }
        $tenantManager = app(TenantManager::class);
        $clinic = $app->clinic_id ? Clinic::find($app->clinic_id) : null;
        if (! $clinic) {
            throw ValidationException::withMessages(['clinic_id' => 'تعذر العثور على العيادة المرتبطة بالتطبيق.']);
        }
        $targetDb = $clinic->getDatabaseName();

        $state = $tenantManager->runInDatabase($targetDb, function () use ($app, $targetPlatform, $simulate, $assetPaths): array {
            $tenantConn = (new ClinicApp)->getConnectionName();

            return DB::connection($tenantConn)->transaction(function () use ($app, $targetPlatform, $simulate, $assetPaths): array {
                $lockedApp = ClinicApp::withoutGlobalScopes()
                    ->whereKey($app->id)
                    ->where('clinic_id', $app->clinic_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedApp->status === 'building') {
                    throw ValidationException::withMessages([
                        'status' => __('apps.build_already_in_progress'),
                    ]);
                }

                // Readiness gate: a build without its platform identifiers or
                // version burns a build number and can only fail or produce a
                // broken white-label app.
                $missingRequirements = [];
                if (in_array($targetPlatform, ['android', 'both'], true) && ! $lockedApp->android_package_name) {
                    $missingRequirements[] = 'Android Package Name';
                }
                if (in_array($targetPlatform, ['ios', 'both'], true) && ! $lockedApp->ios_bundle_id) {
                    $missingRequirements[] = 'iOS Bundle ID';
                }
                if (! $lockedApp->version) {
                    $missingRequirements[] = 'App Version';
                }
                if ($missingRequirements !== []) {
                    throw ValidationException::withMessages([
                        'status' => 'بيانات البناء ناقصة: '.implode('، ', $missingRequirements)
                            .'. أكمل إعدادات التطبيق قبل بدء عملية البناء.',
                    ]);
                }

                if (! $simulate) {
                    if ($lockedApp->icon !== $assetPaths['icon'] || $lockedApp->splash_screen !== $assetPaths['splash_screen']) {
                        throw ValidationException::withMessages(['status' => 'تغيرت صور التطبيق أثناء فحص البناء؛ يرجى المحاولة مرة أخرى.']);
                    }
                    $connection = DB::connection($lockedApp->getConnectionName());
                    $schema = $connection->getSchemaBuilder();
                    $needsMigration = ! $schema->hasColumns('clinic_apps', ['build_queued_at', 'build_started_at']);
                    if (! $needsMigration && $connection->getDriverName() === 'mysql') {
                        $statusType = strtolower($schema->getColumnType('clinic_apps', 'status', true));
                        $needsMigration = str_starts_with($statusType, 'enum(') && ! str_contains($statusType, "'failed'");
                    }
                    if ($needsMigration) {
                        throw ValidationException::withMessages(['status' => 'يلزم تطبيق ترحيلات حالة بناء التطبيقات على قاعدة بيانات العيادة قبل بدء البناء.']);
                    }
                    $rules = (new \Modules\Clinic\Http\Requests\ClinicAppRequest)->rules();
                    $fields = ['app_name', 'primary_color', 'secondary_color', 'version'];
                    if (in_array($targetPlatform, ['android', 'both'], true)) {
                        $fields[] = 'android_package_name';
                    }
                    if (in_array($targetPlatform, ['ios', 'both'], true)) {
                        $fields[] = 'ios_bundle_id';
                    }
                    $validationRules = array_intersect_key($rules, array_flip($fields));
                    $validationRules['icon'] = ['required', 'string'];
                    $validationRules['splash_screen'] = ['required', 'string'];
                    \Illuminate\Support\Facades\Validator::make($lockedApp->toArray(), $validationRules)->validate();
                }

                $clinic = $lockedApp->clinic ?? ($lockedApp->clinic_id ? Clinic::find($lockedApp->clinic_id) : null);

                $newBuildNumber = ($lockedApp->build_number > 0) ? $lockedApp->build_number + 1 : 1;
                $timestamp = now()->format('Y-m-d H:i:s');
                $configJsonPayload = $this->buildConfigJsonPayload($lockedApp, $clinic, $newBuildNumber, $timestamp);
                if (! $simulate && isset($assetPaths['icon_sha256'], $assetPaths['splash_screen_sha256'])) {
                    $configJsonPayload['_build_assets'] = $assetPaths;
                }
                $existingLogs = $lockedApp->build_logs ? $lockedApp->build_logs."\n\n" : '';
                $clinicName = $clinic ? $clinic->name : ('Clinic #'.$lockedApp->clinic_id);
                $causerType = auth()->check() ? get_class(auth()->user()) : null;
                $causerId = auth()->id();

                if ($simulate) {
                    $activeFeaturesCount = count($configJsonPayload['active_features'] ?? []);
                    $newLog = "[{$timestamp}] [SIMULATED] Starting Build Factory Session #{$newBuildNumber} for Clinic: {$clinicName}...\n";
                    $newLog .= "[{$timestamp}] [SIMULATED] Target Platform: {$targetPlatform}\n";
                    $newLog .= "[{$timestamp}] [SIMULATED] Validating Android Package: {$lockedApp->android_package_name}\n";
                    $newLog .= "[{$timestamp}] [SIMULATED] Validating iOS Bundle ID: {$lockedApp->ios_bundle_id}\n";
                    $newLog .= "[{$timestamp}] [SIMULATED] Injected {$activeFeaturesCount} active Feature Flags into Core Codebase.\n";
                    $newLog .= "[{$timestamp}] [SIMULATED] Compiling White-Label Assets & Colors ({$lockedApp->primary_color})...\n";
                    if (in_array($targetPlatform, ['android', 'both'], true)) {
                        $newLog .= "[{$timestamp}] [SIMULATED] Android placeholder generated (no Gradle process executed).\n";
                    }
                    if (in_array($targetPlatform, ['ios', 'both'], true)) {
                        $newLog .= "[{$timestamp}] [SIMULATED] iOS placeholder generated (no Xcode process executed).\n";
                    }
                    $newLog .= "[{$timestamp}] [SIMULATED] Build #{$newBuildNumber} Completed (simulation only, not a real artifact)!\n";

                    $updatedLogs = $this->sanitizeBuildLog($existingLogs.$newLog);
                    $artifacts = $this->generatePhysicalBuildArtifacts($lockedApp, $newBuildNumber, $configJsonPayload, $targetPlatform);
                    // Mark the stored payload so the panel/store flow can tell a
                    // simulated artifact from a real bundle at a glance.
                    $artifacts['simulated'] = true;

                    $lockedApp->update([
                        'status' => 'ready',
                        'build_number' => $newBuildNumber,
                        'build_logs' => $updatedLogs,
                        'build_artifacts' => $artifacts,
                    ]);

                    ActivityLog::create([
                        'clinic_id' => $lockedApp->clinic_id,
                        'causer_type' => $causerType,
                        'causer_id' => $causerId,
                        'subject_type' => ClinicApp::class,
                        'subject_id' => $lockedApp->id,
                        'action' => 'trigger_app_build',
                        'description' => "تم إنشاء ملفات تجريبية غير قابلة للنشر (Build #{$newBuildNumber}) لتطبيق العيادة '{$lockedApp->app_name}'.",
                    ]);

                    return [
                        'app' => $lockedApp,
                        'dispatch_real_build' => false,
                        'build_number' => $newBuildNumber,
                        'payload' => $configJsonPayload,
                        'clinic_id' => $lockedApp->clinic_id,
                        'causer_id' => $causerId,
                        'causer_type' => $causerType,
                    ];
                }

                // Real builds run asynchronously outside the DB transaction so row locks
                // and MySQL connections are never held while Fastlane/Gradle/Xcode execute.
                $queuedLog = "[{$timestamp}] [QUEUED] Real Build Session #{$newBuildNumber} queued for Clinic: {$clinicName} (Platform: {$targetPlatform})...\n";

                $lockedApp->update([
                    'status' => 'building',
                    'build_number' => $newBuildNumber,
                    'build_logs' => $this->sanitizeBuildLog($existingLogs.$queuedLog),
                    'build_queued_at' => now(),
                    'build_started_at' => null,
                ]);

                ActivityLog::create([
                    'clinic_id' => $lockedApp->clinic_id,
                    'causer_type' => $causerType,
                    'causer_id' => $causerId,
                    'subject_type' => ClinicApp::class,
                    'subject_id' => $lockedApp->id,
                    'action' => 'trigger_app_build',
                    'description' => "تمت جدولة عملية البناء الحقيقية (Build #{$newBuildNumber}) لتطبيق العيادة '{$lockedApp->app_name}' في الخلفية.",
                ]);

                return [
                    'app' => $lockedApp,
                    'dispatch_real_build' => true,
                    'build_number' => $newBuildNumber,
                    'payload' => $configJsonPayload,
                    'clinic_id' => $lockedApp->clinic_id,
                    'causer_id' => $causerId,
                    'causer_type' => $causerType,
                ];
            });
        });

        $this->notifyAdminsSafely($state['app'], $state['app']->status);

        if ($state['dispatch_real_build']) {
            $buildConnection = $this->resolveBuildQueueConnection();
            $job = (new BuildClinicAppJob(
                (int) $state['app']->id,
                (int) $state['build_number'],
                $targetPlatform,
                $state['payload'],
                $state['clinic_id'] ? (int) $state['clinic_id'] : null,
                $state['causer_id'] ? (int) $state['causer_id'] : null,
                $state['causer_type'],
            ))->onQueue((string) config('clinicapps.build_queue', 'builds'));

            if (! empty($buildConnection)) {
                $job->onConnection($buildConnection);
            }

            try {
                app(\Illuminate\Contracts\Bus\Dispatcher::class)->dispatch($job);
            } catch (\Throwable $exception) {
                $this->handleQueuedBuildFailure((int) $state['app']->id, (int) $state['build_number'], $exception, $state['clinic_id'] ? (int) $state['clinic_id'] : null);
                throw $exception;
            }
        }

        return $tenantManager->runInDatabase(
            $targetDb,
            fn (): ClinicApp => $state['app']->fresh() ?? $state['app']
        );
    }

    /**
     * Resolve the queue connection for long-running app builds consistently.
     */
    public function resolveBuildQueueConnection(): ?string
    {
        $configured = config('clinicapps.build_queue_connection');
        if (! empty($configured)) {
            return (string) $configured;
        }

        if (config('queue.default') === 'database' && config('queue.connections.database_builds')) {
            return 'database_builds';
        }

        if (config('queue.default') === 'redis' && config('queue.connections.redis_builds')) {
            return 'redis_builds';
        }

        return null;
    }

    protected function assertRealBuildReady(string $platform): void
    {
        $path = config('clinicapps.build_project_path');
        $project = is_string($path) ? realpath($path) : false;
        $application = realpath(base_path());
        $comparableProject = $project === false ? '' : rtrim(PHP_OS_FAMILY === 'Windows' ? strtolower($project) : $project, '/\\');
        $comparableApplication = $application === false ? '' : rtrim(PHP_OS_FAMILY === 'Windows' ? strtolower($application) : $application, '/\\');
        $connection = $this->resolveBuildQueueConnection() ?: config('queue.default');
        $queue = config('queue.connections.'.$connection, []);
        $timeout = max(60, (int) config('clinicapps.platform_build_timeout', 3600)) * ($platform === 'both' ? 2 : 1) + 300;

        if (! $project || ! $application || ($comparableProject !== $comparableApplication
            && (str_starts_with($comparableProject.DIRECTORY_SEPARATOR, $comparableApplication.DIRECTORY_SEPARATOR)
                || str_starts_with($comparableApplication.DIRECTORY_SEPARATOR, $comparableProject.DIRECTORY_SEPARATOR)))
            || ! is_file($project.DIRECTORY_SEPARATOR.'fastlane'.DIRECTORY_SEPARATOR.'Fastfile')
            || (! is_dir($project.DIRECTORY_SEPARATOR.'.git') && ! is_file($project.DIRECTORY_SEPARATOR.'.git'))) {
            throw ValidationException::withMessages(['status' => 'يلزم مشروع Git يحتوي على fastlane/Fastfile ويمكن استنساخه للبناء المعزول.']);
        }
        if (! in_array($queue['driver'] ?? null, ['database', 'redis', 'beanstalkd'], true)
            || (int) ($queue['retry_after'] ?? 0) <= $timeout) {
            throw ValidationException::withMessages(['status' => 'يلزم اتصال طابور غير متزامن بمهلة retry_after أكبر من مهلة البناء.']);
        }
        if (! class_exists(\ZipArchive::class)) {
            throw ValidationException::withMessages(['status' => 'امتداد PHP zip مطلوب للتحقق من حزم البناء.']);
        }
        $cacheDriver = config('cache.stores.'.config('cache.default').'.driver');
        if (! in_array($cacheDriver, ['database', 'redis', 'memcached', 'dynamodb', 'file'], true)) {
            throw ValidationException::withMessages(['status' => 'يلزم مخزن أقفال مشترك بين عمال البناء؛ مخزن array أو null غير مناسب.']);
        }
        if (in_array($platform, ['ios', 'both'], true)) {
            if (PHP_OS_FAMILY !== 'Darwin') {
                throw ValidationException::withMessages(['platform' => 'بناء iOS يتطلب خادم macOS.']);
            }

            $fastfileContents = @file_get_contents($project.DIRECTORY_SEPARATOR.'fastlane'.DIRECTORY_SEPARATOR.'Fastfile');
            if (! (bool) config('clinicapps.ios_build_enabled', false)
                || ! is_string($fastfileContents)
                || preg_match('/^\s*platform\s+:ios\b/m', $fastfileContents) !== 1) {
                throw ValidationException::withMessages([
                    'platform' => 'بناء iOS غير مدعوم حالياً؛ لم يتم تجهيز مسار Fastlane iOS وإعدادات التوقيع بعد.',
                ]);
            }
        }
        $binaries = ['git', 'ruby', 'fastlane'];
        if (in_array($platform, ['android', 'both'], true)) {
            array_push($binaries, 'java', 'jarsigner', 'php', 'composer', 'npm');
        }
        $toolDirectories = $this->buildToolDirectories();
        if (in_array($platform, ['ios', 'both'], true)) {
            $binaries[] = 'xcodebuild';
        }
        foreach ($binaries as $binary) {
            $finder = new \Symfony\Component\Process\ExecutableFinder;
            if (! $finder->find($binary, null, $toolDirectories)) {
                throw ValidationException::withMessages(['status' => "أداة البناء المطلوبة غير متاحة: {$binary}"]);
            }
        }
        if (in_array($platform, ['android', 'both'], true)) {
            $sdk = getenv('ANDROID_SDK_ROOT') ?: getenv('ANDROID_HOME');
            $validPlatforms = [];
            $installedTools = [];
            try {
                if ($sdk && is_dir($sdk.DIRECTORY_SEPARATOR.'platforms') && is_dir($sdk.DIRECTORY_SEPARATOR.'build-tools')) {
                    $compileSdk = (int) config('nativephp.android.compile_sdk', 36);
                    $platformDir = $sdk.DIRECTORY_SEPARATOR.'platforms'.DIRECTORY_SEPARATOR.'android-'.$compileSdk;
                    if ($compileSdk > 0 && is_file($platformDir.DIRECTORY_SEPARATOR.'android.jar')) {
                        $validPlatforms = [$platformDir];
                    }
                    $installedTools = array_filter(File::directories($sdk.DIRECTORY_SEPARATOR.'build-tools'), fn (string $path): bool => preg_match('/^\d+\.\d+\.\d+(?:[-.][A-Za-z0-9]+)*$/', basename($path)) === 1
                        && is_file($path.DIRECTORY_SEPARATOR.'source.properties')
                        && (is_file($path.DIRECTORY_SEPARATOR.'aapt') || is_file($path.DIRECTORY_SEPARATOR.'aapt.exe')
                            || is_file($path.DIRECTORY_SEPARATOR.'aapt2') || is_file($path.DIRECTORY_SEPARATOR.'aapt2.exe')));
                }
            } catch (\Throwable) {
                // Report unavailable SDK directories as an actionable validation error.
            }
            if (empty($validPlatforms) || empty($installedTools)) {
                throw ValidationException::withMessages(['status' => 'جهّز Android SDK للإصدار '.(int) config('nativephp.android.compile_sdk', 36).' وأدوات البناء، وعرّف ANDROID_HOME أو ANDROID_SDK_ROOT.']);
            }
        }
    }

    /** Build-only PATH entries must already exist; never modify the worker's global PATH. */
    protected function buildToolDirectories(): array
    {
        $directories = [];
        foreach ((array) config('clinicapps.build_tool_paths', []) as $path) {
            $resolved = is_string($path) ? realpath($path) : false;
            if ($resolved === false || ! is_dir($resolved) || str_contains($resolved, PATH_SEPARATOR)) {
                throw ValidationException::withMessages(['status' => 'مسار إحدى أدوات البناء غير صالح أو غير متاح.']);
            }
            $directories[] = $resolved;
        }

        return $directories;
    }

    /** Validate stored assets before opening the build transaction, including legacy uploads. */
    protected function assertBuildAssetsReady(ClinicApp $app): array
    {
        $storageConfig = app(\App\Services\Storage\StorageConfigService::class);
        $storageConfig->applyRuntimeConfig();
        $paths = ['icon' => $app->icon, 'splash_screen' => $app->splash_screen];
        foreach (['icon' => [1024, 1024, 2 * 1024 * 1024], 'splash_screen' => [2732, 2732, 4 * 1024 * 1024]] as $field => [$width, $height, $maxBytes]) {
            $path = $paths[$field];
            if (! is_string($path) || $path === '' || str_contains($path, '..') || str_contains($path, '\\') || str_contains($path, ':') || str_starts_with($path, '/')) {
                throw ValidationException::withMessages([$field => 'أعد رفع صورة صالحة ومحفوظة للتطبيق قبل البناء.']);
            }
            try {
                $disk = Storage::disk('public')->exists($path) ? 'public' : $storageConfig->publicDisk();
                $stream = Storage::disk($disk)->readStream($path);
                if (! is_resource($stream)) {
                    throw new \RuntimeException('Asset unavailable.');
                }
                try {
                    $bytes = stream_get_contents($stream, $maxBytes + 1);
                } finally {
                    fclose($stream);
                }
                $image = is_string($bytes) && strlen($bytes) <= $maxBytes ? @getimagesizefromstring($bytes) : false;
                if (! $image || $image[0] !== $width || $image[1] !== $height || ! in_array($image['mime'] ?? '', ['image/png', 'image/jpeg'], true)) {
                    throw new \RuntimeException('Invalid image.');
                }
                $paths[$field.'_sha256'] = hash('sha256', $bytes);
            } catch (\Throwable) {
                throw ValidationException::withMessages([$field => "الصورة مفقودة أو غير صالحة؛ ارفع PNG أو JPEG بمقاس {$width}×{$height} والحجم المسموح."]);
            }
        }

        return $paths;
    }

    /**
     * Build the clinic-scoped cache lock key for a build session.
     */
    public function buildSessionLockKey(int $clinicId, int $clinicAppId): string
    {
        return "clinic_app_build_session:clinic:{$clinicId}:app:{$clinicAppId}";
    }

    /**
     * Execute a queued real build outside HTTP requests and outside any DB transaction.
     */
    public function processQueuedRealBuild(
        int $clinicAppId,
        int $buildNumber,
        string $targetPlatform = 'both',
        array $configJsonPayload = [],
        ?int $clinicId = null,
        ?int $causerId = null,
        ?string $causerType = null,
        int $rescheduleAttempt = 0,
    ): void {
        $this->withTenantContext($clinicId, function () use (
            $clinicAppId,
            $buildNumber,
            $targetPlatform,
            $configJsonPayload,
            $clinicId,
            $causerId,
            $causerType

        ): void {
            $app = ClinicApp::withoutGlobalScopes()->with('clinic')
                ->whereKey($clinicAppId)
                ->when($clinicId, fn ($query) => $query->where('clinic_id', $clinicId))
                ->first();
            if (! $app) {
                Log::warning("BuildClinicAppJob: ClinicApp [{$clinicAppId}] not found.");

                return;
            }

            if (! $clinicId && $app->clinic) {
                app(\App\Services\Tenancy\TenantManager::class)->setTenant($app->clinic);
            }

            $resolvedClinicId = (int) ($clinicId ?? $app->clinic_id ?? 0);
            if (array_key_exists('clinic_id', $configJsonPayload)
                && (int) $configJsonPayload['clinic_id'] !== $resolvedClinicId) {
                Log::warning('Skipped clinic app build with mismatched payload tenant.', ['clinic_id' => $resolvedClinicId, 'app_id' => $clinicAppId]);

                return;
            }
            $platformTimeout = max(60, (int) config('clinicapps.platform_build_timeout', 3600));
            $lockTtl = ($platformTimeout * ($targetPlatform === 'both' ? 2 : 1)) + 600;
            $appLock = Cache::lock($this->buildSessionLockKey($resolvedClinicId, (int) $app->id), $lockTtl);

            if (! $appLock->get()) {
                // This may be a newer build queued after a manual reset. Retrying
                // later is required; treating it as a duplicate would lose it.
                throw new \Modules\Clinic\Exceptions\BuildLockBusyException('Clinic app build lock is busy.');
            }

            try {
                $claimed = ClinicApp::withoutGlobalScopes()->whereKey($app->id)
                    ->where('clinic_id', $resolvedClinicId)
                    ->where('status', 'building')->where('build_number', $buildNumber)
                    ->update(['build_started_at' => now()]);
                if (! $claimed) {
                    Log::info("BuildClinicAppJob: Stale build #{$buildNumber} skipped because current build_number is {$app->build_number}.");

                    return;
                }

                if (empty($configJsonPayload)) {
                    $configJsonPayload = $this->buildConfigJsonPayload($app, $app->clinic, $buildNumber, now()->format('Y-m-d H:i:s'));
                }

                // Release idle MySQL connections before spawning long-running Fastlane processes.
                $this->disconnectIdleDatabase($app->getConnectionName());

                $result = $this->runRealBuild($app, $buildNumber, $targetPlatform, $configJsonPayload);

                // Re-establish DB connection cleanly if MySQL dropped it during the long build.
                $this->ensureFreshDatabaseConnection($app->getConnectionName());

                $finalApp = DB::connection($app->getConnectionName())->transaction(function () use ($app, $buildNumber, $result, $causerId, $causerType, $resolvedClinicId): ?ClinicApp {
                    $freshApp = ClinicApp::withoutGlobalScopes()
                        ->whereKey($app->id)
                        ->where('clinic_id', $resolvedClinicId)
                        ->lockForUpdate()
                        ->first();

                    if (! $freshApp || (int) $freshApp->build_number !== $buildNumber || $freshApp->status !== 'building') {
                        return null;
                    }

                    $existingLogs = $freshApp->build_logs ? rtrim($freshApp->build_logs)."\n" : '';
                    $updatedLogs = $this->sanitizeBuildLog($existingLogs.$result['log']);

                    if ($result['success']) {
                        $freshApp->update([
                            'status' => 'ready',
                            'build_logs' => $updatedLogs,
                            'build_artifacts' => $result['artifacts'],
                        ]);
                    } else {
                        $failedUpdate = [
                            'status' => 'failed',
                            'build_logs' => $updatedLogs,
                        ];
                        if (! empty($result['artifacts'])) {
                            $failedUpdate['build_artifacts'] = $result['artifacts'];
                        }
                        $freshApp->update($failedUpdate);
                    }

                    ActivityLog::create([
                        'clinic_id' => $freshApp->clinic_id,
                        'causer_type' => $causerType,
                        'causer_id' => $causerId,
                        'subject_type' => ClinicApp::class,
                        'subject_id' => $freshApp->id,
                        'action' => $result['success'] ? 'complete_app_build' : 'fail_app_build',
                        'description' => $result['success']
                            ? "تم إتمام عملية البناء الحقيقية (Build #{$buildNumber}) لتطبيق العيادة '{$freshApp->app_name}' بنجاح."
                            : "فشلت عملية البناء الحقيقية (Build #{$buildNumber}) لتطبيق العيادة '{$freshApp->app_name}'.",
                    ]);

                    return $freshApp;
                });

                if ($finalApp) {
                    $this->notifyAdminsSafely($finalApp, $finalApp->status);
                } else {
                    // The transaction confirmed this result is stale; it was never attached
                    // to the application. Do not do this on an uncertain commit exception.
                    $this->discardCreatedBuildArtifacts($resolvedClinicId, $result['_created_artifacts'] ?? []);
                }
            } finally {
                $appLock->release();
            }
        });
    }

    /** Recover abandoned jobs without interfering with an active worker. */
    public function recoverStaleBuilds(): void
    {
        $queuedBefore = now()->subSeconds(max(3600, (int) config('clinicapps.build_queue_stale_after', 86400)));
        $startedBefore = now()->subSeconds((max(60, (int) config('clinicapps.platform_build_timeout', 3600)) * 2) + 900);
        app(TenantManager::class)->forEachDatabase(function () use ($queuedBefore, $startedBefore): void {
            ClinicApp::withoutGlobalScopes()->where('status', 'building')
                ->where(function ($query) use ($queuedBefore, $startedBefore): void {
                    $query->where('build_started_at', '<', $startedBefore)
                        ->orWhere(function ($query) use ($queuedBefore): void {
                            $query->whereNull('build_started_at')->where('build_queued_at', '<', $queuedBefore);
                        })->orWhere(function ($query) use ($queuedBefore): void {
                            $query->whereNull('build_started_at')->whereNull('build_queued_at')->where('updated_at', '<', $queuedBefore);
                        });
                })->chunkById(100, function ($apps) use ($queuedBefore, $startedBefore): void {
                    foreach ($apps as $candidate) {
                        $lock = Cache::lock($this->buildSessionLockKey((int) $candidate->clinic_id, (int) $candidate->id), 60);
                        if (! $lock->get()) {
                            continue;
                        }
                        try {
                            $updated = ClinicApp::withoutGlobalScopes()->whereKey($candidate->id)
                                ->where('status', 'building')->where('build_number', $candidate->build_number)
                                ->where(function ($query) use ($queuedBefore, $startedBefore): void {
                                    $query->where('build_started_at', '<', $startedBefore)
                                        ->orWhere(function ($query) use ($queuedBefore): void {
                                            $query->whereNull('build_started_at')->where('build_queued_at', '<', $queuedBefore);
                                        })->orWhere(function ($query) use ($queuedBefore): void {
                                            $query->whereNull('build_started_at')->whereNull('build_queued_at')->where('updated_at', '<', $queuedBefore);
                                        });
                                })->update([
                                    'status' => 'failed',
                                    'build_logs' => $this->sanitizeBuildLog((string) $candidate->build_logs."\n[".now()->format('Y-m-d H:i:s')."] BUILD JOB FAILED: worker or queue did not complete before the recovery deadline.\n"),
                                ]);
                            if ($updated) {
                                Log::warning('Recovered abandoned clinic app build.', ['clinic_id' => $candidate->clinic_id, 'app_id' => $candidate->id, 'build_number' => $candidate->build_number]);
                            }
                        } finally {
                            $lock->release();
                        }
                    }
                });
        });
    }

    /** Remove only recognized old build outputs, preserving the currently referenced build. */
    public function pruneOldBuildArtifacts(): void
    {
        $days = max(7, (int) config('clinicapps.artifact_retention_days', 90));
        $cutoff = now()->subDays($days)->getTimestamp();
        app(TenantManager::class)->forEachDatabase(function () use ($cutoff): void {
            ClinicApp::withoutGlobalScopes()->whereNotNull('clinic_id')->chunkById(100, function ($apps) use ($cutoff): void {
                foreach ($apps as $app) {
                    $directory = 'builds/'.(int) $app->clinic_id;
                    if ($this->privateBuildDirectory((int) $app->clinic_id, false) === null) {
                        continue;
                    }
                    $artifacts = $app->build_artifacts ?? [];
                    $currentBuild = (int) ($artifacts['build_number'] ?? 0);
                    if ($currentBuild <= 0) {
                        continue;
                    }
                    $currentPaths = array_filter([
                        $artifacts['android_aab_path'] ?? null,
                        $artifacts['ios_ipa_path'] ?? null,
                        $artifacts['config_json_path'] ?? null,
                    ], 'is_string');
                    foreach (Storage::disk('local')->files($directory) as $path) {
                        $name = basename($path);
                        if (! preg_match('/^(?:.+_v[A-Za-z0-9._-]+_b([0-9]+)(?:_[0-9a-f-]{36})?\.(?:aab|ipa)|.+_config_b([0-9]+)(?:_[0-9a-f-]{36})?\.json)$/i', $name, $matches)) {
                            continue;
                        }
                        $fileBuild = (int) (($matches[1] ?? '') !== '' ? $matches[1] : ($matches[2] ?? 0));
                        if ($fileBuild >= $currentBuild || in_array($path, $currentPaths, true)) {
                            continue;
                        }
                        if (Storage::disk('local')->lastModified($path) < $cutoff && ! Storage::disk('local')->delete($path)) {
                            Log::warning('Unable to delete expired clinic app artifact.', ['clinic_id' => $app->clinic_id, 'filename' => $name]);
                        }
                    }
                }
            });
        });
    }

    /** Remove abandoned session directories only when their clinic build lock is free. */
    public function pruneAbandonedBuildWorkspaces(): void
    {
        $root = realpath(storage_path('app/tmp/build_sessions'));
        if ($root === false || ! is_dir($root)) {
            return;
        }
        $age = max(86400, (max(60, (int) config('clinicapps.platform_build_timeout', 3600)) * 2) + 3600);
        foreach (File::directories($root) as $directory) {
            $name = basename($directory);
            if (! preg_match('/^([0-9]+)_([0-9]+)_[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $name, $matches)) {
                continue;
            }
            $resolved = realpath($directory);
            if (is_link($directory) || $resolved === false || dirname($resolved) !== $root || filemtime($resolved) > time() - $age) {
                continue;
            }
            $clinicId = (int) $matches[1];
            $clinic = Clinic::find($clinicId);
            if (! $clinic) {
                continue;
            }
            app(TenantManager::class)->runInDatabase($clinic->getDatabaseName(), function () use ($clinicId, $resolved): void {
                $appId = ClinicApp::withoutGlobalScopes()->where('clinic_id', $clinicId)->value('id');
                if (! $appId) {
                    return;
                }
                $lock = Cache::lock($this->buildSessionLockKey($clinicId, (int) $appId), 60);
                if (! $lock->get()) {
                    return;
                }
                try {
                    $this->deleteBuildWorkspace($resolved);
                } finally {
                    $lock->release();
                }
            });
        }
    }

    /**
     * Recover cleanly if a queued build job crashes or hits worker timeout.
     */
    public function handleQueuedBuildFailure(
        int $clinicAppId,
        int $buildNumber,
        \Throwable $exception,
        ?int $clinicId = null,
        ?int $causerId = null,
        ?string $causerType = null,
    ): void {
        try {
            $this->withTenantContext($clinicId, function () use ($clinicAppId, $buildNumber, $exception, $causerId, $causerType, $clinicId): void {
                $app = ClinicApp::withoutGlobalScopes()->whereKey($clinicAppId)
                    ->when($clinicId, fn ($query) => $query->where('clinic_id', $clinicId))->first();
                if (! $app) {
                    return;
                }

                $this->ensureFreshDatabaseConnection($app->getConnectionName());

                $updatedApp = DB::connection($app->getConnectionName())->transaction(function () use ($clinicAppId, $buildNumber, $exception, $causerId, $causerType, $app): ?ClinicApp {
                    $freshApp = ClinicApp::withoutGlobalScopes()
                        ->whereKey($clinicAppId)
                        ->where('clinic_id', $app->clinic_id)
                        ->lockForUpdate()
                        ->first();

                    if (! $freshApp || (int) $freshApp->build_number !== $buildNumber || $freshApp->status !== 'building') {
                        return null;
                    }

                    $ts = now()->format('Y-m-d H:i:s');
                    $existingLogs = $freshApp->build_logs ? rtrim($freshApp->build_logs)."\n" : '';
                    $failureLog = "[{$ts}] BUILD JOB FAILED: {$exception->getMessage()}\n";

                    $freshApp->update([
                        'status' => 'failed',
                        'build_logs' => $this->sanitizeBuildLog($existingLogs.$failureLog),
                    ]);

                    ActivityLog::create([
                        'clinic_id' => $freshApp->clinic_id,
                        'causer_type' => $causerType,
                        'causer_id' => $causerId,
                        'subject_type' => ClinicApp::class,
                        'subject_id' => $freshApp->id,
                        'action' => 'fail_app_build',
                        'description' => "توقفت عملية البناء (Build #{$buildNumber}) لتطبيق العيادة '{$freshApp->app_name}'.",
                    ]);

                    return $freshApp;
                });

                if ($updatedApp) {
                    $this->notifyAdminsSafely($updatedApp, 'failed');
                }
            });
        } catch (\Throwable $e) {
            Log::error('[BuildClinicAppJob] Failed to record build failure: '.$e->getMessage());
        }
    }

    /**
     * Execute a callback within a clinic tenant context and restore prior tenant state cleanly.
     */
    protected function withTenantContext(?int $clinicId, callable $callback): void
    {
        $tenantManager = app(\App\Services\Tenancy\TenantManager::class);
        $previousTenant = $tenantManager->getTenant();
        $previousBypass = $tenantManager->isCentralBypass();

        try {
            if ($clinicId) {
                // The default connection may already point at another tenant;
                // resolve the clinic from the central connection explicitly.
                $clinic = Clinic::on($tenantManager->getCentralConnectionName())->find($clinicId);
                if (! $clinic) {
                    Log::warning('Skipped clinic app build because the clinic no longer exists.', ['clinic_id' => $clinicId]);

                    return;
                }
                $tenantManager->setTenant($clinic);
            } elseif ($tenantManager->isMultiDatabaseEnabled()) {
                Log::warning('Skipped clinic app build without a tenant identifier.');

                return;
            }

            $callback();
        } finally {
            if ($previousTenant) {
                $tenantManager->setTenant($previousTenant);
            } else {
                $tenantManager->forget();
            }

            if ($previousBypass) {
                $tenantManager->enableCentralBypass();
            }
        }
    }

    /**
     * Run real Fastlane/Gradle/Xcode build using an isolated per-session workspace
     * and isolated per-clinic output paths so concurrent builds can never overwrite each other.
     *
     * @return array{success: bool, log: string, artifacts: array}
     */
    protected function runRealBuild(ClinicApp $app, int $buildNumber, string $targetPlatform, array $configJsonPayload = []): array
    {
        $clinic = $app->clinic ?? ($app->clinic_id ? Clinic::find($app->clinic_id) : null);
        $names = $this->resolveArtifactFilenames($app, $clinic, $buildNumber, $configJsonPayload);
        $safeSlug = $names['safe_slug'];
        $version = $names['version'];
        $platformTimeout = max(60, (int) config('clinicapps.platform_build_timeout', 3600));

        $sessionToken = "{$app->clinic_id}_{$buildNumber}_".Str::uuid();
        $workspace = storage_path("app/tmp/build_sessions/{$sessionToken}");
        $outputDir = $workspace.DIRECTORY_SEPARATOR.'outputs';
        File::makeDirectory($outputDir, 0755, true, true);

        $androidFileName = $names['aab'];
        $iosFileName = $names['ipa'];
        $expectedAndroidOutput = $outputDir.DIRECTORY_SEPARATOR.$androidFileName;
        $expectedIosOutput = $outputDir.DIRECTORY_SEPARATOR.$iosFileName;

        $log = '';
        $createdArtifacts = [];
        $ts = now()->format('Y-m-d H:i:s');
        $clinicName = $clinic ? $clinic->name : ('Clinic #'.$app->clinic_id);
        $log .= "[{$ts}] Starting REAL Build Session #{$buildNumber} for Clinic: {$clinicName}...\n";

        try {
            if (empty($configJsonPayload)) {
                $configJsonPayload = $this->buildConfigJsonPayload($app, $clinic, $buildNumber, $ts);
            }

            $buildAssets = $configJsonPayload['_build_assets'] ?? null;
            unset($configJsonPayload['_build_assets']);
            $assetFiles = is_array($buildAssets) ? $this->stageBuildAssets($workspace, $buildAssets) : [];

            $configPath = $workspace.DIRECTORY_SEPARATOR.'nativephp.php';
            $configContent = "<?php\n\nreturn ".var_export([
                'clinic_id' => (int) $app->clinic_id, 'clinic_slug' => $safeSlug,
                'app_id' => (string) ($configJsonPayload['android_package_name'] ?? $app->android_package_name),
                'ios_bundle_id' => (string) ($configJsonPayload['ios_bundle_id'] ?? $app->ios_bundle_id),
                'app_name' => (string) ($configJsonPayload['app_name'] ?? $app->app_name), 'version' => (string) $version,
                'build_number' => $buildNumber, 'primary_color' => (string) ($configJsonPayload['primary_color'] ?? $app->primary_color),
                'secondary_color' => (string) (array_key_exists('secondary_color', $configJsonPayload)
                    ? $configJsonPayload['secondary_color'] : ($app->secondary_color ?? '')),
            ], true).";\n";
            if (file_put_contents($configPath, $configContent) === false) {
                throw new \RuntimeException('Could not write build configuration.');
            }

            $configJsonPath = $workspace.DIRECTORY_SEPARATOR.'clinic_config.json';
            if (file_put_contents(
                $configJsonPath,
                json_encode($configJsonPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
            ) === false) {
                throw new \RuntimeException('Could not write build configuration JSON.');
            }

            $log .= "[{$ts}] Generated isolated workspace config at: {$workspace}\n";

            $buildProjectPath = $workspace.DIRECTORY_SEPARATOR.'project';
            $processEnv = array_fill_keys(array_unique(array_merge(array_keys($_SERVER), array_keys($_ENV), array_keys(getenv()))), false);
            foreach (['PATH', 'HOME', 'USERPROFILE', 'SystemRoot', 'TEMP', 'TMP', 'JAVA_HOME', 'ANDROID_HOME', 'ANDROID_SDK_ROOT', 'LANG', 'LC_ALL'] as $key) {
                $value = getenv($key);
                if ($value !== false) {
                    $processEnv[$key] = $value;
                }
            }
            $toolDirectories = $this->buildToolDirectories();
            if ($toolDirectories !== []) {
                $processEnv['PATH'] = implode(PATH_SEPARATOR, $toolDirectories).PATH_SEPARATOR.($processEnv['PATH'] ?? '');
            }
            $signingKeys = ['ANDROID_KEYSTORE_PATH', 'ANDROID_KEYSTORE_FILE', 'ANDROID_KEYSTORE_PASSWORD', 'ANDROID_KEY_ALIAS', 'ANDROID_KEY_PASSWORD',
                'MATCH_PASSWORD', 'MATCH_GIT_BASIC_AUTHORIZATION', 'MATCH_GIT_BEARER_AUTHORIZATION',
                'APP_STORE_CONNECT_API_KEY_ID', 'APP_STORE_CONNECT_API_ISSUER_ID', 'APP_STORE_CONNECT_API_KEY_PATH',
                'FASTLANE_PASSWORD', 'FASTLANE_SESSION'];
            foreach ((array) config('clinicapps.build_signing_env', []) as $key) {
                if (in_array($key, $signingKeys, true) && ($value = getenv($key)) !== false) {
                    $processEnv[$key] = $value;
                }
            }
            $processEnv = array_merge($processEnv, [
                'CLINIC_ID' => (string) $app->clinic_id,
                'CLINIC_SLUG' => $safeSlug,
                'BUILD_NUMBER' => (string) $buildNumber,
                'CLINIC_CONFIG_PATH' => $configPath,
                'CLINIC_JSON_PATH' => $configJsonPath,
                'BUILD_WORKSPACE_DIR' => $workspace,
                'BUILD_OUTPUT_DIR' => $outputDir,
                'ANDROID_OUTPUT_PATH' => $expectedAndroidOutput,
                'IOS_OUTPUT_PATH' => $expectedIosOutput,
                'GRADLE_USER_HOME' => $workspace.DIRECTORY_SEPARATOR.'gradle',
                'COMPOSER_HOME' => $workspace.DIRECTORY_SEPARATOR.'composer-home',
                'COMPOSER_CACHE_DIR' => $workspace.DIRECTORY_SEPARATOR.'composer-cache',
                'npm_config_cache' => $workspace.DIRECTORY_SEPARATOR.'npm-cache',
                'npm_config_userconfig' => $workspace.DIRECTORY_SEPARATOR.'npm-user-config',
            ]);
            if ($assetFiles !== []) {
                $processEnv['CLINIC_ICON_PATH'] = $assetFiles['icon'];
                $processEnv['CLINIC_SPLASH_PATH'] = $assetFiles['splash_screen'];
            }
            $trustedOrigin = config('nativephp.android.trusted_origin');
            if (is_string($trustedOrigin) && $trustedOrigin !== '') {
                $processEnv['NATIVEPHP_ANDROID_TRUSTED_ORIGIN'] = $trustedOrigin;
            }
            $cloneEnv = array_merge($processEnv, ['GIT_CONFIG_NOSYSTEM' => '1', 'GIT_CONFIG_GLOBAL' => PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null']);
            foreach ($signingKeys as $key) {
                $cloneEnv[$key] = false;
            }
            $clone = Process::env($cloneEnv)->timeout(120)->run(['git', 'clone', '--no-local', '--', (string) config('clinicapps.build_project_path'), $buildProjectPath]);
            if (! $clone->successful() || ! is_dir($buildProjectPath)) {
                throw new \RuntimeException('Could not create isolated build checkout.');
            }
            if (! is_file($buildProjectPath.DIRECTORY_SEPARATOR.'fastlane'.DIRECTORY_SEPARATOR.'Fastfile')) {
                throw new \RuntimeException('The committed build project does not contain fastlane/Fastfile.');
            }

            $commitSha = null;
            if (is_file($buildProjectPath.DIRECTORY_SEPARATOR.'.git'.DIRECTORY_SEPARATOR.'HEAD')) {
                $revParse = Process::path($buildProjectPath)->env($cloneEnv)->timeout(10)->run(['git', 'rev-parse', 'HEAD']);
                if ($revParse->successful()) {
                    $candidateSha = trim($revParse->output());
                    if (preg_match('/^[0-9a-f]{40}$/i', $candidateSha) === 1) {
                        $commitSha = strtolower($candidateSha);
                        $configJsonPayload['source_commit_sha'] = $commitSha;
                        $log .= "[{$ts}] Source commit SHA: {$commitSha}\n";
                    }
                }
            }

            $builtAndroid = false;
            $builtIos = false;
            $platformErrors = [];
            if (in_array($targetPlatform, ['android', 'both'], true)) {
                try {
                    $result = Process::path($buildProjectPath)
                        ->env($processEnv)
                        ->timeout($platformTimeout)
                        ->run([
                            'fastlane',
                            'android',
                            'build',
                            "clinic_config_path:{$configPath}",
                            "clinic_json_path:{$configJsonPath}",
                            "output_dir:{$outputDir}",
                            "output_name:{$androidFileName}",
                        ]);

                    $log .= "[{$ts}] Fastlane Android process finished.\n";
                    if (! $result->successful()) {
                        $this->logBuildProcessFailure('android', $result, $processEnv, (int) $app->clinic_id, (int) $app->id, $buildNumber);
                        throw new \RuntimeException('Android build failed.');
                    }
                    if (! $this->isValidBuildArchive($expectedAndroidOutput, $outputDir, 'android')) {
                        throw new \RuntimeException("Android build did not produce isolated artifact at: {$expectedAndroidOutput}");
                    }
                    $builtAndroid = true;
                } catch (\Throwable $exception) {
                    $platformErrors['android'] = $exception->getMessage();
                    $log .= "[{$ts}] Android build failed.\n";
                }
            }

            if (in_array($targetPlatform, ['ios', 'both'], true)) {
                try {
                    $result = Process::path($buildProjectPath)
                        ->env($processEnv)
                        ->timeout($platformTimeout)
                        ->run([
                            'fastlane',
                            'ios',
                            'build',
                            "clinic_config_path:{$configPath}",
                            "clinic_json_path:{$configJsonPath}",
                            "output_dir:{$outputDir}",
                            "output_name:{$iosFileName}",
                        ]);

                    $log .= "[{$ts}] Fastlane iOS process finished.\n";
                    if (! $result->successful()) {
                        $this->logBuildProcessFailure('ios', $result, $processEnv, (int) $app->clinic_id, (int) $app->id, $buildNumber);
                        throw new \RuntimeException('iOS build failed.');
                    }
                    if (! $this->isValidBuildArchive($expectedIosOutput, $outputDir, 'ios')) {
                        throw new \RuntimeException("iOS build did not produce isolated artifact at: {$expectedIosOutput}");
                    }
                    $builtIos = true;
                } catch (\Throwable $exception) {
                    $platformErrors['ios'] = $exception->getMessage();
                    $log .= "[{$ts}] iOS build failed.\n";
                }
            }

            if (! $builtAndroid && ! $builtIos) {
                throw new \RuntimeException(implode('; ', $platformErrors));
            }

            $buildsDir = $names['builds_dir'];
            if ($this->privateBuildDirectory((int) $app->clinic_id, true) === null) {
                throw new \RuntimeException('Private build storage is unavailable or unsafe.');
            }

            $artifacts = [
                'build_number' => $buildNumber,
                'platform' => $targetPlatform,
                'source_commit_sha' => $commitSha,
                'config_json_url' => route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'json', 'clinic_id' => $app->clinic_id]),
                'config_payload' => $configJsonPayload,
                'completed_at' => now()->format('Y-m-d H:i:s'),
                'failed_platforms' => array_keys($platformErrors),
            ];

            if ($builtAndroid) {
                $destRelative = $this->persistTrackedBuildArtifact($createdArtifacts, (int) $app->clinic_id, $androidFileName, $expectedAndroidOutput, true);
                $artifacts['android_aab_url'] = route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'aab', 'clinic_id' => $app->clinic_id]);
                $artifacts['android_aab_path'] = $destRelative;
                $log .= "[{$ts}] Copied isolated AAB to permanent private storage: {$destRelative}\n";
            }

            if ($builtIos) {
                $destRelative = $this->persistTrackedBuildArtifact($createdArtifacts, (int) $app->clinic_id, $iosFileName, $expectedIosOutput, true);
                $artifacts['ios_ipa_url'] = route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'ipa', 'clinic_id' => $app->clinic_id]);
                $artifacts['ios_ipa_path'] = $destRelative;
                $log .= "[{$ts}] Copied isolated IPA to permanent private storage: {$destRelative}\n";
            }

            $jsonRelative = $this->persistTrackedBuildArtifact($createdArtifacts, (int) $app->clinic_id, $names['json'], json_encode($configJsonPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            $artifacts['config_json_path'] = $jsonRelative;

            $log .= '['.now()->format('Y-m-d H:i:s').'] Build #'.$buildNumber.($platformErrors === [] ? " completed successfully (REAL BUILD).\n" : " completed partially; at least one platform failed.\n");

            return ['success' => $platformErrors === [], 'log' => $log, 'artifacts' => $artifacts, '_created_artifacts' => $createdArtifacts];
        } catch (\Throwable $e) {
            $this->discardCreatedBuildArtifacts((int) $app->clinic_id, $createdArtifacts);
            $log .= '['.now()->format('Y-m-d H:i:s').'] BUILD FAILED: '.$e->getMessage()."\n";

            return ['success' => false, 'log' => $log, 'artifacts' => []];
        } finally {
            if (File::isDirectory($workspace)) {
                $this->deleteBuildWorkspace($workspace);
            }
        }
    }

    /** Check archive structure and reject output paths that resolve outside the session. */
    protected function isValidBuildArchive(string $file, string $outputDir, string $platform): bool
    {
        $sessionRoot = realpath(storage_path('app/tmp/build_sessions'));
        $workspace = realpath(dirname($outputDir));
        $root = realpath($outputDir);
        $resolved = realpath($file);
        if ($sessionRoot === false || $workspace === false || $root === false || $resolved === false || is_link($file)) {
            return false;
        }
        $samePath = static fn (string $left, string $right): bool => PHP_OS_FAMILY === 'Windows'
            ? strcasecmp($left, $right) === 0
            : $left === $right;
        if (! $samePath($workspace, $sessionRoot.DIRECTORY_SEPARATOR.basename(dirname($outputDir)))
            || ! $samePath($root, $workspace.DIRECTORY_SEPARATOR.'outputs')
            || ! $samePath(dirname($resolved), $root)
            || ! is_file($resolved) || ! class_exists(\ZipArchive::class)) {
            return false;
        }
        $archive = new \ZipArchive;
        if ($archive->open($resolved, \ZipArchive::RDONLY) !== true) {
            return false;
        }
        try {
            if ($platform === 'android') {
                return $archive->locateName('BundleConfig.pb') !== false
                    && $archive->locateName('base/manifest/AndroidManifest.xml') !== false;
            }
            if ($platform === 'ios') {
                for ($i = 0; $i < $archive->numFiles; $i++) {
                    if (preg_match('~^Payload/[^/]+\.app/Info\.plist$~', (string) $archive->getNameIndex($i))) {
                        return true;
                    }
                }
            }

            return false;
        } finally {
            $archive->close();
        }
    }

    /**
     * Keep the tail of a failed Fastlane run in the server log (never the admin-visible build log),
     * with every secret-looking environment value redacted, so failures can be diagnosed after the
     * isolated workspace is cleaned up.
     */
    protected function logBuildProcessFailure(string $platform, \Illuminate\Contracts\Process\ProcessResult $result, array $processEnv, int $clinicId, int $appId, int $buildNumber): void
    {
        $output = trim($result->output()."\n".$result->errorOutput());
        foreach ($processEnv as $name => $value) {
            if (is_string($value) && strlen($value) >= 4
                && preg_match('/PASS|SECRET|TOKEN|KEY|CREDENTIAL|AUTH|CERT|P12|SESSION/i', (string) $name) === 1) {
                $output = str_replace($value, '[REDACTED]', $output);
            }
        }
        $lines = preg_split('/\R/', $output) ?: [];
        Log::warning("Clinic app {$platform} build process failed.", [
            'clinic_id' => $clinicId,
            'app_id' => $appId,
            'build_number' => $buildNumber,
            'exit_code' => $result->exitCode(),
            'output_tail' => implode("\n", array_slice($lines, -80)),
        ]);
    }

    /** Raise (never lower) the PHP memory limit for this process. */
    protected function ensureMinimumMemoryLimit(int $minimumBytes): void
    {
        $current = trim((string) ini_get('memory_limit'));
        if ($current === '' || $current === '-1') {
            return;
        }
        if (ini_parse_quantity($current) < $minimumBytes) {
            @ini_set('memory_limit', (string) $minimumBytes);
        }
    }

    /** Copy the queued, validated images into the isolated build session as PNG files. */
    protected function stageBuildAssets(string $workspace, array $assets): array
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagepng')) {
            throw new \RuntimeException('The PHP GD extension is required for clinic build images.');
        }
        // A 2732x2732 splash decodes to ~30 MB in GD on top of the worker's framework footprint,
        // which exhausts PHP's common 128M default and kills the queue worker mid-build.
        $this->ensureMinimumMemoryLimit(512 * 1024 * 1024);
        $storageConfig = app(\App\Services\Storage\StorageConfigService::class);
        $storageConfig->applyRuntimeConfig();
        $result = [];
        foreach (['icon' => 2 * 1024 * 1024, 'splash_screen' => 4 * 1024 * 1024] as $field => $limit) {
            $path = $assets[$field] ?? null;
            $expectedHash = $assets[$field.'_sha256'] ?? null;
            if (! is_string($path) || $path === '' || str_contains($path, '..') || str_contains($path, '\\')
                || str_contains($path, ':') || str_starts_with($path, '/')
                || ! is_string($expectedHash) || ! preg_match('/^[a-f0-9]{64}$/', $expectedHash)) {
                throw new \RuntimeException('Clinic build image snapshot is invalid.');
            }
            $disk = Storage::disk('public')->exists($path) ? 'public' : $storageConfig->publicDisk();
            $stream = Storage::disk($disk)->readStream($path);
            if (! is_resource($stream)) {
                throw new \RuntimeException('A clinic build image is unavailable.');
            }
            try {
                $bytes = stream_get_contents($stream, $limit + 1);
            } finally {
                fclose($stream);
            }
            if (! is_string($bytes) || strlen($bytes) > $limit || ! hash_equals($expectedHash, hash('sha256', $bytes))) {
                throw new \RuntimeException('A clinic build image changed after the build was queued.');
            }
            $image = @imagecreatefromstring($bytes);
            if ($image === false) {
                throw new \RuntimeException('A clinic build image is invalid.');
            }
            $destination = $workspace.DIRECTORY_SEPARATOR.($field === 'icon' ? 'clinic-icon.png' : 'clinic-splash.png');
            try {
                imagealphablending($image, false);
                imagesavealpha($image, true);
                if (! imagepng($image, $destination)) {
                    throw new \RuntimeException('Could not prepare clinic build images.');
                }
            } finally {
                imagedestroy($image);
            }
            $result[$field] = $destination;
        }

        return $result;
    }

    /** Resolve only the expected clinic directory beneath the configured private disk. */
    protected function privateBuildDirectory(int $clinicId, bool $create): ?string
    {
        if ($clinicId <= 0) {
            return null;
        }
        $disk = Storage::disk('local');
        $root = realpath($disk->path(''));
        if ($root === false) {
            return null;
        }
        $samePath = static fn (string $left, string $right): bool => PHP_OS_FAMILY === 'Windows'
            ? strcasecmp($left, $right) === 0
            : $left === $right;
        $basePath = $disk->path('builds');
        if (! file_exists($basePath) && ! is_link($basePath) && $create) {
            $disk->makeDirectory('builds');
        }
        $base = realpath($basePath);
        if ($base === false || ! $samePath($base, $root.DIRECTORY_SEPARATOR.'builds')) {
            return null;
        }
        $relative = 'builds/'.$clinicId;
        $clinicPath = $disk->path($relative);
        if (! file_exists($clinicPath) && ! is_link($clinicPath) && $create) {
            $disk->makeDirectory($relative);
        }
        $clinicDir = realpath($clinicPath);
        if ($clinicDir === false || ! is_dir($clinicDir) || ! $samePath($clinicDir, $base.DIRECTORY_SEPARATOR.$clinicId)) {
            return null;
        }

        return $clinicDir;
    }

    /** Create a new artifact without following or overwriting an existing path. */
    protected function persistPrivateBuildArtifact(int $clinicId, string $filename, string $content, bool $sourceFile = false): string
    {
        $directory = $this->privateBuildDirectory($clinicId, true);
        if ($directory === null || basename($filename) !== $filename || str_contains($filename, '\\') || str_contains($filename, '/')) {
            throw new \RuntimeException('Private build storage is unavailable or unsafe.');
        }
        $input = $sourceFile ? @fopen($content, 'rb') : fopen('php://temp', 'w+b');
        if ($input === false) {
            throw new \RuntimeException('Could not read build artifact.');
        }
        try {
            if (! $sourceFile) {
                if (fwrite($input, $content) !== strlen($content) || ! rewind($input)) {
                    throw new \RuntimeException('Could not prepare build artifact.');
                }
            }
            $size = fstat($input)['size'];
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $candidate = $attempt === 0 ? $filename : pathinfo($filename, PATHINFO_FILENAME).'_'.(string) \Illuminate\Support\Str::uuid().'.'.pathinfo($filename, PATHINFO_EXTENSION);
                $path = $directory.DIRECTORY_SEPARATOR.$candidate;
                $output = @fopen($path, 'xb');
                if ($output === false) {
                    if (file_exists($path) || is_link($path)) {
                        continue;
                    }
                    throw new \RuntimeException('Could not create build artifact.');
                }
                $success = false;
                try {
                    $success = stream_copy_to_stream($input, $output) === $size && fflush($output);
                } finally {
                    fclose($output);
                    if (! $success) {
                        @unlink($path);
                    }
                }
                if (! $success) {
                    throw new \RuntimeException('Could not write build artifact.');
                }

                return 'builds/'.$clinicId.'/'.$candidate;
            }
            throw new \RuntimeException('Could not allocate a unique build artifact.');
        } finally {
            fclose($input);
        }
    }

    /** Track only newly created files, so a later write failure can discard them safely. */
    protected function persistTrackedBuildArtifact(array &$created, int $clinicId, string $filename, string $content, bool $sourceFile = false): string
    {
        $relative = $this->persistPrivateBuildArtifact($clinicId, $filename, $content, $sourceFile);
        $path = Storage::disk('local')->path($relative);
        clearstatcache(true, $path);
        $stat = @stat($path);
        if ($stat !== false && ! empty($stat['ino'])) {
            $created[$relative] = [$stat['dev'], $stat['ino']];
        }

        return $relative;
    }

    protected function discardCreatedBuildArtifacts(int $clinicId, array $created): void
    {
        $directory = $this->privateBuildDirectory($clinicId, false);
        if ($directory === null) {
            return;
        }
        foreach ($created as $relative => $identity) {
            $prefix = 'builds/'.$clinicId.'/';
            if (! str_starts_with($relative, $prefix) || basename($relative) !== substr($relative, strlen($prefix))) {
                continue;
            }
            $path = $directory.DIRECTORY_SEPARATOR.basename($relative);
            clearstatcache(true, $path);
            $stat = @lstat($path);
            if ($stat === false || is_link($path) || ! is_file($path)
                || [$stat['dev'], $stat['ino']] !== $identity) {
                continue;
            }
            if (! @unlink($path)) {
                Log::warning('Unable to remove incomplete build artifact.', ['clinic_id' => $clinicId, 'filename' => basename($path)]);
            }
        }
    }

    /** Delete only a direct session child; never follow a link out of that session. */
    protected function deleteBuildWorkspace(string $workspace): void
    {
        $root = realpath(storage_path('app/tmp/build_sessions'));
        $session = realpath($workspace);
        if ($root === false || $session === false || is_link($workspace)
            || dirname($session) !== $root
            || ! preg_match('/^[0-9]+_[0-9]+_[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', basename($session))) {
            Log::warning('Refused to remove an invalid clinic build workspace.');

            return;
        }

        $remove = function (string $directory) use (&$remove, $session): void {
            foreach (new \DirectoryIterator($directory) as $item) {
                if ($item->isDot()) {
                    continue;
                }
                $path = $item->getPathname();
                if ($item->isLink()) {
                    if (PHP_OS_FAMILY === 'Windows' && $item->isDir()) {
                        @rmdir($path);
                    } else {
                        @unlink($path);
                    }

                    continue;
                }
                $resolved = realpath($path);
                $prefix = $session.DIRECTORY_SEPARATOR;
                $inside = $resolved !== false && (PHP_OS_FAMILY === 'Windows'
                    ? strncasecmp($resolved, $prefix, strlen($prefix)) === 0
                    : str_starts_with($resolved, $prefix));
                if (! $inside) {
                    // PHP may report Windows junctions as an unknown file type, even
                    // though realpath resolves their target. rmdir removes the junction
                    // itself and does not recurse into its target.
                    if (PHP_OS_FAMILY === 'Windows' && $resolved !== false) {
                        @rmdir($path);
                    }

                    continue;
                }
                if ($item->isDir()) {
                    $remove($path);
                } else {
                    // Git pack files are read-only on Windows and cannot be unlinked until writable.
                    if (PHP_OS_FAMILY === 'Windows') {
                        @chmod($path, 0666);
                    }
                    @unlink($path);
                }
            }
            @rmdir($directory);
        };
        try {
            $remove($session);
        } catch (\Throwable) {
            Log::warning('Unable to inspect clinic build workspace for cleanup.', ['workspace' => basename($session)]);
        }
        if (is_dir($session)) {
            Log::warning('Could not completely remove clinic build workspace.', ['workspace' => basename($session)]);
        }
    }

    public function sanitizeBuildLog(string $log): string
    {
        $log = preg_replace('/(?im)\b(authorization\s*[:=]\s*)[^\r\n]+/', '$1[REDACTED]', $log) ?? '';
        $log = preg_replace('/(?i)(password|secret|token|api[_-]?key|authorization|keystore)(\s*[:=]\s*)([^\s,;]+)/', '$1$2[REDACTED]', $log) ?? '';
        foreach (array_merge((array) getenv(), $_ENV, $_SERVER) as $name => $value) {
            if (is_string($name) && preg_match('/(?:KEY|SECRET|PASSWORD|TOKEN|CREDENTIAL|PRIVATE)/i', $name) && is_string($value) && strlen($value) >= 6) {
                $log = str_replace($value, '[REDACTED]', $log);
            }
        }
        foreach (array_filter([base_path(), storage_path(), (string) config('clinicapps.build_project_path')]) as $path) {
            $log = str_ireplace($path, '[PATH]', $log);
        }

        return mb_strcut($log, max(0, strlen($log) - 65536), 65536, 'UTF-8');
    }

    /**
     * Build the standardized app config JSON payload for a build session.
     */
    protected function buildConfigJsonPayload(ClinicApp $app, ?Clinic $clinic, int $buildNumber, string $timestamp): array
    {
        $activeFeatures = $clinic ? $this->clinicFeatureService->getActiveFeaturesForAppConfig($clinic) : [];

        return [
            'app_name' => $app->app_name,
            'clinic_id' => $clinic ? $clinic->id : $app->clinic_id,
            'clinic_slug' => $clinic ? $clinic->slug : ('clinic_'.$app->clinic_id),
            'app_mode' => $app->app_mode ?: 'white_label',
            'version' => $app->version ?? '1.0.0',
            'build_number' => $buildNumber,
            'android_package_name' => $app->android_package_name,
            'ios_bundle_id' => $app->ios_bundle_id,
            'primary_color' => $app->primary_color,
            'secondary_color' => $app->secondary_color,
            'icon_url' => $app->icon_url,
            'splash_url' => $app->splash_url,
            'active_features' => array_keys($activeFeatures),
            'multi_language_enabled' => $clinic ? $this->clinicFeatureService->isMultiLanguageEnabled($clinic) : false,
            'generated_at' => $timestamp,
        ];
    }

    /**
     * Disconnect idle database connections before long-running external processes.
     */
    protected function disconnectIdleDatabase(?string $connectionName = null): void
    {
        $connection = DB::connection($connectionName);

        if ($connection->transactionLevel() > 0) {
            return;
        }

        if ($connection->getDriverName() === 'sqlite' && $connection->getDatabaseName() === ':memory:') {
            return;
        }

        $connection->disconnect();
    }

    /**
     * Ensure the database connection is alive (and reconnect if MySQL timed out).
     */
    protected function ensureFreshDatabaseConnection(?string $connectionName = null): void
    {
        $connection = DB::connection($connectionName);

        if ($connection->transactionLevel() > 0) {
            return;
        }

        if ($connection->getDriverName() === 'sqlite' && $connection->getDatabaseName() === ':memory:') {
            return;
        }

        try {
            $connection->getPdo();
            $connection->select('SELECT 1');
        } catch (\Throwable) {
            $connection->reconnect();
        }
    }

    /**
     * Notify admins without letting notification failures break build state persistence.
     */
    protected function notifyAdminsSafely(ClinicApp $app, string $status, ?string $notes = null): void
    {
        try {
            if ($status === 'ready' && ! empty(($app->build_artifacts ?? [])['simulated'])
                && (int) (($app->build_artifacts ?? [])['build_number'] ?? 0) === (int) $app->build_number) {
                $notes = trim(($notes ? $notes.' ' : '').__('apps.simulated_build_notice'));
            }
            app(\Modules\Notification\Services\AdminNotificationService::class)->notifyAppStatusChanged($app, $status, $notes);
        } catch (\Throwable $e) {
            Log::warning('[AdminNotification] Failed to notify app build: '.$e->getMessage());
        }
    }

    /**
     * Resolve sanitized, clinic-scoped artifact filenames consistently across real builds,
     * simulated builds, and artifact downloads.
     *
     * @return array{safe_slug: string, version: string, builds_dir: string, aab: string, ipa: string, json: string}
     */
    protected function resolveArtifactFilenames(ClinicApp $app, ?Clinic $clinic, int $buildNumber, array $snapshot = []): array
    {
        $slug = $snapshot['clinic_slug'] ?? ($clinic ? $clinic->slug : 'clinic_'.$app->clinic_id);
        $safeSlug = Str::slug((string) $slug, '_') ?: 'clinic_'.$app->clinic_id;
        $version = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($snapshot['version'] ?? $app->version ?: '1.0.0')) ?: '1.0.0';

        return [
            'safe_slug' => $safeSlug,
            'version' => $version,
            'builds_dir' => "builds/{$app->clinic_id}",
            'aab' => "{$safeSlug}_v{$version}_b{$buildNumber}.aab",
            'ipa' => "{$safeSlug}_v{$version}_b{$buildNumber}.ipa",
            'json' => "{$safeSlug}_config_b{$buildNumber}.json",
        ];
    }

    /**
     * Generate physical build files on disk and return artifact metadata.
     */
    public function generatePhysicalBuildArtifacts(ClinicApp $app, int $buildNumber, array $configJsonPayload, string $targetPlatform = 'both'): array
    {
        $clinic = $app->clinic ?? ($app->clinic_id ? Clinic::find($app->clinic_id) : null);
        $names = $this->resolveArtifactFilenames($app, $clinic, $buildNumber);
        $version = $names['version'];

        // Private local storage directory — never exposed via public URL directly.
        $buildsDir = $names['builds_dir'];
        if ($this->privateBuildDirectory((int) $app->clinic_id, true) === null) {
            throw new \RuntimeException('Private build storage is unavailable or unsafe.');
        }

        $aabFileName = "{$buildsDir}/{$names['aab']}";
        $ipaFileName = "{$buildsDir}/{$names['ipa']}";
        $jsonFileName = "{$buildsDir}/{$names['json']}";

        $aabContent = "====================================================\n";
        $aabContent .= "DLINIC PLATFORM - ANDROID APP BUNDLE (AAB)\n";
        $aabContent .= "[SIMULATED FILE - NOT A REAL, INSTALLABLE OR STORE-READY AAB]\n";
        $aabContent .= "====================================================\n";
        $aabContent .= "App Name: {$app->app_name}\n";
        $aabContent .= 'Clinic: '.($clinic ? $clinic->name : '')."\n";
        $aabContent .= "Package Name: {$app->android_package_name}\n";
        $aabContent .= "Version Name: {$version}\n";
        $aabContent .= "Build Code: {$buildNumber}\n";
        $aabContent .= "Primary Color: {$app->primary_color}\n";
        $aabContent .= 'Generated At: '.now()->toIso8601String()."\n";
        $aabContent .= "====================================================\n";

        $ipaContent = "====================================================\n";
        $ipaContent .= "DLINIC PLATFORM - iOS PACKAGE ARCHIVE (IPA)\n";
        $ipaContent .= "[SIMULATED FILE - NOT A REAL, INSTALLABLE OR STORE-READY IPA]\n";
        $ipaContent .= "====================================================\n";
        $ipaContent .= "App Name: {$app->app_name}\n";
        $ipaContent .= 'Clinic: '.($clinic ? $clinic->name : '')."\n";
        $ipaContent .= "Bundle Identifier: {$app->ios_bundle_id}\n";
        $ipaContent .= "Version Name: {$version}\n";
        $ipaContent .= "Build Code: {$buildNumber}\n";
        $ipaContent .= "Primary Color: {$app->primary_color}\n";
        $ipaContent .= 'Generated At: '.now()->toIso8601String()."\n";
        $ipaContent .= "====================================================\n";

        $jsonContent = json_encode($configJsonPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $createdArtifacts = [];
        try {
            if (in_array($targetPlatform, ['android', 'both'], true)) {
                $aabFileName = $this->persistTrackedBuildArtifact($createdArtifacts, (int) $app->clinic_id, $names['aab'], $aabContent);
            }
            if (in_array($targetPlatform, ['ios', 'both'], true)) {
                $ipaFileName = $this->persistTrackedBuildArtifact($createdArtifacts, (int) $app->clinic_id, $names['ipa'], $ipaContent);
            }
            $jsonFileName = $this->persistTrackedBuildArtifact($createdArtifacts, (int) $app->clinic_id, $names['json'], $jsonContent);
        } catch (\Throwable $exception) {
            $this->discardCreatedBuildArtifacts((int) $app->clinic_id, $createdArtifacts);
            throw $exception;
        }

        $artifacts = [
            'build_number' => $buildNumber,
            'platform' => $targetPlatform,
            'config_json_url' => route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'json', 'clinic_id' => $app->clinic_id]),
            'config_json_path' => $jsonFileName,
            'config_payload' => $configJsonPayload,
            'completed_at' => now()->format('Y-m-d H:i:s'),
        ];
        if (in_array($targetPlatform, ['android', 'both'], true)) {
            $artifacts['android_aab_url'] = route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'aab', 'clinic_id' => $app->clinic_id]);
            $artifacts['android_aab_path'] = $aabFileName;
        }
        if (in_array($targetPlatform, ['ios', 'both'], true)) {
            $artifacts['ios_ipa_url'] = route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'ipa', 'clinic_id' => $app->clinic_id]);
            $artifacts['ios_ipa_path'] = $ipaFileName;
        }

        return $artifacts;
    }

    /**
     * Download physical build artifact file.
     *
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function downloadArtifact(ClinicApp $app, string $type)
    {
        $clinic = $app->clinic;
        if (! $clinic && $app->clinic_id) {
            $clinic = Clinic::find($app->clinic_id);
        }

        $artifacts = $app->build_artifacts ?? [];
        $buildNumber = (int) ($artifacts['build_number'] ?? $app->build_number ?: 1);
        $names = $this->resolveArtifactFilenames($app, $clinic, $buildNumber);

        // Private storage directory — files are served only after controller authorization checks.
        $buildsDir = $names['builds_dir'];
        $clinicDir = $this->privateBuildDirectory((int) $app->clinic_id, false);
        abort_if($clinicDir === null, 404, __('apps.artifact_not_found'));

        $artifactSpecs = [
            'aab' => ['filename' => $names['aab'], 'content_type' => 'application/octet-stream'],
            'ipa' => ['filename' => $names['ipa'], 'content_type' => 'application/octet-stream'],
            'json' => ['filename' => $names['json'], 'content_type' => 'application/json'],
        ];

        abort_unless(isset($artifactSpecs[$type]), 404);
        $spec = $artifactSpecs[$type];
        $key = ['aab' => 'android_aab', 'ipa' => 'ios_ipa', 'json' => 'config_json'][$type];
        abort_unless(! empty($artifacts[$key.'_url']) || ! empty($artifacts[$key.'_path']), 404);
        $legacyPayload = is_array($artifacts['config_payload'] ?? null) ? $artifacts['config_payload'] : [];
        $legacySlug = Str::slug((string) ($legacyPayload['clinic_slug'] ?? $names['safe_slug']), '_') ?: $names['safe_slug'];
        $legacyVersion = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($legacyPayload['version'] ?? $names['version'])) ?: '1.0.0';
        $legacyName = match ($type) {
            'json' => $legacySlug.'_config.json',
            'aab', 'ipa' => "{$legacySlug}_v{$legacyVersion}_b{$buildNumber}.{$type}",
        };
        $relativePath = $artifacts[$key.'_path'] ?? "{$buildsDir}/{$legacyName}";
        if (empty($artifacts[$key.'_path']) && ! Storage::disk('local')->exists($relativePath)) {
            $pattern = $type === 'json'
                ? '/^.+_config\.json$/'
                : '/^.+_v[A-Za-z0-9._-]+_b'.preg_quote((string) $buildNumber, '/').'\.'.preg_quote($type, '/').'$/';
            $matches = array_values(array_filter(Storage::disk('local')->files($buildsDir), fn (string $path): bool => preg_match($pattern, basename($path)) === 1));
            if (count($matches) === 1) {
                $relativePath = $matches[0];
            }
        }
        abort_unless(is_string($relativePath) && str_starts_with($relativePath, $buildsDir.'/') && basename($relativePath) === substr($relativePath, strlen($buildsDir) + 1), 404);
        $fullPath = Storage::disk('local')->path($relativePath);
        $resolvedFile = realpath($fullPath);
        $sameDirectory = $resolvedFile !== false && (PHP_OS_FAMILY === 'Windows'
            ? strcasecmp(dirname($resolvedFile), $clinicDir) === 0
            : dirname($resolvedFile) === $clinicDir);
        abort_unless($sameDirectory && ! is_link($fullPath) && is_file($fullPath), 404, __('apps.artifact_not_found'));

        return Storage::disk('local')->download($relativePath, basename($relativePath), [
            'Content-Type' => $spec['content_type'],
        ]);
    }

    /**
     * Statuses an admin may set manually. "building" is owned exclusively by the build
     * pipeline (triggerBuild / queued build jobs): setting it by hand would permanently
     * block new builds because triggerBuild() refuses to start while an app is building.
     */
    public const MANUAL_PUBLISHING_STATUSES = ['draft', 'ready', 'submitted', 'in_review', 'published', 'rejected'];

    protected function assertAllowedPublishingTransition(ClinicApp $app, string $status): void
    {
        if (! in_array($status, self::MANUAL_PUBLISHING_STATUSES, true)) {
            throw ValidationException::withMessages([
                'status' => __('validation.in', ['attribute' => 'status']),
            ]);
        }

        // While a build is running only a manual reset to draft (stuck-build recovery) is allowed.
        if ($app->status === 'building' && $status !== 'draft') {
            throw ValidationException::withMessages([
                'status' => __('apps.build_already_in_progress'),
            ]);
        }

        if ($status === 'published' && (int) $app->build_number <= 0) {
            throw ValidationException::withMessages([
                'status' => 'لا يمكن تعيين التطبيق كمنشور قبل إتمام عملية بناء واحدة على الأقل.',
            ]);
        }
        if (in_array($status, ['submitted', 'in_review', 'published'], true) && ! empty(($app->build_artifacts ?? [])['simulated'])) {
            throw ValidationException::withMessages(['status' => __('apps.simulated_publish_blocked')]);
        }
    }

    /**
     * Update the App Store / Google Play publishing status and links.
     */
    public function updatePublishingStatus(ClinicApp $app, array $data): ClinicApp
    {
        return app(TenantManager::class)->runForClinicId($app->clinic_id ? (int) $app->clinic_id : null, function () use ($app, $data): ClinicApp {
            $tenantConn = (new ClinicApp)->getConnectionName();

            return DB::connection($tenantConn)->transaction(function () use ($app, $data): ClinicApp {
                $status = (string) ($data['status'] ?? '');

                /** @var ClinicApp $lockedApp */
                $lockedApp = ClinicApp::withoutGlobalScopes()
                    ->whereKey($app->getKey())
                    ->when($app->clinic_id, fn ($query) => $query->where('clinic_id', $app->clinic_id))
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->assertAllowedPublishingTransition($lockedApp, $status);

                $app->setRawAttributes($lockedApp->getAttributes(), true);
                $clinic = $app->clinic;

                $updateData = [
                    'status' => $status,
                    'google_play_url' => $data['google_play_url'] ?? $app->google_play_url,
                    'app_store_url' => $data['app_store_url'] ?? $app->app_store_url,
                    'rejection_reason' => ($status === 'rejected') ? ($data['rejection_reason'] ?? $app->rejection_reason) : null,
                ];

                $app->update($updateData);

                // If Published, sync status to Clinic model
                if ($status === 'published') {
                    $clinic->update([
                        'app_store_status' => 'published',
                        'google_play_status' => 'published',
                    ]);
                } elseif ($status === 'in_review' || $status === 'submitted') {
                    $clinic->update([
                        'app_store_status' => 'under_review',
                        'google_play_status' => 'under_review',
                    ]);
                }

                ActivityLog::create([
                    'clinic_id' => $clinic->id,
                    'causer_type' => auth()->check() ? get_class(auth()->user()) : null,
                    'causer_id' => auth()->id(),
                    'subject_type' => ClinicApp::class,
                    'subject_id' => $app->id,
                    'action' => 'update_app_status',
                    'description' => "تم تغيير حالة نشر تطبيق العيادة '{$app->app_name}' إلى '{$status}'.".($status === 'rejected' ? " (سبب الرفض: {$app->rejection_reason})" : ''),
                ]);

                // Notify Admins
                try {
                    app(\Modules\Notification\Services\AdminNotificationService::class)->notifyAppStatusChanged(
                        $app,
                        $status,
                        $data['rejection_reason'] ?? null
                    );
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('[AdminNotification] Failed to notify app status update: '.$e->getMessage());
                }

                return $app;
            });
        });
    }

    /**
     * Helper to validate the FORMAT of Android Package Name / iOS Bundle ID
     * (Reverse Domain Notation, e.g. com.myclinic.markazfrensy).
     * Rejects values like URLs (https://...) or plain slugs that are not
     * valid package/bundle identifiers.
     */
    protected function validatePackageAndBundleFormat(array $data): void
    {
        if (! empty($data['android_package_name']) && ! preg_match('/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)+$/', $data['android_package_name'])) {
            throw ValidationException::withMessages([
                'android_package_name' => 'صيغة اسم حزمة أندرويد غير صحيحة. يجب أن تكون بصيغة Reverse Domain مثل: com.myclinic.markazfrensy (بدون روابط أو رموز غير مسموحة).',
            ]);
        }

        if (! empty($data['ios_bundle_id']) && ! preg_match('/^[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)+$/', $data['ios_bundle_id'])) {
            throw ValidationException::withMessages([
                'ios_bundle_id' => 'صيغة معرّف حزمة iOS غير صحيحة. يجب أن تكون بصيغة Reverse Domain مثل: com.myclinic.markazfrensy (بدون روابط أو رموز غير مسموحة).',
            ]);
        }
    }

    /**
     * Helper to validate uniqueness of Android Package Name and iOS Bundle ID.
     */
    protected function validateUniquePackageAndBundle(array $data, ?int $ignoreAppId = null, ?int $ignoreClinicId = null): void
    {
        $this->validatePackageAndBundleFormat($data);

        $tenantManager = app(TenantManager::class);
        $checkExists = function (string $column, string $value) use ($ignoreAppId, $ignoreClinicId, $tenantManager): bool {
            if (! $tenantManager->isMultiDatabaseEnabled()) {
                return ClinicApp::withoutGlobalScopes()
                    ->where($column, $value)
                    ->when($ignoreAppId, fn ($q) => $q->where('id', '!=', $ignoreAppId))
                    ->exists();
            }

            $found = false;
            $tenantManager->forEachDatabase(function () use ($column, $value, $ignoreAppId, $ignoreClinicId, &$found): void {
                if ($found) {
                    return;
                }

                $query = ClinicApp::withoutGlobalScopes()->where($column, $value);
                if ($ignoreClinicId) {
                    $query->where('clinic_id', '!=', $ignoreClinicId);
                } elseif ($ignoreAppId) {
                    $query->where('id', '!=', $ignoreAppId);
                }

                if ($query->exists()) {
                    $found = true;
                }
            });

            return $found;
        };

        if (! empty($data['android_package_name']) && $checkExists('android_package_name', (string) $data['android_package_name'])) {
            throw ValidationException::withMessages([
                'android_package_name' => "اسم حزمة أندرويد ('{$data['android_package_name']}') مستخدم بالفعل لتطبيق عيادة أخرى. يجب أن يكون فريداً.",
            ]);
        }

        if (! empty($data['ios_bundle_id']) && $checkExists('ios_bundle_id', (string) $data['ios_bundle_id'])) {
            throw ValidationException::withMessages([
                'ios_bundle_id' => "معرّف حزمة iOS ('{$data['ios_bundle_id']}') مستخدم بالفعل لتطبيق عيادة أخرى. يجب أن يكون فريداً.",
            ]);
        }
    }

    /**
     * Helper to validate uniqueness of the App Name across all clinic apps.
     */
    protected function validateUniqueAppName(array $data, ?int $ignoreAppId = null, ?int $ignoreClinicId = null): void
    {
        if (empty($data['app_name'])) {
            return;
        }

        $tenantManager = app(TenantManager::class);
        $exists = false;

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $exists = ClinicApp::withoutGlobalScopes()
                ->where('app_name', $data['app_name'])
                ->when($ignoreAppId, fn ($q) => $q->where('id', '!=', $ignoreAppId))
                ->exists();
        } else {
            $tenantManager->forEachDatabase(function () use ($data, $ignoreAppId, $ignoreClinicId, &$exists): void {
                if ($exists) {
                    return;
                }

                $query = ClinicApp::withoutGlobalScopes()->where('app_name', $data['app_name']);
                if ($ignoreClinicId) {
                    $query->where('clinic_id', '!=', $ignoreClinicId);
                } elseif ($ignoreAppId) {
                    $query->where('id', '!=', $ignoreAppId);
                }

                if ($query->exists()) {
                    $exists = true;
                }
            });
        }

        if ($exists) {
            throw ValidationException::withMessages([
                'app_name' => "اسم التطبيق ('{$data['app_name']}') مستخدم بالفعل لتطبيق عيادة أخرى. يجب أن يكون فريداً.",
            ]);
        }
    }
}
