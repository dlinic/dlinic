<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogService;
use App\Services\Storage\MediaCompressionService;
use App\Services\Storage\MediaStorageLedgerService;
use App\Services\Storage\StorageConfigService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class MediaStorageController extends Controller
{
    public function __construct(
        protected StorageConfigService $storageConfig,
        protected MediaStorageLedgerService $ledger,
        protected MediaCompressionService $compression,
        protected ActivityLogService $activityLog
    ) {}

    public function index(): View
    {
        $settings = $this->storageConfig->getSafeSettingsForView();
        $quota = $this->ledger->getQuotaSummary();
        $isR2Enabled = $this->storageConfig->isR2Enabled();
        $hasSecretKey = $this->storageConfig->hasSecretKey();
        $maskedSecretKey = $this->storageConfig->maskedSecretKey();
        $ffmpegAvailable = $this->compression->isFfmpegAvailable();
        $gdWebpAvailable = function_exists('imagewebp');

        return view('admin.storage.index', compact(
            'settings',
            'quota',
            'isR2Enabled',
            'hasSecretKey',
            'maskedSecretKey',
            'ffmpegAvailable',
            'gdWebpAvailable'
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'media_r2_enabled' => ['nullable', 'boolean'],
            'media_r2_account_id' => ['nullable', 'string', 'max:64', 'regex:/^[a-zA-Z0-9_-]{6,64}$/'],
            'media_r2_access_key_id' => ['nullable', 'string', 'max:160', 'regex:/^[a-zA-Z0-9_\-\/+=]+$/'],
            'media_r2_secret_access_key' => ['nullable', 'string', 'max:255'],
            'media_r2_public_bucket' => ['nullable', 'string', 'max:63', 'regex:/^[a-z0-9][a-z0-9-]{1,61}[a-z0-9]$/'],
            'media_r2_public_url' => ['nullable', 'url:http,https', 'max:255'],
            'media_r2_private_bucket' => ['nullable', 'string', 'max:63', 'regex:/^[a-z0-9][a-z0-9-]{1,61}[a-z0-9]$/'],
            'media_quota_limit_gb' => ['required', 'numeric', 'min:1', 'max:1000'],
            'media_quota_alert_percent' => ['required', 'integer', 'min:10', 'max:99'],
            'media_chat_ephemeral_enabled' => ['nullable', 'boolean'],
            'media_chat_retention_days' => ['required', 'integer', 'min:1', 'max:90'],
            'media_signed_url_ttl_minutes' => ['required', 'integer', 'min:1', 'max:120'],
            'media_compress_images' => ['nullable', 'boolean'],
            'media_standard_image_quality' => ['required', 'integer', 'min:40', 'max:95'],
            'media_standard_image_max_px' => ['required', 'integer', 'min:400', 'max:3000'],
            'media_avatar_image_max_px' => ['required', 'integer', 'min:128', 'max:1024'],
            'media_medical_image_quality' => ['required', 'integer', 'min:60', 'max:98'],
            'media_medical_image_max_px' => ['required', 'integer', 'min:800', 'max:4000'],
            'media_video_max_mb' => ['required', 'integer', 'min:1', 'max:100'],
            'media_pdf_max_mb' => ['required', 'integer', 'min:1', 'max:50'],
            'media_ffmpeg_enabled' => ['nullable', 'boolean'],
            'media_story_expiration_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'media_video_expiration_days' => ['required', 'integer', 'min:1', 'max:90'],
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput($request->except(['media_r2_secret_access_key']));
        }

        $payload = $validator->validated();
        $payload['media_r2_enabled'] = $request->boolean('media_r2_enabled') ? '1' : '0';
        $payload['media_chat_ephemeral_enabled'] = $request->boolean('media_chat_ephemeral_enabled') ? '1' : '0';
        $payload['media_compress_images'] = $request->boolean('media_compress_images') ? '1' : '0';
        $payload['media_ffmpeg_enabled'] = $request->boolean('media_ffmpeg_enabled') ? '1' : '0';

        $publicBucket = strtolower(trim((string) ($payload['media_r2_public_bucket'] ?? '')));
        $privateBucket = strtolower(trim((string) ($payload['media_r2_private_bucket'] ?? '')));
        if ($publicBucket !== '' && $privateBucket !== '' && $publicBucket === $privateBucket) {
            return redirect()->back()
                ->withErrors(['media_r2_private_bucket' => 'لا يمكن استخدام نفس اسم الـ Bucket للتخزين العام (Public) والخاص (Private) حفاظاً على سرية السجلات الطبية.'])
                ->withInput($request->except(['media_r2_secret_access_key']));
        }

        // Require at least account/key/bucket when enabling R2.
        if ($payload['media_r2_enabled'] === '1') {
            $secretProvided = trim((string) ($payload['media_r2_secret_access_key'] ?? '')) !== '' || $this->storageConfig->hasSecretKey();
            if (trim((string) ($payload['media_r2_account_id'] ?? '')) === ''
                || trim((string) ($payload['media_r2_access_key_id'] ?? '')) === ''
                || ! $secretProvided
                || (trim((string) ($payload['media_r2_public_bucket'] ?? '')) === ''
                    && trim((string) ($payload['media_r2_private_bucket'] ?? '')) === '')) {
                return redirect()->back()
                    ->withErrors(['media_r2_enabled' => 'لتفعيل Cloudflare R2 يجب إدخال Account ID و Access Key و Secret Key واسم Bucket واحد على الأقل.'])
                    ->withInput($request->except(['media_r2_secret_access_key']));
            }
        }

        $this->storageConfig->updateSettings($payload);

        $this->activityLog->log(
            clinicId: null,
            action: 'platform_media_storage_updated',
            description: sprintf(
                'تحديث إعدادات التخزين السحابي (R2: %s، ضغط الصور: %s، التخزين المؤقت لمرفقات الشات: %s).',
                $payload['media_r2_enabled'] === '1' ? 'مفعل' : 'محلي',
                $payload['media_compress_images'] === '1' ? 'مفعل' : 'معطل',
                $payload['media_chat_ephemeral_enabled'] === '1' ? 'مفعل' : 'معطل'
            ),
            causerType: auth('web')->user() ? get_class(auth('web')->user()) : null,
            causerId: auth('web')->id(),
        );

        return redirect()->route('admin.storage.index')
            ->with('success', 'تم حفظ إعدادات التخزين السحابي (Cloudflare R2) وضغط الوسائط بنجاح.');
    }

    public function testConnection(): JsonResponse
    {
        $result = $this->storageConfig->testR2Connection();

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    public function runCleanup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'scope' => ['required', 'string', 'in:all,chat,stories,videos'],
        ]);
        $scope = (string) $validated['scope'];
        $messages = [];

        if (in_array($scope, ['chat', 'all'], true)) {
            Artisan::call('chat-attachments:delete-expired');
            $messages[] = 'تنظيف مرفقات الشات المنتهية';
        }

        if (in_array($scope, ['stories', 'all'], true)) {
            Artisan::call('clinic-stories:delete-expired');
            $messages[] = 'تنظيف الستوريز المنتهية';
        }

        if (in_array($scope, ['videos', 'all'], true)) {
            Artisan::call('clinic-videos:delete-expired');
            $messages[] = 'تنظيف الفيديوهات المنتهية';
        }

        $this->activityLog->log(
            clinicId: null,
            action: 'platform_media_storage_cleanup',
            description: 'تشغيل تنظيف يدوي للتخزين السحابي: '.implode(' + ', $messages),
            causerType: auth('web')->user() ? get_class(auth('web')->user()) : null,
            causerId: auth('web')->id(),
        );

        return redirect()->route('admin.storage.index')
            ->with('success', 'تم تنفيذ التنظيف بنجاح: '.implode('، ', $messages).'.');
    }
}
