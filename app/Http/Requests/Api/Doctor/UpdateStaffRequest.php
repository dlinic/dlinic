<?php

namespace App\Http\Requests\Api\Doctor;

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
        return $user && $user->staff_type === 'doctor';
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $clinicId = $this->user()->clinic_id;
        $staffId = $this->route('staff'); // Assuming route parameter is {staff}

        return [
            'name' => 'required|string|max:255',
            'phone' => [
                'required',
                'string',
                // Unique in clinic_staff but ignore current staff member
                Rule::unique('clinic_staff', 'phone')->ignore($staffId),
                // Unique in patients for the same clinic (if any patient has this number, it must be unique)
                Rule::unique('patients', 'phone')->where(function ($query) use ($clinicId) {
                    return $query->where('clinic_id', $clinicId);
                }),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                // Unique in clinic_staff but ignore current staff
                Rule::unique('clinic_staff', 'email')->ignore($staffId),
                // Unique in patients for the same clinic
                Rule::unique('patients', 'email')->where(function ($query) use ($clinicId) {
                    return $query->where('clinic_id', $clinicId);
                }),
            ],
            'password' => 'nullable|string|min:6',
            'staff_type' => 'required|string|in:secretary,nurse',
            'role_id' => [
                'required',
                'integer',
                Rule::exists('roles', 'id')->where(function ($query) use ($clinicId) {
                    return $query->where('clinic_id', $clinicId);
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
        ];
    }

    /**
     * Custom error messages.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'اسم الموظف إجباري.',
            'phone.required' => 'رقم الجوال إلزامي.',
            'phone.unique' => 'رقم الجوال مسجل بالفعل لطاقم آخر في النظام أو مريض في هذه العيادة.',
            'email.unique' => 'البريد الإلكتروني مسجل بالفعل لطاقم آخر في النظام أو مريض في هذه العيادة.',
            'email.email' => 'صيغة البريد الإلكتروني غير صالحة.',
            'password.min' => 'كلمة المرور يجب ألا تقل عن 6 أحرف.',
            'staff_type.required' => 'نوع الموظف إلزامي.',
            'staff_type.in' => 'نوع الموظف يجب أن يكون إما سكرتيرة (secretary) أو تمريض (nurse).',
            'role_id.required' => 'الدور (Role) المرتبط بالموظف إلزامي.',
            'role_id.exists' => 'الدور المختار غير صالح أو لا ينتمي لعيادتك.',
            'branch_ids.array' => 'قائمة الفروع غير صالحة.',
            'branch_ids.*.exists' => 'بعض الفروع المحددة غير صالحة أو لا تنتمي للعيادة.',
        ];
    }
}
