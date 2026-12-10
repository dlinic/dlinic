<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use App\Models\ClinicStaff;
use App\Models\Patient;

class UniqueAcrossStaffAndPatients implements ValidationRule
{
    protected $clinicId;
    protected $ignoreId;
    protected $ignoreType;

    /**
     * Create a new rule instance.
     *
     * @param mixed $clinicId
     * @param mixed $ignoreId
     * @param string|null $ignoreType
     */
    public function __construct($clinicId = null, $ignoreId = null, ?string $ignoreType = null)
    {
        $this->clinicId = $clinicId ?: request('clinic_id');
        $this->ignoreId = $ignoreId;
        $this->ignoreType = $ignoreType;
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

        $isStaffIgnore = $this->ignoreId && in_array($this->ignoreType, [
            ClinicStaff::class,
            \Modules\Clinic\Models\ClinicStaff::class,
        ], true);

        $isPatientIgnore = $this->ignoreId && in_array($this->ignoreType, [
            Patient::class,
            \Modules\Patient\Models\Patient::class,
        ], true);

        // Check if value exists in clinic_staff (email or phone) for this clinic
        $existsInStaff = ClinicStaff::where('clinic_id', $this->clinicId)
            ->where(function ($query) use ($value) {
                $query->where('email', $value)->orWhere('phone', $value);
            })
            ->when($isStaffIgnore, function ($query) {
                $query->where('id', '!=', $this->ignoreId);
            })
            ->exists();

        // Check if value exists in patients (email or phone) for this clinic
        $existsInPatients = Patient::where('clinic_id', $this->clinicId)
            ->where(function ($query) use ($value) {
                $query->where('email', $value)->orWhere('phone', $value);
            })
            ->when($isPatientIgnore, function ($query) {
                $query->where('id', '!=', $this->ignoreId);
            })
            ->exists();

        if ($existsInStaff || $existsInPatients) {
            $fail(__('قيمة حقل :attribute مستخدمة بالفعل في هذا المركز الطبي.', ['attribute' => $attribute]));
        }
    }
}
