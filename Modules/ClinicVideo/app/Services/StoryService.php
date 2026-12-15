<?php

declare(strict_types=1);

namespace Modules\ClinicVideo\Services;

use App\Jobs\CompressVideoJob;
use App\Services\Storage\MediaCompressionService;
use App\Services\Storage\MediaStorageLedgerService;
use App\Services\Storage\StorageConfigService;
use Modules\Clinic\Models\Branch;
use Modules\ClinicVideo\Models\Story;
use Modules\ClinicVideo\Models\StoryLike;
use Modules\ClinicVideo\Models\StoryView;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Modules\ClinicVideo\Http\Resources\StoryResource;

class StoryService
{
    public const MAX_DURATION_SECONDS = 60;

    /** How long a photo story shows, in seconds. */
    public const IMAGE_DURATION_SECONDS = 7;
    public const EXPIRATION_HOURS = 24;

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
     * List all active stories for a clinic (published within last 24 hours).
     * Ordered chronologically (uploaded_at asc) for sequential WhatsApp-style playback.
     */
    public function listActiveStories(int $clinicId, ?int $patientId = null, ?int $branchId = null): Collection
    {
        $query = Story::with('branch:id,name,name_en')
            ->withPatientInteractions($patientId)
            ->where('clinic_id', $clinicId)
            ->active();

        if ($branchId) {
            $query->where(function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)
                  ->orWhereNull('branch_id');
            });
        }

        return $query->orderBy('uploaded_at', 'asc')->get();
    }

    /**
     * Find active story by ID for clinic.
     */
    public function findActiveStory(int $clinicId, int $storyId, ?int $patientId = null): ?Story
    {
        return Story::with('branch:id,name,name_en')
            ->withPatientInteractions($patientId)
            ->where('clinic_id', $clinicId)
            ->where('id', $storyId)
            ->active()
            ->first();
    }

    /**
     * Record a view on a story immediately upon opening (even 1 second counts).
     */
    public function recordView(
        int $clinicId,
        int $storyId,
        ?int $patientId = null,
        ?string $ip = null,
        ?string $userAgent = null
    ): array {
        $story = $this->findActiveStory($clinicId, $storyId, $patientId);

        if (! $story) {
            return [
                'success'     => false,
                'status_code' => 404,
                'message'     => __('الستوري المطلوبة غير موجودة أو انتهت صلاحيتها (مر أكثر من 24 ساعة).'),
            ];
        }

        // Record the view entry
        StoryView::create([
            'clinic_id'  => $clinicId,
            'story_id'   => $storyId,
            'patient_id' => $patientId,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
        ]);

        // Increment total views count
        $story->increment('views_count');
        $freshViews = (int) $story->fresh()->views_count;

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => __('تم تسجيل مشاهدة الستوري بنجاح.'),
            'data'        => [
                'story_id'    => $story->id,
                'views_count' => $freshViews,
                'is_viewed'   => true,
            ],
        ];
    }

    /**
     * Toggle Like on a story.
     */
    public function toggleLike(int $clinicId, int $storyId, int $patientId): array
    {
        $story = $this->findActiveStory($clinicId, $storyId, $patientId);

        if (! $story) {
            return [
                'success'     => false,
                'status_code' => 404,
                'message'     => __('الستوري المطلوبة غير موجودة أو انتهت صلاحيتها.'),
            ];
        }

        $existingLike = StoryLike::where('story_id', $storyId)
            ->where('patient_id', $patientId)
            ->first();

        if ($existingLike) {
            $existingLike->delete();
            $story->decrement('likes_count');
            $isLiked = false;
            $message = __('تم إلغاء الإعجاب بالستوري.');
        } else {
            StoryLike::create([
                'clinic_id'  => $clinicId,
                'story_id'   => $storyId,
                'patient_id' => $patientId,
            ]);
            $story->increment('likes_count');
            $isLiked = true;
            $message = __('تم تسجيل الإعجاب بالستوري بنجاح.');
        }

        $freshStory = $story->fresh();
        $likesCount = max(0, (int) $freshStory->likes_count);

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => $message,
            'data'        => [
                'story_id'    => $story->id,
                'is_liked'    => $isLiked,
                'likes_count' => $likesCount,
            ],
        ];
    }

    /**
     * Get single story and WhatsApp-style playlist playback payload.
     * Auto-records view for patient.
     */
    public function getStoryPlayback(
        int $clinicId,
        int $storyId,
        ?int $patientId = null,
        ?string $ip = null,
        ?string $userAgent = null,
        ?int $branchId = null
    ): ?array {
        $story = $this->findActiveStory($clinicId, $storyId, $patientId);

        if (! $story) {
            return null;
        }

        // Auto-record view since opening the story counts as viewed:
        // "طالما فتح الستوري اتحسبت مشاهده حتى لو ثانيه واحده"
        $this->recordView($clinicId, $storyId, $patientId, $ip, $userAgent);

        // Fetch all active stories for the clinic within the 24-hour window (filtered by branch if specified)
        $allStories = $this->listActiveStories($clinicId, $patientId, $branchId);

        $currentIndex = $allStories->search(fn($s) => $s->id === $storyId);
        if ($currentIndex === false) {
            $currentIndex = 0;
        }

        // Build WhatsApp progress bar segments metadata
        $segments = [];
        foreach ($allStories as $idx => $s) {
            $isCurrent = ($s->id === $storyId);
            $segments[] = [
                'story_id'         => $s->id,
                'title'            => $s->title,
                'duration_seconds' => (int) $s->duration_seconds,
                'is_current'       => $isCurrent,
                'is_completed'     => $idx < $currentIndex,
                'is_viewed'        => $isCurrent || (bool) $s->is_viewed,
                'index'            => $idx,
            ];
        }

        $prevStory = $currentIndex > 0 ? $allStories->get($currentIndex - 1) : null;
        $nextStory = $currentIndex < ($allStories->count() - 1) ? $allStories->get($currentIndex + 1) : null;

        return [
            'current_story'          => new StoryResource($story->fresh()),
            'current_index'          => (int) $currentIndex,
            'total_stories'          => $allStories->count(),
            'total_duration_seconds' => (int) $allStories->sum('duration_seconds'),
            'previous_story_id'      => $prevStory?->id,
            'next_story_id'          => $nextStory?->id,
            'progress_bar_segments'  => $segments,
            'playlist'               => StoryResource::collection($allStories),
        ];
    }

    /**
     * Upload and store a new clinic story (max 60 seconds, expires in 24 hours).
     */
    public function storeStory(int $clinicId, array $data, UploadedFile $file): array
    {
        // 0. Verify feature flag if configured
        if (class_exists(\Modules\Clinic\Models\Feature::class) && class_exists(\Modules\Clinic\Models\ClinicFeature::class)) {
            $feature = \Modules\Clinic\Models\Feature::where('key', 'clinic-stories-video')->first();
            if ($feature) {
                $clinicFeature = \Modules\Clinic\Models\ClinicFeature::withoutGlobalScopes()->where('clinic_id', $clinicId)
                    ->where('feature_id', $feature->id)
                    ->first();
                // Not in the clinic's plan (no row) counts as off, like a row turned off.
                if (! $clinicFeature || ! $clinicFeature->is_enabled) {
                    return [
                        'success'     => false,
                        'status_code' => 403,
                        'message'     => __('ميزة نشر الحالات والقصص غير مفعلة لهذه العيادة حالياً.'),
                    ];
                }
            }
        }

        // 1. Verify branch belongs to clinic if provided
        $branchId = ! empty($data['branch_id']) ? (int) $data['branch_id'] : null;
        if ($branchId) {
            $branchExists = Branch::where('clinic_id', $clinicId)->where('id', $branchId)->exists();
            if (! $branchExists) {
                return [
                    'success'     => false,
                    'status_code' => 422,
                    'error_code'  => 422,
                    'message'     => __('الفرع المحدد غير موجود أو لا ينتمي إلى هذه العيادة.'),
                ];
            }
        }

        // 2. Validate duration (max 60 seconds)
        $durationSeconds = isset($data['duration_seconds']) ? (int) $data['duration_seconds'] : null;
        // A photo story shows for a fixed time; only a video has a length to read.
        $isImage = str_starts_with(strtolower((string) $file->getMimeType()), 'image/');
        $detectedDuration = $isImage ? null : $this->detectDurationInSeconds($file);

        if ($detectedDuration !== null && $detectedDuration > self::MAX_DURATION_SECONDS) {
            return [
                'success'     => false,
                'status_code' => 422,
                'message'     => "مدة الستوري ({$detectedDuration} ثانية) تتجاوز الحد الأقصى المسموح به (60 ثانية).",
            ];
        }

        if ($durationSeconds !== null && $durationSeconds > self::MAX_DURATION_SECONDS) {
            return [
                'success'     => false,
                'status_code' => 422,
                'message'     => __('مدة الستوري يجب ألا تتجاوز 60 ثانية.'),
            ];
        }

        $finalDuration = $durationSeconds ?? $detectedDuration ?? ($isImage ? self::IMAGE_DURATION_SECONDS : 15);

        // 3. Validate size limits, compress images if applicable, and store onto public/R2 disk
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

        $processed = $this->compression->processUploadedFile($file, 'standard');
        $targetDisk = $this->storageConfig->publicDisk();
        $storageFolder = "stories/{$clinicId}";
        $safeName = \Illuminate\Support\Str::random(40).($processed['extension'] !== '' ? '.'.$processed['extension'] : '');
        $storedPath = $storageFolder.'/'.$safeName;
        $putOptions = $targetDisk === 'r2_public'
            ? [
                'visibility' => 'public',
                'CacheControl' => 'public, max-age=86400',
                'ContentType' => $processed['mime_type'] ?: 'video/mp4',
            ]
            : ['visibility' => 'public'];

        if ($processed['bytes'] === null) {
            $realPath = $file->getRealPath();
            $storedOk = false;
            if ($realPath && is_file($realPath) && (@filesize($realPath) ?: 0) > 0) {
                $stream = @fopen($realPath, 'rb');
                if (is_resource($stream)) {
                    try {
                        $storedOk = (bool) Storage::disk($targetDisk)->writeStream($storedPath, $stream, $putOptions);
                    } finally {
                        fclose($stream);
                    }
                }
            }
            if (! $storedOk) {
                $pathResult = $file->storeAs($storageFolder, $safeName, ['disk' => $targetDisk] + $putOptions);
                $storedOk = is_string($pathResult) && $pathResult !== '';
                if ($storedOk) {
                    $storedPath = $pathResult;
                }
            }
        } else {
            $storedOk = Storage::disk($targetDisk)->put($storedPath, $processed['bytes'], $putOptions);
        }

        if (! $storedOk) {
            return [
                'success'     => false,
                'status_code' => 500,
                'message'     => __('فشل رفع ملف الستوري إلى وحدة التخزين.'),
            ];
        }

        // 4. Calculate uploaded_at and expires_at using Super Admin setting
        $uploadedAt = now();
        $expiresAt  = $uploadedAt->copy()->addHours($this->storageConfig->storyExpirationHours());

        // 5. Create database record (clean up uploaded file if DB write fails)
        try {
            $story = Story::create([
                'clinic_id'        => $clinicId,
                'branch_id'        => $branchId,
                'title'            => $data['title'] ?? null,
                'title_en'         => \App\Support\LocalizationSanitizer::nullableString($data['title_en'] ?? null),
                'video_path'       => $storedPath,
                'duration_seconds' => $finalDuration,
                'views_count'      => 0,
                'likes_count'      => 0,
                'uploaded_at'      => $uploadedAt,
                'expires_at'       => $expiresAt,
            ]);
        } catch (\Throwable $e) {
            try {
                Storage::disk($targetDisk)->delete($storedPath);
            } catch (\Throwable) {
            }
            throw $e;
        }

        $story->load('branch:id,name,name_en');

        $this->ledger->recordUpload(
            category: 'story',
            disk: $targetDisk,
            path: $storedPath,
            storedSizeBytes: $processed['stored_size'],
            originalSizeBytes: $processed['original_size'],
            clinicId: $clinicId,
            mimeType: $processed['mime_type'],
            entityType: Story::class,
            entityId: (int) $story->id
        );

        if (str_starts_with($processed['mime_type'], 'video/')
            && $this->storageConfig->isFfmpegEnabled()
            && $this->compression->isFfmpegAvailable()) {
            try {
                CompressVideoJob::dispatch(
                    modelClass: Story::class,
                    modelId: (int) $story->id,
                    pathColumn: 'video_path',
                    disk: $targetDisk,
                    path: $storedPath,
                    category: 'story',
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
            'message'     => __('تم نشر ستوري العيادة بنجاح وصلاحيتها 24 ساعة.'),
            'data'        => new StoryResource($story),
        ];
    }

    /**
     * Delete a story manually.
     */
    public function deleteStory(int $clinicId, int $storyId): array
    {
        $story = Story::where('clinic_id', $clinicId)->where('id', $storyId)->first();

        if (! $story) {
            return [
                'success'     => false,
                'status_code' => 404,
                'error_code'  => 404,
                'message'     => __('الستوري المطلوبة غير موجودة أو غير تابعة لهذه العيادة.'),
            ];
        }

        $this->deleteStoryFile((string) $story->video_path);

        $story->delete();

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => __('تم حذف الستوري بنجاح.'),
        ];
    }

    /**
     * Cron Job / Command Handler: Delete expired stories (> 24 hours) with storage cleanup.
     *
     * @return array{deleted: int, failed: int, total: int}
     */
    public function deleteExpiredStories(): array
    {
        $this->storageConfig->applyRuntimeConfig();
        $deletedCount = 0;
        $failedCount = 0;
        $totalCount = 0;

        Story::where('expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($expiredStories) use (&$deletedCount, &$failedCount, &$totalCount): void {
                $totalCount += $expiredStories->count();

                foreach ($expiredStories as $story) {
                    $deletedFromStorage = false;

                    for ($attempt = 1; $attempt <= 3; $attempt++) {
                        if ($this->deleteStoryFile((string) $story->video_path)) {
                            $deletedFromStorage = true;
                            break;
                        }

                        usleep(100000);
                    }

                    if ($deletedFromStorage) {
                        $story->delete();
                        $deletedCount++;
                    } else {
                        Log::warning("StoryService: Failed to delete expired story file from storage: [ID: {$story->id}, Path: {$story->video_path}]");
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

    public function deleteStoryFile(string $path): bool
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
                Log::warning("StoryService::deleteStoryFile error on disk [{$disk}]: ".$e->getMessage());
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

        $buffer = @fread($handle, 2 * 1024 * 1024);
        @fclose($handle);

        if (! $buffer) {
            return null;
        }

        $pos = strpos($buffer, 'mvhd');
        if ($pos === false || strlen($buffer) < $pos + 28) {
            return null;
        }

        $offset = $pos + 4;
        $version = ord($buffer[$offset]);

        if ($version === 0 && strlen($buffer) >= $offset + 20) {
            $timescaleData = substr($buffer, $offset + 12, 4);
            $durationData  = substr($buffer, $offset + 16, 4);

            $timescale = unpack('N', $timescaleData)[1] ?? 0;
            $duration  = unpack('N', $durationData)[1] ?? 0;

            if ($timescale > 0) {
                return (int) round($duration / $timescale);
            }
        } elseif ($version === 1 && strlen($buffer) >= $offset + 32) {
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
