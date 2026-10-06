<?php

namespace App\Services\Admin;

use App\Models\ActivityLog;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Services\FileUploadService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getPaginated(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = ClinicApp::query()->with(['clinic']);

        if (!empty($filters['search'])) {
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

        if (!empty($filters['clinic_id'])) {
            $query->where('clinic_id', $filters['clinic_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->latest('id')->paginate($perPage)->withQueryString();
    }

    /**
     * Store a new Clinic App Config or update existing one for a clinic.
     *
     * @param array $data
     * @param UploadedFile|null $iconFile
     * @param UploadedFile|null $splashFile
     * @return ClinicApp
     */
    public function storeOrUpdate(array $data, ?UploadedFile $iconFile = null, ?UploadedFile $splashFile = null): ClinicApp
    {
        return DB::transaction(function () use ($data, $iconFile, $splashFile) {
            $clinic = Clinic::findOrFail($data['clinic_id']);

            $app = ClinicApp::where('clinic_id', $clinic->id)->first();

            // Validate unique Android Package Name and iOS Bundle ID
            $this->validateUniquePackageAndBundle($data, $app ? $app->id : null);

            // Validate unique App Name (Business Rule من 1.6: اسم التطبيق إجباري وفريد)
            $this->validateUniqueAppName($data, $app ? $app->id : null);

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

            $data['status'] = $data['status'] ?? ($app ? $app->status : 'draft');
            $data['version'] = $data['version'] ?? ($app ? $app->version : '1.0.0');

            // ⚠️ Build Number محمي بالكامل من أي تعديل خارجي: حتى لو وصلت قيمة
            // build_number ضمن $data (مثلاً عبر طلب مُرسَل مباشرة خارج الواجهة)، يتم
            // تجاهلها هنا تمامًا. القيمة الوحيدة المسموح بها تأتي من السجل الحالي في
            // قاعدة البيانات، والزيادة الفعلية تتم حصريًا داخل triggerBuild().
            unset($data['build_number']);
            $data['build_number'] = $app ? $app->build_number : 0; // 0 = لم يُبنَ بعد؛ triggerBuild() سيجعلها 1 عند أول Build

            if ($app) {
                $app->update($data);
            } else {
                $app = ClinicApp::create($data);
            }

            // Sync visual branding with main Clinic model if provided
            $clinic->update([
                'primary_color'   => $data['primary_color'] ?? $clinic->primary_color,
                'secondary_color' => $data['secondary_color'] ?? $clinic->secondary_color,
            ]);

            // Clear related caches
            \Illuminate\Support\Facades\Cache::forget("api_clinic_app_config_{$clinic->id}");
            \Illuminate\Support\Facades\Cache::forget("api_clinic_app_config_slug_{$clinic->slug}");
            \Illuminate\Support\Facades\Cache::forget('admin_dashboard_stats_v3');

            // Log activity
            // ملحوظة: causer_type + causer_id هما المصدر الوحيد لتحديد من قام
            // بالعملية (بدون عمود user_id منفصل)، تجنبًا لوجود مصدرين مختلفين
            // لنفس المعلومة — راجع القرار النهائي في ملحق مراجعة الـ Migrations.
            ActivityLog::create([
                'clinic_id'    => $clinic->id,
                'causer_type'  => auth()->check() ? get_class(auth()->user()) : null,
                'causer_id'    => auth()->id(),
                'subject_type' => ClinicApp::class,
                'subject_id'   => $app->id,
                'action'       => 'save_app_config',
                'description'  => "تم حفظ وإعداد بيانات تطبيق White-label '{$app->app_name}' للعيادة '{$clinic->name}'.",
            ]);

            return $app;
        });
    }

    /**
     * Trigger a new automated build for Android & iOS (Build Factory).
     *
     * @param ClinicApp $app
     * @param string $targetPlatform
     * @return ClinicApp
     */
    public function triggerBuild(ClinicApp $app, string $targetPlatform = 'both'): ClinicApp
    {
        return DB::transaction(function () use ($app, $targetPlatform) {
            $clinic = $app->clinic;

            // Increment build number
            $newBuildNumber = ($app->build_number > 0) ? $app->build_number + 1 : 1;

            // Mark status as Building
            $app->update([
                'status'       => 'building',
                'build_number' => $newBuildNumber,
            ]);

            $timestamp = now()->format('Y-m-d H:i:s');
            $activeFeatures = $this->clinicFeatureService->getActiveFeaturesForAppConfig($clinic);

            // Generate App Build Config JSON Payload
            $configJsonPayload = [
                'app_name'             => $app->app_name,
                'clinic_id'            => $clinic->id,
                'clinic_slug'          => $clinic->slug,
                'version'              => $app->version ?? '1.0.0',
                'build_number'         => $newBuildNumber,
                'android_package_name' => $app->android_package_name,
                'ios_bundle_id'        => $app->ios_bundle_id,
                'primary_color'        => $app->primary_color,
                'secondary_color'      => $app->secondary_color,
                'icon_url'             => $app->icon ? asset('storage/' . $app->icon) : null,
                'splash_url'           => $app->splash_screen ? asset('storage/' . $app->splash_screen) : null,
                'active_features'      => array_keys($activeFeatures),
                'multi_language_enabled' => $this->clinicFeatureService->isMultiLanguageEnabled($clinic),
                'generated_at'         => $timestamp,
            ];

            $existingLogs = $app->build_logs ? $app->build_logs . "\n\n" : '';

            // 🔀 التبديل بين وضع المحاكاة والبناء الحقيقي عبر إعداد واحد فقط:
            // config/clinicapps.php -> 'simulate_build' => true (الافتراضي حاليًا)
            // غيّرها لـ false فقط بعد تجهيز بيئة Android SDK/Gradle (ولـ iOS: بيئة macOS + Fastlane Lanes).
            $simulate = config('clinicapps.simulate_build', true);

            if ($simulate) {
                // ⚠️ SIMULATION NOTICE:
                // لا يوجد اتصال فعلي بـ Gradle أو Xcode أو Fastlane في هذه المرحلة من التطوير.
                // كل خطوات الـ Log والملفات الناتجة (aab/ipa) هي محاكاة (Simulation) بغرض
                // اختبار الـ Flow والـ APIs فقط، وليست ملفات بناء حقيقية قابلة للرفع على المتاجر.
                $newLog = "[{$timestamp}] [SIMULATED] Starting Build Factory Session #{$newBuildNumber} for Clinic: {$clinic->name}...\n";
                $newLog .= "[{$timestamp}] [SIMULATED] Target Platform: {$targetPlatform}\n";
                $newLog .= "[{$timestamp}] [SIMULATED] Validating Android Package: {$app->android_package_name}\n";
                $newLog .= "[{$timestamp}] [SIMULATED] Validating iOS Bundle ID: {$app->ios_bundle_id}\n";
                $newLog .= "[{$timestamp}] [SIMULATED] Injected " . count($activeFeatures) . " active Feature Flags into Core Codebase.\n";
                $newLog .= "[{$timestamp}] [SIMULATED] Compiling White-Label Assets & Colors ({$app->primary_color})...\n";
                $newLog .= "[{$timestamp}] [SIMULATED] Gradle Build Android AAB: SUCCESS (no real Gradle process executed).\n";
                $newLog .= "[{$timestamp}] [SIMULATED] Xcode Build iOS IPA: SUCCESS (no real Xcode process executed).\n";
                $newLog .= "[{$timestamp}] [SIMULATED] Build #{$newBuildNumber} Completed (simulation only, not a real artifact)!\n";

                $updatedLogs = $existingLogs . $newLog;

                // Write physical placeholder files to the private storage disk
                $artifacts = $this->generatePhysicalBuildArtifacts($app, $newBuildNumber, $configJsonPayload, $targetPlatform);

                $app->update([
                    'status'          => 'ready',
                    'build_logs'      => $updatedLogs,
                    'build_artifacts' => $artifacts,
                ]);
            } else {
                // 🚀 REAL BUILD: تشغيل Fastlane/Gradle/Xcode فعليًا
                $result = $this->runRealBuild($app, $newBuildNumber, $targetPlatform);
                $updatedLogs = $existingLogs . $result['log'];

                if ($result['success']) {
                    $app->update([
                        'status'          => 'ready',
                        'build_logs'      => $updatedLogs,
                        'build_artifacts' => $result['artifacts'],
                    ]);
                } else {
                    // فشل البناء الحقيقي: ترجع الحالة لمسودة مع تسجيل سبب الفشل في الـ Log،
                    // ولا يُترك الوضع على "building" للأبد ولا يُوهَم الأدمن بنجاح لم يحدث.
                    $app->update([
                        'status'     => 'draft',
                        'build_logs' => $updatedLogs,
                    ]);
                }
            }

            ActivityLog::create([
                'clinic_id'    => $clinic->id,
                'causer_type'  => auth()->check() ? get_class(auth()->user()) : null,
                'causer_id'    => auth()->id(),
                'subject_type' => ClinicApp::class,
                'subject_id'   => $app->id,
                'action'       => 'trigger_app_build',
                'description'  => "تم بدء وإنهاء عملية البناء (Build #{$newBuildNumber}) لتطبيق العيادة '{$app->app_name}' وتوليد الملفات جاهزة للنشر.",
            ]);

            // Notify Admins
            try {
                app(\App\Services\Admin\AdminNotificationService::class)->notifyAppStatusChanged($app, $app->status);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('[AdminNotification] Failed to notify app build: ' . $e->getMessage());
            }

            return $app;
        });
    }

    /**
     * ⚙️ REAL BUILD INTEGRATION (Fastlane / Gradle / Xcode)
     * ------------------------------------------------------
     * نقطة الربط الحقيقي بأدوات البناء الفعلية. تُستدعى من triggerBuild() بدلًا
     * من المحاكاة فقط عند: config('clinicapps.simulate_build') === false
     *
     * الخطوات:
     * 1) تجهيز مجلد عمل مؤقت (Workspace) فريد لهذه الجلسة، لمنع تداخل بناء عيادتين
     *    في نفس الوقت على نفس الملفات.
     * 2) توليد ملف الإعدادات (nativephp.php) ببيانات هذه العيادة تحديدًا داخل الـ Workspace.
     * 3) تشغيل أوامر Fastlane الحقيقية عبر Process Facade، وتسجيل مخرجاتها الفعلية
     *    سطرًا بسطر في الـ Log (مش نصوص ثابتة زي وضع المحاكاة).
     * 4) نسخ الملف الناتج الحقيقي من مسار إخراج Gradle/Xcode القياسي إلى مسار
     *    التخزين الدائم والخاص لهذه العيادة، ثم حذف مجلد الـ Workspace المؤقت بالكامل
     *    (سواء نجح البناء أو فشل، عبر finally).
     *
     * ⚠️ متطلبات تشغيلها فعليًا: Android SDK + Gradle مثبّتين على السيرفر (لأندرويد)،
     * وبيئة macOS متاحة فعليًا (لـ iOS)، بالإضافة إلى Fastlane Lanes معرّفة مسبقًا
     * داخل مشروع NativePHP (ملف Fastfile) باسم "android build" و"ios build".
     *
     * @param ClinicApp $app
     * @param int $buildNumber
     * @param string $targetPlatform
     * @return array{success: bool, log: string, artifacts: array}
     */
    protected function runRealBuild(ClinicApp $app, int $buildNumber, string $targetPlatform): array
    {
        $clinic = $app->clinic;
        $slug = $clinic ? $clinic->slug : 'clinic_' . $app->clinic_id;
        $version = $app->version ?: '1.0.0';

        // 1) مجلد عمل مؤقت فريد لهذه الجلسة
        $workspace = storage_path("app/tmp/build_sessions/{$app->clinic_id}_{$buildNumber}_" . uniqid());
        \Illuminate\Support\Facades\File::makeDirectory($workspace, 0755, true, true);

        $log = '';
        $ts = now()->format('Y-m-d H:i:s');
        $log .= "[{$ts}] Starting REAL Build Session #{$buildNumber} for Clinic: {$clinic->name}...\n";

        try {
            // 2) توليد ملف إعدادات NativePHP الخاص بهذه العيادة داخل الـ Workspace
            $configPath = $workspace . '/nativephp.php';
            $configContent = "<?php\n\nreturn [\n"
                . "    'app_id' => '" . addslashes($app->android_package_name) . "',\n"
                . "    'app_name' => '" . addslashes($app->app_name) . "',\n"
                . "    'version' => '" . addslashes($version) . "',\n"
                . "    'build_number' => {$buildNumber},\n"
                . "];\n";
            file_put_contents($configPath, $configContent);
            $log .= "[{$ts}] Generated nativephp.php config at: {$configPath}\n";

            // 3) تشغيل أوامر البناء الحقيقية عبر Fastlane
            if (in_array($targetPlatform, ['android', 'both'])) {
                $result = \Illuminate\Support\Facades\Process::path(base_path())
                    ->timeout(1800) // 30 دقيقة كحد أقصى - البناء الحقيقي بياخد وقت طويل، عكس المحاكاة
                    ->run("fastlane android build clinic_config_path={$configPath}");

                $log .= "[{$ts}] Fastlane Android Output:\n" . $result->output() . "\n";

                if (!$result->successful()) {
                    throw new \RuntimeException('فشل بناء Android: ' . $result->errorOutput());
                }
            }

            // بناء iOS يتطلب تنفيذ هذا السطر على بيئة macOS فقط
            if (in_array($targetPlatform, ['ios', 'both'])) {
                $result = \Illuminate\Support\Facades\Process::path(base_path())
                    ->timeout(1800)
                    ->run("fastlane ios build clinic_config_path={$configPath}");

                $log .= "[{$ts}] Fastlane iOS Output:\n" . $result->output() . "\n";

                if (!$result->successful()) {
                    throw new \RuntimeException('فشل بناء iOS: ' . $result->errorOutput());
                }
            }

            // 4) نسخ الملفات الناتجة الحقيقية من مسارات Gradle/Xcode القياسية
            //    إلى مسار التخزين الدائم والخاص لهذه العيادة (نفس مسار وضع المحاكاة تمامًا)
            $buildsDir = "private/builds/{$app->clinic_id}";
            \Illuminate\Support\Facades\Storage::disk('local')->makeDirectory($buildsDir);

            $artifacts = [];

            $gradleOutput = base_path('android/app/build/outputs/bundle/release/app-release.aab');
            if (in_array($targetPlatform, ['android', 'both']) && file_exists($gradleOutput)) {
                $destRelative = "{$buildsDir}/{$slug}_v{$version}_b{$buildNumber}.aab";
                \Illuminate\Support\Facades\File::copy($gradleOutput, storage_path('app/' . $destRelative));
                $artifacts['aab_url'] = route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'aab']);
                $log .= "[{$ts}] Copied real AAB to permanent private storage: {$destRelative}\n";
            }

            $xcodeOutput = base_path('ios/build/App.ipa');
            if (in_array($targetPlatform, ['ios', 'both']) && file_exists($xcodeOutput)) {
                $destRelative = "{$buildsDir}/{$slug}_v{$version}_b{$buildNumber}.ipa";
                \Illuminate\Support\Facades\File::copy($xcodeOutput, storage_path('app/' . $destRelative));
                $artifacts['ipa_url'] = route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'ipa']);
                $log .= "[{$ts}] Copied real IPA to permanent private storage: {$destRelative}\n";
            }

            $artifacts['config_json_url'] = route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'json']);
            $artifacts['completed_at'] = now()->format('Y-m-d H:i:s');

            $log .= '[' . now()->format('Y-m-d H:i:s') . "] Build #{$buildNumber} completed successfully (REAL BUILD).\n";

            return ['success' => true, 'log' => $log, 'artifacts' => $artifacts];
        } catch (\Throwable $e) {
            $log .= '[' . now()->format('Y-m-d H:i:s') . '] BUILD FAILED: ' . $e->getMessage() . "\n";

            return ['success' => false, 'log' => $log, 'artifacts' => []];
        } finally {
            // تنظيف مجلد الـ Workspace المؤقت بالكامل، سواء نجح البناء أو فشل
            if (\Illuminate\Support\Facades\File::isDirectory($workspace)) {
                \Illuminate\Support\Facades\File::deleteDirectory($workspace);
            }
        }
    }

    /**
     * Generate physical build files on disk and return artifact metadata.
     *
     * @param ClinicApp $app
     * @param int $buildNumber
     * @param array $configJsonPayload
     * @param string $targetPlatform
     * @return array
     */
    public function generatePhysicalBuildArtifacts(ClinicApp $app, int $buildNumber, array $configJsonPayload, string $targetPlatform = 'both'): array
    {
        $clinic = $app->clinic;
        $slug = $clinic ? $clinic->slug : 'clinic_' . $app->clinic_id;
        $version = $app->version ?: '1.0.0';

        // مسار تخزين خاص (private/local) وليس public — الملفات هنا موقّعة/حساسة
        // ولا يجب أن تكون متاحة عبر رابط عام مباشر، بل فقط عبر downloadArtifact()
        // بعد التحقق من صلاحية المستخدم وحالة التطبيق.
        $buildsDir = "private/builds/{$app->clinic_id}";
        \Illuminate\Support\Facades\Storage::disk('local')->makeDirectory($buildsDir);

        $aabFileName = "{$buildsDir}/{$slug}_v{$version}_b{$buildNumber}.aab";
        $ipaFileName = "{$buildsDir}/{$slug}_v{$version}_b{$buildNumber}.ipa";
        $jsonFileName = "{$buildsDir}/{$slug}_config.json";

        $aabContent = "====================================================\n";
        $aabContent .= "DLINIC PLATFORM - ANDROID APP BUNDLE (AAB)\n";
        $aabContent .= "[SIMULATED FILE - NOT A REAL, INSTALLABLE OR STORE-READY AAB]\n";
        $aabContent .= "====================================================\n";
        $aabContent .= "App Name: {$app->app_name}\n";
        $aabContent .= "Clinic: " . ($clinic ? $clinic->name : '') . "\n";
        $aabContent .= "Package Name: {$app->android_package_name}\n";
        $aabContent .= "Version Name: {$version}\n";
        $aabContent .= "Build Code: {$buildNumber}\n";
        $aabContent .= "Primary Color: {$app->primary_color}\n";
        $aabContent .= "Generated At: " . now()->toIso8601String() . "\n";
        $aabContent .= "====================================================\n";

        $ipaContent = "====================================================\n";
        $ipaContent .= "DLINIC PLATFORM - iOS PACKAGE ARCHIVE (IPA)\n";
        $ipaContent .= "[SIMULATED FILE - NOT A REAL, INSTALLABLE OR STORE-READY IPA]\n";
        $ipaContent .= "====================================================\n";
        $ipaContent .= "App Name: {$app->app_name}\n";
        $ipaContent .= "Clinic: " . ($clinic ? $clinic->name : '') . "\n";
        $ipaContent .= "Bundle Identifier: {$app->ios_bundle_id}\n";
        $ipaContent .= "Version Name: {$version}\n";
        $ipaContent .= "Build Code: {$buildNumber}\n";
        $ipaContent .= "Primary Color: {$app->primary_color}\n";
        $ipaContent .= "Generated At: " . now()->toIso8601String() . "\n";
        $ipaContent .= "====================================================\n";

        \Illuminate\Support\Facades\Storage::disk('local')->put($aabFileName, $aabContent);
        \Illuminate\Support\Facades\Storage::disk('local')->put($ipaFileName, $ipaContent);
        \Illuminate\Support\Facades\Storage::disk('local')->put($jsonFileName, json_encode($configJsonPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return [
            'build_number'     => $buildNumber,
            'platform'         => $targetPlatform,
            'android_aab_url'  => route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'aab']),
            'ios_ipa_url'      => route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'ipa']),
            'config_json_url'  => route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'json']),
            'config_payload'   => $configJsonPayload,
            'completed_at'     => now()->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Download physical build artifact file.
     *
     * @param ClinicApp $app
     * @param string $type
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function downloadArtifact(ClinicApp $app, string $type)
    {
        $clinic = $app->clinic;
        if (!$clinic && $app->clinic_id) {
            $clinic = Clinic::find($app->clinic_id);
        }

        $slug = $clinic ? $clinic->slug : 'clinic_' . $app->clinic_id;
        $version = $app->version ?: '1.0.0';
        $buildNumber = $app->build_number ?: 1;

        // مسار خاص (private/local) وليس public — الملف لا يُتاح إلا عبر هذه الدالة
        // بعد المرور من فحص الصلاحية والحالة في الـ Controller (downloadArtifact).
        $buildsDir = "private/builds/{$app->clinic_id}";
        \Illuminate\Support\Facades\Storage::disk('local')->makeDirectory($buildsDir);

        if ($type === 'aab') {
            $relativePath = "{$buildsDir}/{$slug}_v{$version}_b{$buildNumber}.aab";
            $fullPath = storage_path('app/' . $relativePath);

            if (!file_exists($fullPath)) {
                $activeFeatures = $clinic ? $this->clinicFeatureService->getActiveFeaturesForAppConfig($clinic) : [];
                $this->generatePhysicalBuildArtifacts($app, $buildNumber, [
                    'app_name'        => $app->app_name,
                    'clinic_id'       => $app->clinic_id,
                    'version'         => $version,
                    'build_number'    => $buildNumber,
                    'active_features' => array_keys($activeFeatures),
                ]);
            }

            return response()->download($fullPath, "{$slug}_v{$version}_b{$buildNumber}.aab", [
                'Content-Type' => 'application/octet-stream',
            ]);
        } elseif ($type === 'ipa') {
            $relativePath = "{$buildsDir}/{$slug}_v{$version}_b{$buildNumber}.ipa";
            $fullPath = storage_path('app/' . $relativePath);

            if (!file_exists($fullPath)) {
                $activeFeatures = $clinic ? $this->clinicFeatureService->getActiveFeaturesForAppConfig($clinic) : [];
                $this->generatePhysicalBuildArtifacts($app, $buildNumber, [
                    'app_name'        => $app->app_name,
                    'clinic_id'       => $app->clinic_id,
                    'version'         => $version,
                    'build_number'    => $buildNumber,
                    'active_features' => array_keys($activeFeatures),
                ]);
            }

            return response()->download($fullPath, "{$slug}_v{$version}_b{$buildNumber}.ipa", [
                'Content-Type' => 'application/octet-stream',
            ]);
        } else {
            $relativePath = "{$buildsDir}/{$slug}_config.json";
            $fullPath = storage_path('app/' . $relativePath);

            if (!file_exists($fullPath)) {
                $activeFeatures = $clinic ? $this->clinicFeatureService->getActiveFeaturesForAppConfig($clinic) : [];
                $this->generatePhysicalBuildArtifacts($app, $buildNumber, [
                    'app_name'        => $app->app_name,
                    'clinic_id'       => $app->clinic_id,
                    'version'         => $version,
                    'build_number'    => $buildNumber,
                    'active_features' => array_keys($activeFeatures),
                ]);
            }

            return response()->download($fullPath, "{$slug}_config.json", [
                'Content-Type' => 'application/json',
            ]);
        }
    }

    /**
     * Update the App Store / Google Play publishing status and links.
     *
     * @param ClinicApp $app
     * @param array $data
     * @return ClinicApp
     */
    public function updatePublishingStatus(ClinicApp $app, array $data): ClinicApp
    {
        return DB::transaction(function () use ($app, $data) {
            $clinic = $app->clinic;

            $status = $data['status'];
            $updateData = [
                'status'           => $status,
                'google_play_url'  => $data['google_play_url'] ?? $app->google_play_url,
                'app_store_url'    => $data['app_store_url'] ?? $app->app_store_url,
                'rejection_reason' => ($status === 'rejected') ? ($data['rejection_reason'] ?? $app->rejection_reason) : null,
            ];

            $app->update($updateData);

            // If Published, sync status to Clinic model
            if ($status === 'published') {
                $clinic->update([
                    'app_store_status'   => 'published',
                    'google_play_status' => 'published',
                ]);
            } else if ($status === 'in_review' || $status === 'submitted') {
                $clinic->update([
                    'app_store_status'   => 'under_review',
                    'google_play_status' => 'under_review',
                ]);
            }

            ActivityLog::create([
                'clinic_id'    => $clinic->id,
                'causer_type'  => auth()->check() ? get_class(auth()->user()) : null,
                'causer_id'    => auth()->id(),
                'subject_type' => ClinicApp::class,
                'subject_id'   => $app->id,
                'action'       => 'update_app_status',
                'description'  => "تم تغيير حالة نشر تطبيق العيادة '{$app->app_name}' إلى '{$status}'." . ($status === 'rejected' ? " (سبب الرفض: {$app->rejection_reason})" : ""),
            ]);

            // Notify Admins
            try {
                app(\App\Services\Admin\AdminNotificationService::class)->notifyAppStatusChanged(
                    $app,
                    $status,
                    $data['rejection_reason'] ?? null
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('[AdminNotification] Failed to notify app status update: ' . $e->getMessage());
            }

            return $app;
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

        if (!empty($data['android_package_name']) && !preg_match($pattern, $data['android_package_name'])) {
            throw ValidationException::withMessages([
                'android_package_name' => "صيغة اسم حزمة أندرويد غير صحيحة. يجب أن تكون بصيغة Reverse Domain مثل: com.myclinic.markazfrensy (بدون روابط أو رموز غير مسموحة).",
            ]);
        }

        if (!empty($data['ios_bundle_id']) && !preg_match($pattern, $data['ios_bundle_id'])) {
            throw ValidationException::withMessages([
                'ios_bundle_id' => "صيغة معرّف حزمة iOS غير صحيحة. يجب أن تكون بصيغة Reverse Domain مثل: com.myclinic.markazfrensy (بدون روابط أو رموز غير مسموحة).",
            ]);
        }
    }

    /**
     * Helper to validate uniqueness of Android Package Name and iOS Bundle ID.
     */
    protected function validateUniquePackageAndBundle(array $data, ?int $ignoreAppId = null): void
    {
        // تحقق من صحة الصيغة أولاً، قبل التحقق من التكرار.
        $this->validatePackageAndBundleFormat($data);

        if (!empty($data['android_package_name'])) {
            $exists = ClinicApp::where('android_package_name', $data['android_package_name'])
                ->when($ignoreAppId, function ($q) use ($ignoreAppId) {
                    $q->where('id', '!=', $ignoreAppId);
                })->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'android_package_name' => "اسم حزمة أندرويد ('{$data['android_package_name']}') مستخدم بالفعل لتطبيق عيادة أخرى. يجب أن يكون فريداً.",
                ]);
            }
        }

        if (!empty($data['ios_bundle_id'])) {
            $exists = ClinicApp::where('ios_bundle_id', $data['ios_bundle_id'])
                ->when($ignoreAppId, function ($q) use ($ignoreAppId) {
                    $q->where('id', '!=', $ignoreAppId);
                })->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'ios_bundle_id' => "معرّف حزمة iOS ('{$data['ios_bundle_id']}') مستخدم بالفعل لتطبيق عيادة أخرى. يجب أن يكون فريداً.",
                ]);
            }
        }
    }

    /**
     * Helper to validate uniqueness of the App Name across all clinic apps.
     * (Business Rule من 1.6: اسم التطبيق إجباري وفريد).
     */
    protected function validateUniqueAppName(array $data, ?int $ignoreAppId = null): void
    {
        if (!empty($data['app_name'])) {
            $exists = ClinicApp::where('app_name', $data['app_name'])
                ->when($ignoreAppId, function ($q) use ($ignoreAppId) {
                    $q->where('id', '!=', $ignoreAppId);
                })->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'app_name' => "اسم التطبيق ('{$data['app_name']}') مستخدم بالفعل لتطبيق عيادة أخرى. يجب أن يكون فريداً.",
                ]);
            }
        }
    }
}
