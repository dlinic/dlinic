<?php

declare(strict_types=1);

namespace Modules\Patient\Models;

use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use App\Services\FileService;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabReport extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'lab_reports';

    protected $fillable = [
        'clinic_id',
        'patient_id',
        'doctor_id',
        'source',
        'title',
        'lab_name',
        'report_date',
        'status',
        'file_path',
        'file_name',
        'file_type',
        'file_size',
        'notes',
    ];

    protected $casts = [
        'report_date' => 'date',
        'file_size'   => 'integer',
        'notes'       => \App\Casts\EncryptedText::class,
    ];

    protected $appends = [
        'file_url',
        'formatted_file_size',
    ];

    /**
     * Relationship: Report belongs to a Patient.
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id')->withTrashed();
    }

    /**
     * Relationship: Report belongs to a Doctor (ClinicStaff).
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(ClinicStaff::class, 'doctor_id');
    }

    /**
     * Relationship: Report belongs to a Clinic.
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class, 'clinic_id');
    }

    /**
     * Get accessible public URL for the file.
     */
    public function getFileUrlAttribute(): ?string
    {
        if (! $this->file_path) {
            return null;
        }

        if (\Illuminate\Support\Facades\Route::has('mobile.profile.lab-reports.download')) {
            return route('mobile.profile.lab-reports.download', ['id' => $this->id]);
        }

        if (\Illuminate\Support\Facades\Route::has('patient.lab-reports.download')) {
            return route('patient.lab-reports.download', ['id' => $this->id]);
        }

        return null;
    }

    /**
     * Get human-readable file size (e.g. 1.8 MB).
     */
    public function getFormattedFileSizeAttribute(): string
    {
        return app(FileService::class)->formatFileSize($this->file_size ?? 0);
    }
}
