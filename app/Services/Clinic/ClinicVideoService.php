<?php

declare(strict_types=1);

namespace App\Services\Clinic;

use App\Models\Branch;
use App\Models\ClinicFeature;
use App\Models\ClinicVideo;
use App\Models\Feature;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ClinicVideoService
{
    public const FEATURE_KEY = 'clinic-stories-video';
    public const MAX_VIDEOS_PER_WEEK = 3;
    public const MAX_DURATION_SECONDS = 60;
    public const EXPIRATION_DAYS = 7;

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
    public function listVideos(int $clinicId, ?int $branchId = null, bool $onlyActive = true): Collection
    {
        $query = ClinicVideo::with('branch:id,name,phone')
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
    public function findVideoForClinic(int $clinicId, int $videoId): ?ClinicVideo
    {
        return ClinicVideo::with('branch:id,name,phone')
            ->where('clinic_id', $clinicId)
            ->where('id', $videoId)
            ->first();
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
     * @param  array{branch_id?: ?int, description?: ?string, duration_seconds?: ?int}  $data
     */
    public function storeVideo(int $clinicId, array $data, UploadedFile $file): array
    {
        // 1. Check feature flag
        if (! $this->isFeatureEnabled($clinicId)) {
            return [
                'success'     => false,
                'status_code' => 403,
                'message'     => 'ميزة الفيديوهات التعريفية القصيرة غير مفعّلة لهذه العيادة.',
            ];
        }

        // 2. Check 3-videos-per-7-days quota
        $recentCount = $this->getRecentUploadsCount($clinicId);
        if ($recentCount >= self::MAX_VIDEOS_PER_WEEK) {
            return [
                'success'     => false,
                'status_code' => 422,
                'message'     => 'تم الوصول إلى الحد الأقصى المسموح به (3 فيديوهات خلال 7 أيام) للعيادة.',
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
                    'message'     => 'الفرع المحدد غير موجود أو لا ينتمي إلى هذه العيادة.',
                ];
            }
        }

        // 4. Inspect / validate video duration (max 60 seconds)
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
                'message'     => 'مدة الفيديو يجب ألا تتجاوز 60 ثانية.',
            ];
        }

        $finalDuration = $durationSeconds ?? $detectedDuration ?? 1;

        // 5. Store file on public disk under clinic directory
        $storageFolder = "clinic_videos/{$clinicId}";
        $storedPath = $file->store($storageFolder, 'public');

        if (! $storedPath) {
            return [
                'success'     => false,
                'status_code' => 500,
                'message'     => 'فشل رفع ملف الفيديو إلى وحدة التخزين.',
            ];
        }

        // 6. Calculate uploaded_at and expires_at (uploaded_at + 7 days)
        $uploadedAt = now();
        $expiresAt  = $uploadedAt->copy()->addDays(self::EXPIRATION_DAYS);

        // 7. Save to database
        $clinicVideo = ClinicVideo::create([
            'clinic_id'        => $clinicId,
            'branch_id'        => $branchId,
            'video_path'       => $storedPath,
            'description'      => $data['description'] ?? null,
            'duration_seconds' => $finalDuration,
            'uploaded_at'      => $uploadedAt,
            'expires_at'       => $expiresAt,
        ]);

        $clinicVideo->load('branch:id,name,phone');

        return [
            'success'     => true,
            'status_code' => 201,
            'message'     => 'تم رفع وحفظ فيديو العيادة بنجاح.',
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
                'message'     => 'الفيديو المطلوب غير موجود أو غير تابع لهذه العيادة.',
            ];
        }

        // Delete from storage
        if ($video->video_path && Storage::disk('public')->exists($video->video_path)) {
            Storage::disk('public')->delete($video->video_path);
        }

        $video->delete();

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => 'تم حذف الفيديو بنجاح.',
        ];
    }

    /**
     * Daily Cron Job Handler: Delete expired videos with retry mechanism on storage failure.
     *
     * @return array{deleted: int, failed: int, total: int}
     */
    public function deleteExpiredVideos(): array
    {
        $expiredVideos = ClinicVideo::where('expires_at', '<=', now())->get();
        $deletedCount = 0;
        $failedCount = 0;

        foreach ($expiredVideos as $video) {
            $deletedFromStorage = false;

            // Retry up to 3 times if file deletion from storage fails
            for ($attempt = 1; $attempt <= 3; $attempt++) {
                if (empty($video->video_path) || ! Storage::disk('public')->exists($video->video_path)) {
                    $deletedFromStorage = true;
                    break;
                }

                if (Storage::disk('public')->delete($video->video_path)) {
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

        return [
            'deleted' => $deletedCount,
            'failed'  => $failedCount,
            'total'   => $expiredVideos->count(),
        ];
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
