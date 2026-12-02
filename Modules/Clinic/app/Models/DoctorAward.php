<?php

namespace Modules\Clinic\Models;

use App\Traits\BelongsToTenant;
use App\Traits\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff;

class DoctorAward extends Model
{
    use HasFactory, BelongsToTenant, HasLocalizedAttributes;

    protected $table = 'doctor_awards';

    protected $fillable = [
        'clinic_id',
        'clinic_staff_id',
        'title',
        'title_en',
        'organization',
        'organization_en',
        'year',
    ];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['title', 'organization'];

    protected $casts = [
        'year' => 'integer',
    ];

    /**
     * Relationship: Award belongs to Clinic.
     */
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Relationship: Award belongs to Doctor (ClinicStaff).
     */
    public function doctor()
    {
        return $this->belongsTo(ClinicStaff::class, 'clinic_staff_id');
    }
}
