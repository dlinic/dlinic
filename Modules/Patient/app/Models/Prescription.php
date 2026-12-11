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

class Prescription extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'prescriptions';

    protected $fillable = [
        'clinic_id',
        'patient_id',
        'doctor_id',
        'source',
        'appointment_id',
        'video_call_id',
        'title',
        'prescription_date',
        'file_path',
        'file_name',
        'file_type',
        'file_size',
        'notes',
        'is_refillable',
        'refills_allowed',
        'refills_used',
    ];

    protected $casts = [
        'prescription_date' => 'date',
        'file_size'         => 'integer',
        'is_refillable'     => 'boolean',
        'refills_allowed'   => 'integer',
        'refills_used'      => 'integer',
    ];

    protected $appends = [
        'file_url',
        'formatted_file_size',
    ];

    /**
     * Doctor-issued prescriptions keep their details as JSON in notes. This gives the
     * medicine list and the doctor's notes as plain text; other notes are returned as they are.
     */
    public function readableNotes(): string
    {
        $raw = (string) $this->notes;
        $data = json_decode($raw, true);
        if (! is_array($data)) {
            return $raw;
        }

        $summary = trim((string) ($data['text_summary'] ?? ''));

        return $summary !== '' ? $summary : trim((string) ($data['general_notes'] ?? ''));
    }

    /**
     * The medicines of a clinic-written prescription (name, dose, frequency, duration,
     * instructions), empty for an uploaded file.
     */
    public function medicationsList(): array
    {
        $data = json_decode((string) $this->notes, true);
        if (! is_array($data) || ! is_array($data['medications'] ?? null)) {
            return [];
        }

        $list = [];
        foreach ($data['medications'] as $med) {
            if (! is_array($med) || trim((string) ($med['name'] ?? '')) === '') {
                continue;
            }
            $list[] = [
                'name' => trim((string) $med['name']),
                'dose' => trim((string) ($med['dose'] ?? '')),
                'frequency' => trim((string) ($med['frequency'] ?? '')),
                'duration' => trim((string) ($med['duration'] ?? '')),
                'instructions' => trim((string) ($med['instructions'] ?? '')),
            ];
        }

        return $list;
    }

    /** How many medicines are listed (at least 1 for an uploaded file). */
    public function medicationsCount(): int
    {
        $data = json_decode((string) $this->notes, true);
        if (is_array($data) && is_array($data['medications'] ?? null)) {
            return max(1, count(array_filter($data['medications'], fn ($med) => is_array($med) && ! empty($med['name']))));
        }

        return max(1, count(array_filter(explode("\n", (string) $this->notes))));
    }

    /**
     * العلاقة: الروشتة تابعة لمريض.
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id')->withTrashed();
    }

    /**
     * العلاقة: الروشتة صادرة من طبيب العيادة.
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(ClinicStaff::class, 'doctor_id');
    }

    /**
     * العلاقة: الروشتة تابعة لعيادة محددة.
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class, 'clinic_id');
    }

    /**
     * Relationship: Prescription belongs to an Appointment.
     */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(\Modules\Appointment\Models\Appointment::class, 'appointment_id');
    }

    /**
     * Relationship: Prescription belongs to a Telehealth VideoCall.
     */
    public function videoCall(): BelongsTo
    {
        return $this->belongsTo(\Modules\VideoCall\Models\VideoCall::class, 'video_call_id');
    }

    /**
     * العلاقة: طلبات إعادة صرف هذه الروشتة.
     */
    public function refillRequests()
    {
        return $this->hasMany(\Modules\Patient\Models\MedicationRefillRequest::class, 'prescription_id');
    }

    /**
     * رابط الوصول للملف المرفوع.
     */
    public function getFileUrlAttribute(): ?string
    {
        if (! $this->file_path) {
            return null;
        }

        if (\Illuminate\Support\Facades\Route::has('mobile.profile.prescriptions.download')) {
            return route('mobile.profile.prescriptions.download', ['id' => $this->id]);
        }

        if (\Illuminate\Support\Facades\Route::has('patient.prescriptions.download')) {
            return route('patient.prescriptions.download', ['id' => $this->id]);
        }

        return null;
    }

    /**
     * حجم الملف بصيغة سهلة القراءة (مثل: 1.5 MB).
     */
    public function getFormattedFileSizeAttribute(): string
    {
        return app(FileService::class)->formatFileSize($this->file_size ?? 0);
    }
}
