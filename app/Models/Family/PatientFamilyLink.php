<?php

namespace App\Models\Family;

use App\Traits\BelongsToCentral;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Models\PatientGlobalProfile;

/**
 * A guardian account managing a family member's profile.
 */
class PatientFamilyLink extends Model
{
    use BelongsToCentral;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_REMOVED = 'removed';

    public const RELATIONSHIPS = [
        'father', 'mother', 'son', 'daughter', 'husband', 'wife',
        'brother', 'sister', 'grandfather', 'grandmother', 'other',
    ];

    protected $table = 'patient_family_links';

    protected static function booted(): void
    {
        // Who manages whom changed: forget the lookups made earlier in this request.
        static::saved(fn () => \App\Support\Family\FamilyAccess::flush());
        static::deleted(fn () => \App\Support\Family\FamilyAccess::flush());
    }

    protected $fillable = [
        'guardian_profile_id', 'member_profile_id', 'relationship', 'status',
        'member_independent_at', 'guardian_sees_medical', 'id_reminder_sent_at',
    ];

    protected $casts = [
        'member_independent_at' => 'datetime',
        'guardian_sees_medical' => 'boolean',
        'id_reminder_sent_at' => 'datetime',
    ];

    public function guardian()
    {
        return $this->belongsTo(PatientGlobalProfile::class, 'guardian_profile_id');
    }

    public function member()
    {
        return $this->belongsTo(PatientGlobalProfile::class, 'member_profile_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function isIndependent(): bool
    {
        return $this->member_independent_at !== null;
    }

    /** The guardian may see the member's medical file, prescriptions and results. */
    public function guardianSeesMedical(): bool
    {
        return ! $this->isIndependent() || $this->guardian_sees_medical;
    }

    public static function relationshipLabel(?string $key): string
    {
        return match ($key) {
            'father' => __('أب'),
            'mother' => __('أم'),
            'son' => __('ابن'),
            'daughter' => __('ابنة'),
            'husband' => __('زوج'),
            'wife' => __('زوجة'),
            'brother' => __('أخ'),
            'sister' => __('أخت'),
            'grandfather' => __('جد'),
            'grandmother' => __('جدة'),
            default => __('فرد من العائلة'),
        };
    }
}
