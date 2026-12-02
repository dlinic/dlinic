<?php

namespace Modules\Clinic\Models;

use App\Traits\BelongsToTenant;
use App\Traits\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff;

class DoctorCertificate extends Model
{
    use HasFactory, BelongsToTenant, HasLocalizedAttributes;

    protected $table = 'doctor_certificates';

    protected $fillable = [
        'clinic_id',
        'clinic_staff_id',
        'name',
        'name_en',
        'institution',
        'institution_en',
        'year',
    ];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['name', 'institution'];

    protected $casts = [
        'year' => 'integer',
    ];

    /**
     * Relationship: Certificate belongs to Clinic.
     */
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Relationship: Certificate belongs to Doctor (ClinicStaff).
     */
    public function doctor()
    {
        return $this->belongsTo(ClinicStaff::class, 'clinic_staff_id');
    }
}
