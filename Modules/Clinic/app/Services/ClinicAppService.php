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
                $search = $filters['search'];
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
            $search = $filters['search'];
            $matchingClinicIds = Clinic::query()
                ->where('name', 'like', "%{$search}%")
                ->orWhere('doctor_name', 'like', "%{$search}%")
                ->pluck('id')
                ->all();
        }

        $clinicsById = Clinic::select(['id', 'name', 'doctor_name'])->get()->keyBy('id');

        return $tenantManager->paginateAcrossDatabases(
            queryFactory: function () use ($filters, $matchingClinicIds) {
                $query = ClinicApp::withoutGlobalScopes()
                    ->select([
                        'id', 'clinic_id', 'app_name', 'icon', 'android_package_name',
                        'ios_bundle_id', 'version', 'build_number', 'primary_color',
                        'secondary_color', 'status', 'rejection_reason',
                        'google_play_url', 'app_store_url',
                    ]);

                if (! empty($filters['search'])) {
                    $search = $filters['search'];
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
            orderBy: [['id', 'desc']],
            hydrator: static function (ClinicApp $app) use ($clinicsById): void {
                $app->setRelation('clinic', $clinicsById->get($app->clinic_id));
            }
        );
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

        return $tenantManager->runInDatabase($clinic->getDatabaseName(), function () use ($clinic, $data, $iconFile, $splashFile): ClinicApp {
            $tenantConn = (new ClinicApp)->getConnectionName();

            return DB::connection($tenantConn)->transaction(function () use ($clinic, $data, $iconFile, $splashFile): ClinicApp {
                $app = ClinicApp::withoutGlobalScopes()->where('clinic_id', $clinic->id)->first();

                // Handle uploads via FileUploadService
                if ($iconFile) {
                    if ($app && $app->icon) {
                        $this->fileUploadService->delete($app->icon);
                    }
                    $data['icon'] = $this->fileUploadService->upload($iconFile, 'clinics/apps/icons');
                }

                if ($splashFile) {
                    if ($app && $app->splash_screen) {
                        $this->fileUploadService->delete($app->splash_screen);
                    }
                    $data['splash_screen'] = $this->fileUploadService->upload($splashFile, 'clinics/apps/splashes');
                }

                // Publishing state and store links are owned by updatePublishingStatus() and the
                // build pipeline; the configuration form can never set them.
                unset($data['status'], $data['google_play_url'], $data['app_store_url'], $data['rejection_reason']);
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
                            'build_logs' => ($app->build_logs ? $app->build_logs."\n" : '')
                                .'['.now()->format('Y-m-d H:i:s').'] Build #'.$app->build_number
                                .' marked superseded: app configuration changed after this build.',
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

    /**
     * Reap apps stuck in "building" longer than the given threshold.
     *
     * @return int Number of reverted apps.
     */
    public function reapStaleBuilds(int $olderThanHours = 2): int
    {
        $threshold = now()->subHours(max(1, $olderThanHours));
        $reverted = 0;

        ClinicApp::withoutGlobalScopes()
            ->where('status', 'building')
            ->where('updated_at', '<', $threshold)
            ->get()
            ->each(function (ClinicApp $app) use (&$reverted): void {
                $originalConnection = $app->getConnectionName();
                $originalModelConnection = $app->connection;
                $app->connection = null;
                $app->setConnection($originalConnection);
                $this->revertStuckBuildingApp((int) $app->id, (int) $app->build_number, 'تجاوز مهلة البناء المسموحة بدون اكتمال (stale build reaper).');
                $app->connection = $originalModelConnection;
                $reverted++;
            });

        return $reverted;
    }

    /**
     * Trigger a new automated build for Android & iOS (Build Factory).
     */
    public function triggerBuild(ClinicApp $app, string $targetPlatform = 'both'): ClinicApp
    {
        $simulate = (bool) config('clinicapps.simulate_build', true);

        // Production must never produce simulated (fake) artifacts marked ready.
        if ($simulate && app()->environment('production')) {
            throw ValidationException::withMessages([
                'status' => 'البناء التجريبي (Simulate) معطل في بيئة الإنتاج. عيّن CLINIC_APPS_SIMULATE_BUILD=false أو اربط مشروع Fastlane الحقيقي.',
            ]);
        }
        $tenantManager = app(TenantManager::class);
        $clinic = $app->clinic_id ? Clinic::find($app->clinic_id) : null;
        $targetDb = $clinic ? $clinic->getDatabaseName() : $tenantManager->getDefaultTenantDatabaseName();

        $state = $tenantManager->runInDatabase($targetDb, function () use ($app, $targetPlatform, $simulate): array {
            $tenantConn = (new ClinicApp)->getConnectionName();

            return DB::connection($tenantConn)->transaction(function () use ($app, $targetPlatform, $simulate): array {
                $lockedApp = ClinicApp::withoutGlobalScopes()
                    ->whereKey($app->id)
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

                $clinic = $lockedApp->clinic ?? ($lockedApp->clinic_id ? Clinic::find($lockedApp->clinic_id) : null);

                $newBuildNumber = ($lockedApp->build_number > 0) ? $lockedApp->build_number + 1 : 1;
                $timestamp = now()->format('Y-m-d H:i:s');
                $configJsonPayload = $this->buildConfigJsonPayload($lockedApp, $clinic, $newBuildNumber, $timestamp);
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
                    $newLog .= "[{$timestamp}] [SIMULATED] Gradle Build Android AAB: SUCCESS (no real Gradle process executed).\n";
                    $newLog .= "[{$timestamp}] [SIMULATED] Xcode Build iOS IPA: SUCCESS (no real Xcode process executed).\n";
                    $newLog .= "[{$timestamp}] [SIMULATED] Build #{$newBuildNumber} Completed (simulation only, not a real artifact)!\n";

                    $updatedLogs = $existingLogs.$newLog;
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
                        'description' => "تم بدء وإنهاء عملية البناء (Build #{$newBuildNumber}) لتطبيق العيادة '{$lockedApp->app_name}' وتوليد الملفات جاهزة للنشر.",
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
                    'build_logs' => $existingLogs.$queuedLog,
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
            } catch (\Throwable $dispatchException) {
                // The queue may be unavailable (jobs table down, connection
                // refused). Without this guard the app stays stuck in
                // "building" forever and every retry is rejected.
                Log::error('Failed to queue the clinic app build job.', [
                    'clinic_app_id' => $state['app']->id,
                    'build_number' => $state['build_number'],
                    'exception' => get_class($dispatchException),
                ]);

                $this->revertStuckBuildingApp(
                    (int) $state['app']->id,
                    (int) $state['build_number'],
                    'تعذر جدولة عملية البناء (قائمة الانتظار غير متاحة). تمت إعادة التطبيق إلى حالة المسودة.'
                );

                throw ValidationException::withMessages([
                    'status' => 'تعذر جدولة عملية البناء حالياً؛ يرجى المحاولة مرة أخرى بعد التحقق من قائمة الانتظار.',
                ]);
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

        return null;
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
            $causerType,
            $rescheduleAttempt
        ): void {
            $app = ClinicApp::withoutGlobalScopes()->with('clinic')->find($clinicAppId);
            if (! $app) {
                Log::warning("BuildClinicAppJob: ClinicApp [{$clinicAppId}] not found.");

                return;
            }

            if (! $clinicId && $app->clinic) {
                app(\App\Services\Tenancy\TenantManager::class)->setTenant($app->clinic);
            }

            $resolvedClinicId = (int) ($clinicId ?? $app->clinic_id ?? 0);
            $platformTimeout = max(60, (int) config('clinicapps.platform_build_timeout', 1800));
            $lockTtl = ($platformTimeout * ($targetPlatform === 'both' ? 2 : 1)) + 300;
            $appLock = Cache::lock($this->buildSessionLockKey($resolvedClinicId, (int) $app->id), $lockTtl);

            if (! $appLock->get()) {
                if ((int) $app->build_number !== $buildNumber) {
                    Log::info("BuildClinicAppJob: Stale overlapping build #{$buildNumber} skipped because current build_number is {$app->build_number}.");

                    return;
                }

                $maxReschedules = 12;
                $buildConnection = $this->resolveBuildQueueConnection();
                $effectiveConnection = $buildConnection ?? (string) config('queue.default', 'sync');
                $isSync = $effectiveConnection === 'sync'
                    && ! (\Illuminate\Support\Facades\Queue::getFacadeRoot() instanceof \Illuminate\Support\Testing\Fakes\QueueFake);

                if (! $isSync && $rescheduleAttempt < $maxReschedules) {
                    $delaySeconds = 30;
                    $nextAttempt = $rescheduleAttempt + 1;
                    $rescheduledJob = (new BuildClinicAppJob(
                        $clinicAppId,
                        $buildNumber,
                        $targetPlatform,
                        $configJsonPayload,
                        $resolvedClinicId ?: null,
                        $causerId,
                        $causerType,
                        $nextAttempt,
                    ))->onQueue((string) config('clinicapps.build_queue', 'builds'))
                        ->delay(now()->addSeconds($delaySeconds));

                    if (! empty($buildConnection)) {
                        $rescheduledJob->onConnection($buildConnection);
                    }

                    app(\Illuminate\Contracts\Bus\Dispatcher::class)->dispatch($rescheduledJob);

                    Log::warning("BuildClinicAppJob: Lock conflict for Clinic [{$resolvedClinicId}] App [{$app->id}] build #{$buildNumber}; rescheduled attempt {$nextAttempt}/{$maxReschedules}.");

                    return;
                }

                Log::error("BuildClinicAppJob: Lock conflict for Clinic [{$resolvedClinicId}] App [{$app->id}] build #{$buildNumber} could not be rescheduled (attempt {$rescheduleAttempt}).");
                $this->handleQueuedBuildFailure(
                    $clinicAppId,
                    $buildNumber,
                    new \RuntimeException('تعذر بدء البناء بسبب تعارض قفل جلسة البناء وتجاوز الحد الأقصى لإعادة الجدولة.'),
                    $resolvedClinicId ?: null,
                    $causerId,
                    $causerType,
                );

                return;
            }

            try {
                if ((int) $app->build_number !== $buildNumber) {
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

                $finalApp = DB::transaction(function () use ($app, $buildNumber, $result, $causerId, $causerType): ?ClinicApp {
                    $freshApp = ClinicApp::withoutGlobalScopes()
                        ->whereKey($app->id)
                        ->lockForUpdate()
                        ->first();

                    if (! $freshApp || (int) $freshApp->build_number !== $buildNumber) {
                        return null;
                    }

                    $existingLogs = $freshApp->build_logs ? rtrim($freshApp->build_logs)."\n" : '';
                    $updatedLogs = $existingLogs.$result['log'];

                    if ($result['success']) {
                        $freshApp->update([
                            'status' => 'ready',
                            'build_logs' => $updatedLogs,
                            'build_artifacts' => $result['artifacts'],
                        ]);
                    } else {
                        $freshApp->update([
                            'status' => 'draft',
                            'build_logs' => $updatedLogs,
                        ]);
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
                }
            } finally {
                $appLock->release();
            }
        });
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
            $this->withTenantContext($clinicId, function () use ($clinicAppId, $buildNumber, $exception, $causerId, $causerType): void {
                $app = ClinicApp::withoutGlobalScopes()->find($clinicAppId);
                if (! $app) {
                    return;
                }

                $this->ensureFreshDatabaseConnection($app->getConnectionName());

                $updatedApp = DB::transaction(function () use ($clinicAppId, $buildNumber, $exception, $causerId, $causerType): ?ClinicApp {
                    $freshApp = ClinicApp::withoutGlobalScopes()
                        ->whereKey($clinicAppId)
                        ->lockForUpdate()
                        ->first();

                    if (! $freshApp || (int) $freshApp->build_number !== $buildNumber || $freshApp->status !== 'building') {
                        return null;
                    }

                    $ts = now()->format('Y-m-d H:i:s');
                    $existingLogs = $freshApp->build_logs ? rtrim($freshApp->build_logs)."\n" : '';
                    $failureLog = "[{$ts}] BUILD JOB FAILED: {$exception->getMessage()}\n";

                    $freshApp->update([
                        'status' => 'draft',
                        'build_logs' => $existingLogs.$failureLog,
                    ]);

                    ActivityLog::create([
                        'clinic_id' => $freshApp->clinic_id,
                        'causer_type' => $causerType,
                        'causer_id' => $causerId,
                        'subject_type' => ClinicApp::class,
                        'subject_id' => $freshApp->id,
                        'action' => 'fail_app_build',
                        'description' => "توقفت عملية البناء (Build #{$buildNumber}) لتطبيق العيادة '{$freshApp->app_name}': {$exception->getMessage()}",
                    ]);

                    return $freshApp;
                });

                if ($updatedApp) {
                    $this->notifyAdminsSafely($updatedApp, 'draft', $exception->getMessage());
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
                $clinic = Clinic::find($clinicId);
                if ($clinic) {
                    $tenantManager->setTenant($clinic);
                }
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
        $names = $this->resolveArtifactFilenames($app, $clinic, $buildNumber);
        $safeSlug = $names['safe_slug'];
        $version = $names['version'];
        $platformTimeout = max(60, (int) config('clinicapps.platform_build_timeout', 1800));

        $sessionToken = "{$app->clinic_id}_{$buildNumber}_".Str::uuid();
        $workspace = storage_path("app/tmp/build_sessions/{$sessionToken}");
        $outputDir = $workspace.DIRECTORY_SEPARATOR.'outputs';
        File::makeDirectory($outputDir, 0755, true, true);

        $androidFileName = $names['aab'];
        $iosFileName = $names['ipa'];
        $expectedAndroidOutput = $outputDir.DIRECTORY_SEPARATOR.$androidFileName;
        $expectedIosOutput = $outputDir.DIRECTORY_SEPARATOR.$iosFileName;

        $log = '';
        $ts = now()->format('Y-m-d H:i:s');
        $clinicName = $clinic ? $clinic->name : ('Clinic #'.$app->clinic_id);
        $log .= "[{$ts}] Starting REAL Build Session #{$buildNumber} for Clinic: {$clinicName}...\n";

        $runnerLock = null;
        $runnerLockAcquired = false;

        try {
            if (empty($configJsonPayload)) {
                $configJsonPayload = $this->buildConfigJsonPayload($app, $clinic, $buildNumber, $ts);
            }

            $configPath = $workspace.DIRECTORY_SEPARATOR.'nativephp.php';
            $configContent = "<?php\n\nreturn [\n"
                ."    'clinic_id' => ".((int) $app->clinic_id).",\n"
                ."    'clinic_slug' => '".addslashes($safeSlug)."',\n"
                ."    'app_id' => '".addslashes((string) $app->android_package_name)."',\n"
                ."    'ios_bundle_id' => '".addslashes((string) $app->ios_bundle_id)."',\n"
                ."    'app_name' => '".addslashes((string) $app->app_name)."',\n"
                ."    'version' => '".addslashes((string) $version)."',\n"
                ."    'build_number' => {$buildNumber},\n"
                ."    'primary_color' => '".addslashes((string) $app->primary_color)."',\n"
                ."    'secondary_color' => '".addslashes((string) ($app->secondary_color ?? ''))."',\n"
                ."];\n";
            file_put_contents($configPath, $configContent);

            $configJsonPath = $workspace.DIRECTORY_SEPARATOR.'clinic_config.json';
            file_put_contents(
                $configJsonPath,
                json_encode($configJsonPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            );

            $log .= "[{$ts}] Generated isolated workspace config at: {$workspace}\n";

            $buildProjectPath = (string) (config('clinicapps.build_project_path') ?: base_path());
            $allowParallel = (bool) config('clinicapps.allow_parallel_builds', false);

            if (! $allowParallel) {
                $runnerLockTtl = ($platformTimeout * ($targetPlatform === 'both' ? 2 : 1)) + 300;
                $runnerLock = Cache::lock('clinic_app_build_runner', $runnerLockTtl);
                $runnerLock->block($runnerLockTtl);
                $runnerLockAcquired = true;
            }

            $processEnv = [
                'CLINIC_ID' => (string) $app->clinic_id,
                'CLINIC_SLUG' => $safeSlug,
                'BUILD_NUMBER' => (string) $buildNumber,
                'CLINIC_CONFIG_PATH' => $configPath,
                'CLINIC_JSON_PATH' => $configJsonPath,
                'BUILD_WORKSPACE_DIR' => $workspace,
                'BUILD_OUTPUT_DIR' => $outputDir,
                'ANDROID_OUTPUT_PATH' => $expectedAndroidOutput,
                'IOS_OUTPUT_PATH' => $expectedIosOutput,
            ];

            if (in_array($targetPlatform, ['android', 'both'], true)) {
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

                $log .= "[{$ts}] Fastlane Android Output:\n".$result->output()."\n";

                if (! $result->successful()) {
                    throw new \RuntimeException('Android build failed: '.$result->errorOutput());
                }

                if (! is_file($expectedAndroidOutput) || filesize($expectedAndroidOutput) === 0) {
                    throw new \RuntimeException("Android build did not produce isolated artifact at: {$expectedAndroidOutput}");
                }
            }

            if (in_array($targetPlatform, ['ios', 'both'], true)) {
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

                $log .= "[{$ts}] Fastlane iOS Output:\n".$result->output()."\n";

                if (! $result->successful()) {
                    throw new \RuntimeException('iOS build failed: '.$result->errorOutput());
                }

                if (! is_file($expectedIosOutput) || filesize($expectedIosOutput) === 0) {
                    throw new \RuntimeException("iOS build did not produce isolated artifact at: {$expectedIosOutput}");
                }
            }

            $buildsDir = $names['builds_dir'];
            Storage::disk('local')->makeDirectory($buildsDir);

            $artifacts = [
                'build_number' => $buildNumber,
                'platform' => $targetPlatform,
                'config_json_url' => route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'json', 'clinic_id' => $app->clinic_id]),
                'config_payload' => $configJsonPayload,
                'completed_at' => now()->format('Y-m-d H:i:s'),
            ];

            if (in_array($targetPlatform, ['android', 'both'], true)) {
                $destRelative = "{$buildsDir}/{$androidFileName}";
                File::copy($expectedAndroidOutput, Storage::disk('local')->path($destRelative));
                $artifacts['android_aab_url'] = route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'aab', 'clinic_id' => $app->clinic_id]);
                $log .= "[{$ts}] Copied isolated AAB to permanent private storage: {$destRelative}\n";
            }

            if (in_array($targetPlatform, ['ios', 'both'], true)) {
                $destRelative = "{$buildsDir}/{$iosFileName}";
                File::copy($expectedIosOutput, Storage::disk('local')->path($destRelative));
                $artifacts['ios_ipa_url'] = route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'ipa', 'clinic_id' => $app->clinic_id]);
                $log .= "[{$ts}] Copied isolated IPA to permanent private storage: {$destRelative}\n";
            }

            $jsonRelative = "{$buildsDir}/{$names['json']}";
            Storage::disk('local')->put(
                $jsonRelative,
                json_encode($configJsonPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            );

            $log .= '['.now()->format('Y-m-d H:i:s')."] Build #{$buildNumber} completed successfully (REAL BUILD).\n";

            return ['success' => true, 'log' => $log, 'artifacts' => $artifacts];
        } catch (\Throwable $e) {
            $log .= '['.now()->format('Y-m-d H:i:s').'] BUILD FAILED: '.$e->getMessage()."\n";

            return ['success' => false, 'log' => $log, 'artifacts' => []];
        } finally {
            if ($runnerLockAcquired && $runnerLock) {
                $runnerLock->release();
            }

            if (File::isDirectory($workspace)) {
                File::deleteDirectory($workspace);
            }
        }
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
            'icon_url' => $app->icon ? asset('storage/'.$app->icon) : null,
            'splash_url' => $app->splash_screen ? asset('storage/'.$app->splash_screen) : null,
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
    protected function resolveArtifactFilenames(ClinicApp $app, ?Clinic $clinic, int $buildNumber): array
    {
        $slug = $clinic ? $clinic->slug : 'clinic_'.$app->clinic_id;
        $safeSlug = Str::slug((string) $slug, '_') ?: 'clinic_'.$app->clinic_id;
        $version = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($app->version ?: '1.0.0')) ?: '1.0.0';

        return [
            'safe_slug' => $safeSlug,
            'version' => $version,
            'builds_dir' => "builds/{$app->clinic_id}",
            'aab' => "{$safeSlug}_v{$version}_b{$buildNumber}.aab",
            'ipa' => "{$safeSlug}_v{$version}_b{$buildNumber}.ipa",
            'json' => "{$safeSlug}_config.json",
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
        Storage::disk('local')->makeDirectory($buildsDir);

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

        \Illuminate\Support\Facades\Storage::disk('local')->put($aabFileName, $aabContent);
        \Illuminate\Support\Facades\Storage::disk('local')->put($ipaFileName, $ipaContent);
        \Illuminate\Support\Facades\Storage::disk('local')->put($jsonFileName, json_encode($configJsonPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return [
            'build_number' => $buildNumber,
            'platform' => $targetPlatform,
            'android_aab_url' => route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'aab', 'clinic_id' => $app->clinic_id]),
            'ios_ipa_url' => route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'ipa', 'clinic_id' => $app->clinic_id]),
            'config_json_url' => route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'json', 'clinic_id' => $app->clinic_id]),
            'config_payload' => $configJsonPayload,
            'completed_at' => now()->format('Y-m-d H:i:s'),
        ];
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

        $buildNumber = $app->build_number ?: 1;
        $names = $this->resolveArtifactFilenames($app, $clinic, $buildNumber);
        $simulate = (bool) config('clinicapps.simulate_build', true);

        // Private storage directory — files are served only after controller authorization checks.
        $buildsDir = $names['builds_dir'];
        Storage::disk('local')->makeDirectory($buildsDir);

        $artifactSpecs = [
            'aab' => ['filename' => $names['aab'], 'content_type' => 'application/octet-stream'],
            'ipa' => ['filename' => $names['ipa'], 'content_type' => 'application/octet-stream'],
            'json' => ['filename' => $names['json'], 'content_type' => 'application/json'],
        ];

        $spec = $artifactSpecs[$type] ?? $artifactSpecs['json'];
        $relativePath = "{$buildsDir}/{$spec['filename']}";
        $fullPath = Storage::disk('local')->path($relativePath);

        if (! file_exists($fullPath)) {
            $payload = $this->buildConfigJsonPayload($app, $clinic, $buildNumber, now()->format('Y-m-d H:i:s'));

            if (! $simulate) {
                if (in_array($type, ['aab', 'ipa'], true)) {
                    abort(404, __('apps.artifact_not_found'));
                }

                Storage::disk('local')->put(
                    $relativePath,
                    json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
                );
            } else {
                $this->generatePhysicalBuildArtifacts($app, $buildNumber, $payload);
            }
        }

        return Storage::disk('local')->download($relativePath, $spec['filename'], [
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
        $pattern = '/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)+$/i';

        if (! empty($data['android_package_name']) && ! preg_match($pattern, $data['android_package_name'])) {
            throw ValidationException::withMessages([
                'android_package_name' => 'صيغة اسم حزمة أندرويد غير صحيحة. يجب أن تكون بصيغة Reverse Domain مثل: com.myclinic.markazfrensy (بدون روابط أو رموز غير مسموحة).',
            ]);
        }

        if (! empty($data['ios_bundle_id']) && ! preg_match($pattern, $data['ios_bundle_id'])) {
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
