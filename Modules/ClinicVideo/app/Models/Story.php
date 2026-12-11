<?php

declare(strict_types=1);

namespace Modules\ClinicVideo\Models;

use Modules\Clinic\Models\Branch;
use App\Models\Clinic;
use Modules\Patient\Models\Patient;
use App\Traits\BelongsToTenant;
use App\Traits\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Story extends Model
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\ClinicVideo\Database\Factories\StoryFactory::new();
    }

    use HasFactory, BelongsToTenant, HasLocalizedAttributes;

    protected $table = 'stories';

    protected $fillable = [
        'clinic_id',
        'branch_id',
        'title',
        'title_en',
        'video_path',
        'duration_seconds',
        'views_count',
        'likes_count',
        'uploaded_at',
        'expires_at',
        'moderation_status',
        'moderation_reason',
    ];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['title'];

    protected $casts = [
        'duration_seconds' => 'integer',
        'views_count'      => 'integer',
        'likes_count'      => 'integer',
        'uploaded_at'      => 'datetime',
        'expires_at'       => 'datetime',
    ];

    protected $appends = [
        'video_url',
        'media_type',
        'is_expired',
        'remaining_seconds',
        'remaining_hours',
    ];

    protected static function booted(): void
    {
        static::saved(static function (): void {
            \Modules\ClinicVideo\Services\ContentModerationService::forgetStatsCache();
        });

        static::deleted(static function (): void {
            \Modules\ClinicVideo\Services\ContentModerationService::forgetStatsCache();
        });
    }

    /**
     * Get accessible public URL for the story video.
     */
    public function getVideoUrlAttribute(): ?string
    {
        if (! $this->video_path) {
            return null;
        }

        if (str_starts_with($this->video_path, 'http://') || str_starts_with($this->video_path, 'https://')) {
            return $this->video_path;
        }

        $storageConfig = app(\App\Services\Storage\StorageConfigService::class);
        if ($storageConfig->publicDisk() === 'r2_public' && ! $storageConfig->publicFileExists($this->video_path, 'public')) {
            return $storageConfig->publicUrl($this->video_path, 'r2_public');
        }

        return Storage::disk('public')->url($this->video_path);
    }

    /**
     * 'image' for a photo story, 'video' otherwise (read from the stored file's extension).
     */
    public function getMediaTypeAttribute(): string
    {
        $ext = strtolower(pathinfo(parse_url((string) $this->video_path, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'], true) ? 'image' : 'video';
    }

    /**
     * Check if story is expired (exceeded 24 hours).
     */
    public function getIsExpiredAttribute(): bool
    {
        return $this->expires_at ? $this->expires_at->isPast() : false;
    }

    /**
     * Remaining seconds before 24-hour expiry.
     */
    public function getRemainingSecondsAttribute(): int
    {
        if (! $this->expires_at) {
            return 0;
        }

        return max(0, (int) now()->diffInSeconds($this->expires_at, false));
    }

    /**
     * Remaining hours before 24-hour expiry.
     */
    public function getRemainingHoursAttribute(): float
    {
        if (! $this->expires_at) {
            return 0;
        }

        $minutes = now()->diffInMinutes($this->expires_at, false);
        return max(0, round($minutes / 60, 1));
    }

    /**
     * Check if current patient liked this story.
     */
    public function getIsLikedAttribute(): bool
    {
        if (array_key_exists('is_liked', $this->attributes)) {
            return (bool) $this->attributes['is_liked'];
        }

        $user = auth()->user();
        if ($user instanceof Patient) {
            return $this->likes()->where('patient_id', $user->id)->exists();
        }

        return false;
    }

    /**
     * Check if current patient viewed this story.
     */
    public function getIsViewedAttribute(): bool
    {
        if (array_key_exists('is_viewed', $this->attributes)) {
            return (bool) $this->attributes['is_viewed'];
        }

        $user = auth()->user();
        if ($user instanceof Patient) {
            return $this->views()->where('patient_id', $user->id)->exists();
        }

        return false;
    }

    /**
     * Scope to active stories only (within 24 hours).
     */
    public function scopeActive($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
        })->where(function ($q) {
            $q->whereNull('moderation_status')
              ->orWhere('moderation_status', '!=', 'banned');
        });
    }

    /**
     * Scope to attach is_liked and is_viewed booleans for a patient without N+1.
     */
    public function scopeWithPatientInteractions($query, ?int $patientId)
    {
        if (! $patientId) {
            return $query;
        }

        return $query->withExists([
            'likes as is_liked' => function ($q) use ($patientId) {
                $q->where('patient_id', $patientId);
            },
            'views as is_viewed' => function ($q) use ($patientId) {
                $q->where('patient_id', $patientId);
            },
        ]);
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function likes(): HasMany
    {
        return $this->hasMany(StoryLike::class, 'story_id');
    }

    public function views(): HasMany
    {
        return $this->hasMany(StoryView::class, 'story_id');
    }
}
