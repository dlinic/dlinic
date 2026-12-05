<?php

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

class ClinicVideo extends Model
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\ClinicVideo\Database\Factories\ClinicVideoFactory::new();
    }

    use HasFactory, BelongsToTenant, HasLocalizedAttributes;

    protected $table = 'clinic_videos';

    protected $fillable = [
        'clinic_id',
        'branch_id',
        'video_category_id',
        'title',
        'title_en',
        'description',
        'description_en',
        'hashtags',
        'hashtags_en',
        'video_path',
        'duration_seconds',
        'views_count',
        'likes_count',
        'saves_count',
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
    protected array $localizable = ['title', 'description', 'hashtags'];

    protected $casts = [
        'duration_seconds' => 'integer',
        'views_count'      => 'integer',
        'likes_count'      => 'integer',
        'saves_count'      => 'integer',
        'hashtags'         => 'array',
        'hashtags_en'      => 'array',
        'uploaded_at'      => 'datetime',
        'expires_at'       => 'datetime',
    ];

    protected $appends = [
        'video_url',
        'is_expired',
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
     * Get accessible public URL for the video.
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
     * Check if the video is currently expired.
     */
    public function getIsExpiredAttribute(): bool
    {
        return $this->expires_at ? $this->expires_at->isPast() : false;
    }

    /**
     * Check if current patient liked this video.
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
     * Check if current patient saved this video to their playlist.
     */
    public function getIsSavedAttribute(): bool
    {
        if (array_key_exists('is_saved', $this->attributes)) {
            return (bool) $this->attributes['is_saved'];
        }

        $user = auth()->user();
        if ($user instanceof Patient) {
            return $this->saves()->where('patient_id', $user->id)->exists();
        }

        return false;
    }

    /**
     * Normalize hashtags on saving.
     */
    public function setHashtagsAttribute($value): void
    {
        if (is_null($value)) {
            $this->attributes['hashtags'] = json_encode([]);
            return;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $this->attributes['hashtags'] = json_encode(array_values($decoded), JSON_UNESCAPED_UNICODE);
                return;
            }

            // Split by comma or whitespace
            $items = preg_split('/[\s,]+/', trim($value), -1, PREG_SPLIT_NO_EMPTY);
            $this->attributes['hashtags'] = json_encode(array_values($items), JSON_UNESCAPED_UNICODE);
            return;
        }

        if (is_array($value)) {
            $this->attributes['hashtags'] = json_encode(array_values($value), JSON_UNESCAPED_UNICODE);
            return;
        }

        $this->attributes['hashtags'] = json_encode([]);
    }

    /**
     * Scope a query to only include active (non-expired) videos.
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
     * Scope to attach is_liked and is_saved booleans for a patient without N+1.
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
            'saves as is_saved' => function ($q) use ($patientId) {
                $q->where('patient_id', $patientId);
            },
        ]);
    }

    /**
     * Relationship: ClinicVideo belongs to Clinic.
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Relationship: ClinicVideo belongs to Branch.
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Relationship: ClinicVideo belongs to VideoCategory.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(VideoCategory::class, 'video_category_id');
    }

    /**
     * Relationship: ClinicVideo has many Likes.
     */
    public function likes(): HasMany
    {
        return $this->hasMany(ClinicVideoLike::class, 'clinic_video_id');
    }

    /**
     * Relationship: ClinicVideo has many Saves.
     */
    public function saves(): HasMany
    {
        return $this->hasMany(ClinicVideoSave::class, 'clinic_video_id');
    }

    /**
     * Relationship: ClinicVideo has many Views.
     */
    public function views(): HasMany
    {
        return $this->hasMany(ClinicVideoView::class, 'clinic_video_id');
    }
}
