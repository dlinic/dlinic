<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use App\Models\ClinicStaff;
use App\Models\Patient;

class UniqueAcrossStaffAndPatients implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $clinicId = request('clinic_id');

        if (!$clinicId) {
            return;
        }

        $existsInStaff = ClinicStaff::where('clinic_id', $clinicId)
            ->where(fn($q) => $q->where('email', $value)->orWhere('phone', $value))
            ->exists();

        $existsInPatients = Patient::where('clinic_id', $clinicId)
            ->where(fn($q) => $q->where('phone', $value))
            ->exists();

        if ($existsInStaff || $existsInPatients) {
            $fail('The ' . $attribute . ' is already registered in this clinic.');
        }
    }
}
