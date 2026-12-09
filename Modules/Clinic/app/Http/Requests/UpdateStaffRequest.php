<?php

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStaffRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        if (!$user) {
            return false;
        }

        if ($user->staff_type === 'doctor') {
            return true;
        }

        return (bool) ($user->role && $user->role->permissions()
            ->whereIn('key', ['manage_staff', 'manage_clinic_settings'])
            ->where('is_active', true)
            ->exists());
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('staff_type') && strtolower($this->staff_type) === 'nursing') {
            $this->merge(['staff_type' => 'nurse']);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $clinicId = $this->user()->clinic_id;
        $staffId = $this->route('staff') ?: $this->route('id');

        $isPatch = $this->isMethod('PATCH');
        $sometimes = $isPatch ? 'sometimes|' : '';

        return [
            'name' => "{$sometimes}required|string|max:255",
            'name_en' => 'nullable|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'specialty_en' => 'nullable|string|max:255',
            'bio_en' => 'nullable|string|max:2000',
            'phone' => [
                "{$sometimes}required",
                'string',
                Rule::unique('clinic_staff', 'phone')->where('clinic_id', $clinicId)->ignore($staffId),
                new \App\Rules\UniqueAcrossStaffAndPatients($clinicId, $staffId, \Modules\Clinic\Models\ClinicStaff::class),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('clinic_staff', 'email')->where('clinic_id', $clinicId)->ignore($staffId),
                new \App\Rules\UniqueAcrossStaffAndPatients($clinicId, $staffId, \Modules\Clinic\Models\ClinicStaff::class),
            ],
            'password' => 'nullable|string|min:6',
            'staff_type' => "{$sometimes}required|string|in:secretary,nurse,nursing",
            'role_id' => [
                "{$sometimes}required",
                'integer',
                // Role must belong to the doctor's clinic and cannot be a default system role (e.g. Doctor)
                Rule::exists('roles', 'id')->where(function ($query) use ($clinicId) {
                    return $query->where('clinic_id', $clinicId)
                                 ->where('is_default', false);
                }),
            ],
            'branch_ids' => 'nullable|array',
            'branch_ids.*' => [
                'required',
                'integer',
                Rule::exists('branches', 'id')->where(function ($query) use ($clinicId) {
                    return $query->where('clinic_id', $clinicId);
                }),
            ],
            'shift_start_time' => 'nullable|string',
            'shift_end_time'   => 'nullable|string',
            'shift_days'       => 'nullable|array',
            'shift_days.*'     => 'string',
        ];
    }

    /**
     * Custom error messages.
     */
    public function messages(): array
    {
        return [
            'name.required' => __('اسم الموظف إجباري.'),
            'phone.required' => __('رقم الجوال إلزامي.'),
            'phone.unique' => __('رقم الجوال مسجل بالفعل لطاقم آخر في النظام أو مريض في هذه العيادة.'),
            'email.unique' => __('البريد الإلكتروني مسجل بالفعل لطاقم آخر في النظام أو مريض في هذه العيادة.'),
            'email.email' => __('صيغة البريد الإلكتروني غير صالحة.'),
            'password.min' => __('كلمة المرور يجب ألا تقل عن 6 أحرف.'),
            'staff_type.required' => __('نوع الموظف إلزامي.'),
            'staff_type.in' => __('نوع الموظف يجب أن يكون إما سكرتيرة (secretary) أو تمريض (nurse).'),
            'role_id.required' => __('الدور (Role) المرتبط بالموظف إلزامي.'),
            'role_id.exists' => __('الدور المختار غير صالح أو لا ينتمي لعيادتك أو أنه دور نظام افتراضي لا يمكن إسناده للطاقم.'),
            'branch_ids.array' => __('قائمة الفروع غير صالحة.'),
            'branch_ids.*.exists' => __('بعض الفروع المحددة غير صالحة أو لا تنتمي للعيادة.'),
        ];
    }
}
