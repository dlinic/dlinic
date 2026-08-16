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
            $data['build_number'] = isset($data['build_number']) ? (int)$data['build_number'] : ($app ? $app->build_number : 1);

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
            ActivityLog::create([
                'clinic_id'    => $clinic->id,
                'user_id'      => auth()->id(),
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

            // ⚠️ SIMULATION NOTICE:
            // لا يوجد اتصال فعلي بـ Gradle أو Xcode أو Fastlane في هذه المرحلة من التطوير.
            // كل خطوات الـ Log والملفات الناتجة (aab/ipa) هي محاكاة (Simulation) بغرض
            // اختبار الـ Flow والـ APIs فقط، وليست ملفات بناء حقيقية قابلة للرفع على المتاجر.
            // يجب استبدال هذا الجزء بربط حقيقي مع بيئة بناء فعلية قبل أي استخدام إنتاجي.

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
                'generated_at'         => $timestamp,
            ];

            // Build Log Output string
            // ملحوظة: بادئة [SIMULATED] موضوعة عمدًا في كل سطر لتوضيح أن هذه العملية
            // محاكاة ولا تستدعي أي أداة بناء حقيقية (لا Gradle ولا Xcode ولا Fastlane).
            $newLog = "[{$timestamp}] [SIMULATED] Starting Build Factory Session #{$newBuildNumber} for Clinic: {$clinic->name}...\n";
            $newLog .= "[{$timestamp}] [SIMULATED] Target Platform: {$targetPlatform}\n";
            $newLog .= "[{$timestamp}] [SIMULATED] Validating Android Package: {$app->android_package_name}\n";
            $newLog .= "[{$timestamp}] [SIMULATED] Validating iOS Bundle ID: {$app->ios_bundle_id}\n";
            $newLog .= "[{$timestamp}] [SIMULATED] Injected " . count($activeFeatures) . " active Feature Flags into Core Codebase.\n";
            $newLog .= "[{$timestamp}] [SIMULATED] Compiling White-Label Assets & Colors ({$app->primary_color})...\n";
            $newLog .= "[{$timestamp}] [SIMULATED] Gradle Build Android AAB: SUCCESS (no real Gradle process executed).\n";
            $newLog .= "[{$timestamp}] [SIMULATED] Xcode Build iOS IPA: SUCCESS (no real Xcode process executed).\n";
            $newLog .= "[{$timestamp}] [SIMULATED] Build #{$newBuildNumber} Completed (simulation only, not a real artifact)!\n";

            $existingLogs = $app->build_logs ? $app->build_logs . "\n\n" : '';
            $updatedLogs = $existingLogs . $newLog;

            // Write physical files to public storage disk (storage/app/public/builds)
            $artifacts = $this->generatePhysicalBuildArtifacts($app, $newBuildNumber, $configJsonPayload, $targetPlatform);

            // Update App record with completed build
            $app->update([
                'status'          => 'ready',
                'build_logs'      => $updatedLogs,
                'build_artifacts' => $artifacts,
            ]);

            ActivityLog::create([
                'clinic_id'    => $clinic->id,
                'user_id'      => auth()->id(),
                'causer_type'  => auth()->check() ? get_class(auth()->user()) : null,
                'causer_id'    => auth()->id(),
                'subject_type' => ClinicApp::class,
                'subject_id'   => $app->id,
                'action'       => 'trigger_app_build',
                'description'  => "تم بدء وإنهاء عملية البناء (Build #{$newBuildNumber}) لتطبيق العيادة '{$app->app_name}' وتوليد الملفات جاهزة للنشر.",
            ]);

            return $app;
        });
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

        // Ensure storage/app/public/builds directory exists
        \Illuminate\Support\Facades\Storage::disk('public')->makeDirectory('builds');

        $aabFileName = "builds/{$slug}_v{$version}_b{$buildNumber}.aab";
        $ipaFileName = "builds/{$slug}_v{$version}_b{$buildNumber}.ipa";
        $jsonFileName = "builds/{$slug}_config.json";

        $aabContent = "====================================================\n";
        $aabContent .= "MY CLINIC PLATFORM - ANDROID APP BUNDLE (AAB)\n";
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
        $ipaContent .= "MY CLINIC PLATFORM - iOS PACKAGE ARCHIVE (IPA)\n";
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

        \Illuminate\Support\Facades\Storage::disk('public')->put($aabFileName, $aabContent);
        \Illuminate\Support\Facades\Storage::disk('public')->put($ipaFileName, $ipaContent);
        \Illuminate\Support\Facades\Storage::disk('public')->put($jsonFileName, json_encode($configJsonPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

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

        \Illuminate\Support\Facades\Storage::disk('public')->makeDirectory('builds');

        if ($type === 'aab') {
            $relativePath = "builds/{$slug}_v{$version}_b{$buildNumber}.aab";
            $fullPath = storage_path('app/public/' . $relativePath);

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
            $relativePath = "builds/{$slug}_v{$version}_b{$buildNumber}.ipa";
            $fullPath = storage_path('app/public/' . $relativePath);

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
            $relativePath = "builds/{$slug}_config.json";
            $fullPath = storage_path('app/public/' . $relativePath);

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
                'user_id'      => auth()->id(),
                'causer_type'  => auth()->check() ? get_class(auth()->user()) : null,
                'causer_id'    => auth()->id(),
                'subject_type' => ClinicApp::class,
                'subject_id'   => $app->id,
                'action'       => 'update_app_status',
                'description'  => "تم تغيير حالة نشر تطبيق العيادة '{$app->app_name}' إلى '{$status}'." . ($status === 'rejected' ? " (سبب الرفض: {$app->rejection_reason})" : ""),
            ]);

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
}
