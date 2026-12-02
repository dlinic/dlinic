<?php

namespace Modules\ClinicVideo\Models;

use App\Models\Clinic;
use App\Traits\BelongsToTenant;
use App\Traits\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VideoCategory extends Model
{
    use HasFactory, BelongsToTenant, HasLocalizedAttributes;

    protected $table = 'video_categories';

    protected $fillable = [
        'clinic_id',
        'name',
        'name_en',
    ];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['name'];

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
