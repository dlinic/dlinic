<?php

namespace Modules\ClinicVideo\Models;

use App\Models\Clinic;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VideoCategory extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'video_categories';

    protected $fillable = [
        'clinic_id',
        'name',
    ];

    /**
     * Relationship: VideoCategory belongs to Clinic.
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Relationship: VideoCategory has many ClinicVideos.
     */
    public function videos(): HasMany
    {
        return $this->hasMany(ClinicVideo::class, 'video_category_id');
    }
}
