<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use App\Models\ClinicStaff;
use App\Models\Patient;

class UniqueAcrossStaffAndPatients implements ValidationRule
{
    protected $clinicId;

    /**
     * Create a new rule instance.
     *
     * @param mixed $clinicId
     */
    public function __construct($clinicId = null)
    {
        $this->clinicId = $clinicId ?: request('clinic_id');
    }

    /**
     * Run the validation rule.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (empty($this->clinicId)) {
            // If clinic_id is missing, we cannot enforce cross-uniqueness.
            return;
        }

        // Check if value exists in clinic_staff (email or phone) for this clinic
        $existsInStaff = ClinicStaff::where('clinic_id', $this->clinicId)
            ->where(function ($query) use ($value) {
                $query->where('email', $value)->orWhere('phone', $value);
            })
            ->exists();

        // Check if value exists in patients (phone) for this clinic
        $existsInPatients = Patient::where('clinic_id', $this->clinicId)
            ->where('phone', $value)
            ->exists();

        if ($existsInStaff || $existsInPatients) {
            $fail('قيمة حقل ' . $attribute . ' مستخدمة بالفعل في هذا المركز الطبي.');
        }
    }
}
