<?php

declare(strict_types=1);

namespace Modules\ClinicVideo\Services;

use App\Jobs\CompressVideoJob;
use App\Services\Storage\MediaCompressionService;
use App\Services\Storage\MediaStorageLedgerService;
use App\Services\Storage\StorageConfigService;
use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\ClinicFeature;
use Modules\ClinicVideo\Models\ClinicVideo;
use Modules\ClinicVideo\Models\ClinicVideoLike;
use Modules\ClinicVideo\Models\ClinicVideoSave;
use Modules\ClinicVideo\Models\ClinicVideoView;
use Modules\Clinic\Models\Feature;
use Modules\ClinicVideo\Models\VideoCategory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Modules\ClinicVideo\Http\Resources\ClinicVideoResource;

class ClinicVideoService
{
    public const FEATURE_KEY = 'clinic-stories-video';
    public const MAX_VIDEOS_PER_WEEK = 3;
    public const MAX_DURATION_SECONDS = 60;
    public const EXPIRATION_DAYS = 7;
    // A view counts after 5 seconds of watching, or when a shorter video is watched to the end.
    public const MIN_WATCH_SECONDS_FOR_VIEW = 5;

    public function __construct(
        protected ?StorageConfigService $storageConfig = null,
        protected ?MediaCompressionService $compression = null,
        protected ?MediaStorageLedgerService $ledger = null
    ) {
        $this->storageConfig ??= app(StorageConfigService::class);
        $this->compression ??= app(MediaCompressionService::class);
        $this->ledger ??= app(MediaStorageLedgerService::class);
    }

    /**
     * Check if the clinic-stories-video feature is enabled for the clinic.
     */
    public function isFeatureEnabled(int $clinicId): bool
    {
        $feature = Feature::where('key', self::FEATURE_KEY)->first();
        if (! $feature) {
            return false;
        }

        return ClinicFeature::where('clinic_id', $clinicId)
            ->where('feature_id', $feature->id)
            ->where('is_enabled', true)
            ->exists();
    }

    /**
     * Get active or all videos for a clinic, optionally filtered by branch.
     */
    public function listVideos(int $clinicId, ?int $branchId = null, bool $onlyActive = true, ?int $patientId = null): Collection
    {
        $query = ClinicVideo::with(['branch:id,name,name_en,phone', 'category:id,name,name_en'])
            ->withPatientInteractions($patientId)
            ->where('clinic_id', $clinicId);

        if ($branchId) {
            $query->where(function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)
                  ->orWhereNull('branch_id'); // Videos shared with all branches
            });
        }

        if ($onlyActive) {
            $query->active();
        }

        return $query->latest('uploaded_at')->get();
    }

    /**
     * Get video by ID ensuring strict clinic tenant isolation.
     */
    public function findVideoForClinic(int $clinicId, int $videoId, ?int $patientId = null): ?ClinicVideo
    {
        return ClinicVideo::with(['branch:id,name,name_en,phone', 'category:id,name,name_en'])
            ->withPatientInteractions($patientId)
            ->where('clinic_id', $clinicId)
            ->where('id', $videoId)
            ->first();
    }

    /**
     * Get active video for patient ensuring strict clinic tenant isolation.
     */
    public function findActiveVideoForPatient(int $clinicId, int $videoId, ?int $patientId = null): ?ClinicVideo
    {
        return ClinicVideo::with(['branch:id,name,name_en,phone', 'category:id,name,name_en'])
            ->withPatientInteractions($patientId)
            ->where('clinic_id', $clinicId)
            ->where('id', $videoId)
            ->active()
            ->first();
    }

    /**
     * List categories for clinic.
     */
    public function listCategories(int $clinicId): Collection
    {
        return VideoCategory::where(function ($q) use ($clinicId) {
            $q->where('clinic_id', $clinicId)
              ->orWhereNull('clinic_id');
        })->orderBy('name')->get();
    }

    /** Videos per page on the patient's video list. */
    public const PATIENT_PAGE_SIZE = 20;

    /**
     * The patient's video screen: tabs (All + each category, with counts), the categories,
     * and one page of the selected tab's videos. Each video is sent once; the next page
     * is asked for with ?page=.
     */
    public function getPatientVideosData(int $clinicId, ?int $patientId = null, mixed $selectedTab = null, ?int $branchId = null, int $page = 1, int $perPage = self::PATIENT_PAGE_SIZE): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));

        $visible = function () use ($clinicId, $branchId) {
            return ClinicVideo::query()
                ->where('clinic_id', $clinicId)
                ->active()
                ->when($branchId, fn ($q) => $q->where(fn ($w) => $w->where('branch_id', $branchId)->orWhereNull('branch_id')));
        };

        // Counts straight from the database: no video rows are loaded for them.
        $countsByCategory = $visible()
            ->whereNotNull('video_category_id')
            ->selectRaw('video_category_id, COUNT(*) as aggregate')
            ->groupBy('video_category_id')
            ->pluck('aggregate', 'video_category_id');
        $total = $visible()->count();

        $categoryGroups = $this->listCategories($clinicId)->map(fn ($cat) => [
            'id' => $cat->id,
            'name' => method_exists($cat, 'localized') ? $cat->localized('name') : $cat->name,
            'videos_count' => (int) ($countsByCategory[$cat->id] ?? 0),
        ]);

        $tabs = collect([['id' => 'all', 'name' => 'الكل', 'count' => $total]]);
        foreach ($categoryGroups as $cg) {
            $tabs->push(['id' => (string) $cg['id'], 'name' => $cg['name'], 'count' => $cg['videos_count']]);
        }

        $activeTab = $selectedTab && $selectedTab !== 'all' ? (string) $selectedTab : 'all';
        $listQuery = ClinicVideo::with(['branch:id,name,name_en,phone', 'category:id,name,name_en'])
            ->withPatientInteractions($patientId)
            ->where('clinic_id', $clinicId)
            ->active()
            ->when($branchId, fn ($q) => $q->where(fn ($w) => $w->where('branch_id', $branchId)->orWhereNull('branch_id')));
        if ($activeTab !== 'all') {
            $catId = (int) $activeTab;
            $listQuery->where('video_category_id', $catId);
            $categoryGroups = $categoryGroups->where('id', $catId)->values();
        }

        $paginator = $listQuery->latest('uploaded_at')->latest('id')->paginate($perPage, ['*'], 'page', $page);

        return [
            'active_tab' => $activeTab,
            'tabs' => $tabs->values(),
            'categories' => $categoryGroups->values(),
            'videos' => ClinicVideoResource::collection(collect($paginator->items())),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'has_more' => $paginator->hasMorePages(),
                'next_page' => $paginator->hasMorePages() ? $paginator->currentPage() + 1 : null,
            ],
        ];
    }

    /**
     * Toggle Like for a patient on a video.
     */
    public function toggleLike(int $clinicId, int $videoId, int $patientId): array
    {
        $video = $this->findActiveVideoForPatient($clinicId, $videoId, $patientId);

        if (! $video) {
            return [
                'success'     => false,
                'status_code' => 404,
                'message'     => __('الفيديو المطلوب غير موجود أو غير متاح حالياً.'),
            ];
        }

        // Two quick taps must not both add (or both remove): the video row is locked while the
        // patient's mark is checked and changed, and the count moves only when a row really changed.
        $isLiked = \Illuminate\Support\Facades\DB::connection($video->getConnectionName())->transaction(function () use ($video, $clinicId, $videoId, $patientId): bool {
            $video->newQuery()->whereKey($video->getKey())->lockForUpdate()->first(['id']);
            $existingLike = ClinicVideoLike::where('clinic_video_id', $videoId)
                ->where('patient_id', $patientId)
                ->first();

            if ($existingLike) {
                if (ClinicVideoLike::whereKey($existingLike->getKey())->delete() > 0) {
                    $video->newQuery()->whereKey($video->getKey())->where('likes_count', '>', 0)->decrement('likes_count');
                }

                return false;
            }

            ClinicVideoLike::create([
                'clinic_id'       => $clinicId,
                'clinic_video_id' => $videoId,
                'patient_id'      => $patientId,
            ]);
            $video->newQuery()->whereKey($video->getKey())->increment('likes_count');

            return true;
        });
        $message = $isLiked ? __('تم تسجيل الإعجاب بالفيديو بنجاح.') : __('تم إلغاء الإعجاب بالفيديو.');

        $freshVideo = $video->fresh();
        $likesCount = max(0, (int) $freshVideo->likes_count);

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => $message,
            'data'        => [
                'video_id'    => $video->id,
                'is_liked'    => $isLiked,
                'likes_count' => $likesCount,
            ],
        ];
    }

    /**
     * Toggle Save (Bookmark) for a patient on a video.
     */
    public function toggleSave(int $clinicId, int $videoId, int $patientId): array
    {
        $video = $this->findActiveVideoForPatient($clinicId, $videoId, $patientId);

        if (! $video) {
            return [
                'success'     => false,
                'status_code' => 404,
                'message'     => __('الفيديو المطلوب غير موجود أو غير متاح حالياً.'),
            ];
        }

        // Two quick taps must not both add (or both remove): the video row is locked while the
        // patient's mark is checked and changed, and the count moves only when a row really changed.
        $isSaved = \Illuminate\Support\Facades\DB::connection($video->getConnectionName())->transaction(function () use ($video, $clinicId, $videoId, $patientId): bool {
            $video->newQuery()->whereKey($video->getKey())->lockForUpdate()->first(['id']);
            $existingSave = ClinicVideoSave::where('clinic_video_id', $videoId)
                ->where('patient_id', $patientId)
                ->first();

            if ($existingSave) {
                if (ClinicVideoSave::whereKey($existingSave->getKey())->delete() > 0) {
                    $video->newQuery()->whereKey($video->getKey())->where('saves_count', '>', 0)->decrement('saves_count');
                }

                return false;
            }

            ClinicVideoSave::create([
                'clinic_id'       => $clinicId,
                'clinic_video_id' => $videoId,
                'patient_id'      => $patientId,
            ]);
            $video->newQuery()->whereKey($video->getKey())->increment('saves_count');

            return true;
        });
        $message = $isSaved ? __('تم حفظ الفيديو في القائمة بنجاح.') : __('تمت إزالة الفيديو من قائمة المحفوظات.');

        $freshVideo = $video->fresh();
        $savesCount = max(0, (int) $freshVideo->saves_count);

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => $message,
            'data'        => [
                'video_id'    => $video->id,
                'is_saved'    => $isSaved,
                'saves_count' => $savesCount,
            ],
        ];
    }

    /**
     * Record video view with >= 10 seconds condition.
     */
    public function recordView(
        int $clinicId,
        int $videoId,
        ?int $patientId,
        int $secondsWatched,
        ?string $ip = null,
        ?string $userAgent = null,
        bool $watchedToEnd = false
    ): array {
        $video = $this->findActiveVideoForPatient($clinicId, $videoId, $patientId);

        if (! $video) {
            return [
                'success'     => false,
                'status_code' => 404,
                'message'     => __('الفيديو المطلوب غير موجود أو غير متاح حالياً.'),
            ];
        }

        $isCounted = $secondsWatched >= self::MIN_WATCH_SECONDS_FOR_VIEW || $watchedToEnd;

        ClinicVideoView::create([
            'clinic_id'       => $clinicId,
            'clinic_video_id' => $videoId,
            'patient_id'      => $patientId,
            'seconds_watched' => $secondsWatched,
            'counted'         => $isCounted,
            'ip_address'      => $ip,
            'user_agent'      => $userAgent,
        ]);

        if ($isCounted) {
            $video->increment('views_count');
            $freshViews = (int) $video->fresh()->views_count;
            return [
                'success'     => true,
                'status_code' => 200,
                'counted'     => true,
                'message'     => __('تم احتساب المشاهدة بنجاح.'),
                'data'        => [
                    'video_id'        => $video->id,
                    'counted'         => true,
                    'seconds_watched' => $secondsWatched,
                    'views_count'     => $freshViews,
                ],
            ];
        }

        return [
            'success'     => true,
            'status_code' => 200,
            'counted'     => false,
            'message'     => __('لم يتم احتساب المشاهدة لأن مدة المشاهدة أقل من 10 ثوانٍ.'),
            'data'        => [
                'video_id'        => $video->id,
                'counted'         => false,
                'seconds_watched' => $secondsWatched,
                'views_count'     => (int) $video->views_count,
            ],
        ];
    }

    /**
     * Get saved videos for patient.
     */
    public function listSavedVideos(int $clinicId, int $patientId): Collection
    {
        return ClinicVideo::with(['branch:id,name,name_en,phone', 'category:id,name,name_en'])
            ->withPatientInteractions($patientId)
            ->where('clinic_id', $clinicId)
            ->whereHas('saves', function ($q) use ($patientId) {
                $q->where('patient_id', $patientId);
            })
            ->active()
            ->latest('uploaded_at')
            ->get();
    }

    /**
     * Count videos uploaded in the rolling 7-day window.
     */
    public function getRecentUploadsCount(int $clinicId): int
    {
        return ClinicVideo::where('clinic_id', $clinicId)
            ->where('uploaded_at', '>=', now()->subDays(self::EXPIRATION_DAYS))
            ->count();
    }

    /**
     * Check whether the clinic can upload more videos within the 7-day quota.
     */
    public function canUpload(int $clinicId): bool
    {
        return $this->getRecentUploadsCount($clinicId) < self::MAX_VIDEOS_PER_WEEK;
    }

    /**
     * Upload and store a new clinic video with all business validations.
     *
     * @param  array{branch_id?: ?int, video_category_id?: ?int, title?: ?string, hashtags?: mixed, description?: ?string, duration_seconds?: ?int}  $data
     */
    public function storeVideo(int $clinicId, array $data, UploadedFile $file): array
    {
        // 1. Check feature flag
        if (! $this->isFeatureEnabled($clinicId)) {
            return [
                'success'     => false,
                'status_code' => 403,
                'message'     => __('ميزة الفيديوهات التعريفية القصيرة غير مفعّلة لهذه العيادة.'),
            ];
        }

        // 2. Check 3-videos-per-7-days quota
        $recentCount = $this->getRecentUploadsCount($clinicId);
        if ($recentCount >= self::MAX_VIDEOS_PER_WEEK) {
            return [
                'success'     => false,
                'status_code' => 422,
                'message'     => __('تم الوصول إلى الحد الأقصى المسموح به (3 فيديوهات خلال 7 أيام) للعيادة.'),
                'quota'       => [
                    'used'  => $recentCount,
                    'limit' => self::MAX_VIDEOS_PER_WEEK,
                ],
            ];
        }

        // 3. Verify branch belongs to this clinic if provided
        $branchId = ! empty($data['branch_id']) ? (int) $data['branch_id'] : null;
        if ($branchId) {
            $branchExists = Branch::where('clinic_id', $clinicId)->where('id', $branchId)->exists();
            if (! $branchExists) {
                return [
                    'success'     => false,
                    'status_code' => 422,
                    'message'     => __('الفرع المحدد غير موجود أو لا ينتمي إلى هذه العيادة.'),
                ];
            }
        }

        // 4. Verify video category belongs to this clinic if provided
        $videoCategoryId = ! empty($data['video_category_id']) ? (int) $data['video_category_id'] : null;
        if ($videoCategoryId) {
            $categoryExists = VideoCategory::where(function ($q) use ($clinicId) {
                $q->where('clinic_id', $clinicId)->orWhereNull('clinic_id');
            })->where('id', $videoCategoryId)->exists();

            if (! $categoryExists) {
                return [
                    'success'     => false,
                    'status_code' => 422,
                    'message'     => __('تصنيف الفيديو المحدد غير موجود أو لا ينتمي إلى هذه العيادة.'),
                ];
            }
        }

        // 5. Inspect / validate video duration (max 60 seconds)
        $durationSeconds = isset($data['duration_seconds']) ? (int) $data['duration_seconds'] : null;
        $detectedDuration = $this->detectDurationInSeconds($file);

        if ($detectedDuration !== null && $detectedDuration > self::MAX_DURATION_SECONDS) {
            return [
                'success'     => false,
                'status_code' => 422,
                'message'     => "مدة الفيديو ({$detectedDuration} ثانية) تتجاوز الحد الأقصى المسموح به (60 ثانية).",
            ];
        }

        if ($durationSeconds !== null && $durationSeconds > self::MAX_DURATION_SECONDS) {
            return [
                'success'     => false,
                'status_code' => 422,
                'message'     => __('مدة الفيديو يجب ألا تتجاوز 60 ثانية.'),
            ];
        }

        $finalDuration = $durationSeconds ?? $detectedDuration ?? 1;

        // 6. Validate size limits and store onto public/R2 disk under clinic directory
        $this->storageConfig->applyRuntimeConfig();
        $mime = strtolower((string) ($file->getMimeType() ?: 'video/mp4'));
        $ext = strtolower((string) ($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'mp4'));
        $sizeCheck = $this->compression->validateSizeLimits((int) $file->getSize(), $mime, $ext);
        if (! $sizeCheck['valid']) {
            return [
                'success'     => false,
                'status_code' => 422,
                'message'     => $sizeCheck['message'],
            ];
        }

        $targetDisk = $this->storageConfig->publicDisk();
        $storageFolder = "clinic_videos/{$clinicId}";
        $storeOptions = $targetDisk === 'r2_public'
            ? [
                'disk' => $targetDisk,
                'visibility' => 'public',
                'CacheControl' => 'public, max-age=86400',
                'ContentType' => $mime ?: 'video/mp4',
            ]
            : ['disk' => $targetDisk, 'visibility' => 'public'];
        $storedPath = $file->store($storageFolder, $storeOptions);

        if (! $storedPath) {
            return [
                'success'     => false,
                'status_code' => 500,
                'message'     => __('فشل رفع ملف الفيديو إلى وحدة التخزين.'),
            ];
        }

        $fileBytes = (int) $file->getSize();

        // 7. Calculate uploaded_at and expires_at using Super Admin setting
        $uploadedAt = now();
        $expiresAt  = $uploadedAt->copy()->addDays($this->storageConfig->videoExpirationDays());

        // 8. Save to database (clean up uploaded file if DB write fails)
        try {
            $clinicVideo = ClinicVideo::create([
                'clinic_id'         => $clinicId,
                'branch_id'         => $branchId,
                'video_category_id' => $videoCategoryId,
                'title'             => $data['title'] ?? null,
                'title_en'          => \App\Support\LocalizationSanitizer::nullableString($data['title_en'] ?? null),
                'description'       => $data['description'] ?? null,
                'description_en'    => \App\Support\LocalizationSanitizer::nullableString($data['description_en'] ?? null),
                'hashtags'          => $data['hashtags'] ?? [],
                'hashtags_en'       => $this->normalizeLocalizedList($data['hashtags_en'] ?? null),
                'video_path'        => $storedPath,
                'duration_seconds'  => $finalDuration,
                'views_count'       => 0,
                'likes_count'       => 0,
                'saves_count'       => 0,
                'uploaded_at'       => $uploadedAt,
                'expires_at'        => $expiresAt,
            ]);
        } catch (\Throwable $e) {
            try {
                Storage::disk($targetDisk)->delete($storedPath);
            } catch (\Throwable) {
            }
            throw $e;
        }

        $clinicVideo->load(['branch:id,name,name_en,phone', 'category:id,name,name_en']);

        $this->ledger->recordUpload(
            category: 'clinic_video',
            disk: $targetDisk,
            path: $storedPath,
            storedSizeBytes: $fileBytes,
            originalSizeBytes: $fileBytes,
            clinicId: $clinicId,
            mimeType: $mime,
            entityType: ClinicVideo::class,
            entityId: (int) $clinicVideo->id
        );

        if ($this->storageConfig->isFfmpegEnabled() && $this->compression->isFfmpegAvailable()) {
            try {
                CompressVideoJob::dispatch(
                    modelClass: ClinicVideo::class,
                    modelId: (int) $clinicVideo->id,
                    pathColumn: 'video_path',
                    disk: $targetDisk,
                    path: $storedPath,
                    category: 'clinic_video',
                    clinicId: $clinicId,
                    diskColumn: null,
                    sizeColumn: null
                )->onQueue(\App\Support\Queues::BACKGROUND);
            } catch (\Throwable) {
            }
        }

        return [
            'success'     => true,
            'status_code' => 201,
            'message'     => __('تم رفع وحفظ فيديو العيادة بنجاح.'),
            'data'        => $clinicVideo,
            'quota'       => [
                'used'      => $recentCount + 1,
                'limit'     => self::MAX_VIDEOS_PER_WEEK,
                'remaining' => max(0, self::MAX_VIDEOS_PER_WEEK - ($recentCount + 1)),
            ],
        ];
    }

    /**
     * Delete video manually, enforcing clinic isolation and storage cleanup.
     */
    public function deleteVideo(int $clinicId, int $videoId): array
    {
        $video = $this->findVideoForClinic($clinicId, $videoId);

        if (! $video) {
            return [
                'success'     => false,
                'status_code' => 404,
                'message'     => __('الفيديو المطلوب غير موجود أو غير تابع لهذه العيادة.'),
            ];
        }

        // Delete from storage
        $this->deleteVideoFile((string) $video->video_path);

        $video->delete();

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => __('تم حذف الفيديو بنجاح.'),
        ];
    }

    /**
     * Daily Cron Job Handler: Delete expired videos with retry mechanism on storage failure.
     *
     * @return array{deleted: int, failed: int, total: int}
     */
    public function deleteExpiredVideos(): array
    {
        $this->storageConfig->applyRuntimeConfig();
        $deletedCount = 0;
        $failedCount = 0;
        $totalCount = 0;

        ClinicVideo::where('expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($expiredVideos) use (&$deletedCount, &$failedCount, &$totalCount): void {
                $totalCount += $expiredVideos->count();

                foreach ($expiredVideos as $video) {
                    $deletedFromStorage = false;

                    // Retry up to 3 times if file deletion from storage fails
                    for ($attempt = 1; $attempt <= 3; $attempt++) {
                        if ($this->deleteVideoFile((string) $video->video_path)) {
                            $deletedFromStorage = true;
                            break;
                        }

                        usleep(100000); // Wait 100ms before retrying
                    }

                    if ($deletedFromStorage) {
                        $video->delete();
                        $deletedCount++;
                    } else {
                        Log::warning("ClinicVideoService: Failed to delete expired video file from storage after 3 attempts: [ID: {$video->id}, Path: {$video->video_path}]");
                        $failedCount++;
                    }
                }
            });

        return [
            'deleted' => $deletedCount,
            'failed'  => $failedCount,
            'total'   => $totalCount,
        ];
    }

    /**
     * Normalize an optional localized list from an array or newline-separated string.
     *
     * @return array<int|string, mixed>|null
     */
    private function normalizeLocalizedList(mixed $value): ?array
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $value = preg_split('/\R+/u', $value) ?: [];
        }

        return is_array($value) ? \App\Support\LocalizationSanitizer::nullableArray($value) : null;
    }

    public function deleteVideoFile(string $path): bool
    {
        if ($path === '') {
            return true;
        }

        $this->storageConfig->applyRuntimeConfig();
        $candidates = array_values(array_unique([$this->storageConfig->publicDisk(), 'public']));
        $existsAnywhere = false;
        $deletedAny = false;
        $hadError = false;

        foreach ($candidates as $disk) {
            try {
                if (Storage::disk($disk)->exists($path)) {
                    $existsAnywhere = true;
                    if (Storage::disk($disk)->delete($path)) {
                        $this->ledger->markPurged($disk, $path);
                        $deletedAny = true;
                    }
                }
            } catch (\Throwable $e) {
                $hadError = true;
                Log::warning("ClinicVideoService::deleteVideoFile error on disk [{$disk}]: ".$e->getMessage());
            }
        }

        if ($hadError && ! $deletedAny) {
            return false;
        }

        return ! $existsAnywhere || $deletedAny;
    }

    /**
     * Lightweight binary parser for MP4/MOV ISO files to extract movie header (mvhd) duration.
     */
    public function detectDurationInSeconds(UploadedFile $file): ?int
    {
        $path = $file->getRealPath();
        if (! $path || ! file_exists($path)) {
            return null;
        }

        $handle = @fopen($path, 'rb');
        if (! $handle) {
            return null;
        }

        // Read up to 2MB to find mvhd box
        $buffer = @fread($handle, 2 * 1024 * 1024);
        @fclose($handle);

        if (! $buffer) {
            return null;
        }

        $pos = strpos($buffer, 'mvhd');
        if ($pos === false || strlen($buffer) < $pos + 28) {
            return null;
        }

        $offset = $pos + 4; // Skip 'mvhd' tag
        $version = ord($buffer[$offset]); // 1 byte version

        if ($version === 0 && strlen($buffer) >= $offset + 20) {
            // Version 0: 1 byte ver, 3 bytes flags, 4 bytes ctime, 4 bytes mtime, 4 bytes timescale, 4 bytes duration
            $timescaleData = substr($buffer, $offset + 12, 4);
            $durationData  = substr($buffer, $offset + 16, 4);

            $timescale = unpack('N', $timescaleData)[1] ?? 0;
            $duration  = unpack('N', $durationData)[1] ?? 0;

            if ($timescale > 0) {
                return (int) round($duration / $timescale);
            }
        } elseif ($version === 1 && strlen($buffer) >= $offset + 32) {
            // Version 1: 1 byte ver, 3 bytes flags, 8 bytes ctime, 8 bytes mtime, 4 bytes timescale, 8 bytes duration
            $timescaleData = substr($buffer, $offset + 20, 4);
            $durationData  = substr($buffer, $offset + 24, 8);

            $timescale = unpack('N', $timescaleData)[1] ?? 0;
            $duration  = unpack('J', $durationData)[1] ?? 0;

            if ($timescale > 0) {
                return (int) round($duration / $timescale);
            }
        }

        return null;
    }
}
