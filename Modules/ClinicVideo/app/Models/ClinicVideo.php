<?php

namespace Modules\ClinicVideo\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Clinic;
use App\Models\Branch;

class ClinicVideo extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'clinic_videos';

    protected $fillable = [
        'clinic_id',
        'branch_id',
        'video_path',
        'description',
        'duration_seconds',
        'uploaded_at',
        'expires_at',
    ];

    protected $casts = [
        'duration_seconds' => 'integer',
        'uploaded_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    protected $appends = [
        'video_url',
        'is_expired',
    ];

    /**
     * Get accessible public URL for the video.
     */
    public function getVideoUrlAttribute(): ?string
    {
        if (! $this->video_path) {
            return null;
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->url($this->video_path);
    }

    /**
     * Check if the video is currently expired.
     */
    public function getIsExpiredAttribute(): bool
    {
        return $this->expires_at ? $this->expires_at->isPast() : false;
    }

    /**
     * Scope a query to only include active (non-expired) videos.
     */
    public function scopeActive($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
        });
    }

    /**
     * Relationship: ClinicVideo belongs to Clinic.
     */
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Relationship: ClinicVideo belongs to Branch.
     */
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
