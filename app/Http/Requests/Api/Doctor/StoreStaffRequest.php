<?php

namespace App\Http\Requests\Api\Doctor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStaffRequest extends FormRequest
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

        return [
            'name' => 'required|string|max:255',
            'phone' => [
                'required',
                'string',
                // Rule 1: Globally unique in clinic_staff (since phone is the login key and has DB unique constraint)
                'unique:clinic_staff,phone',
                // Rule 2: Cannot be duplicated in patients for the same clinic
                Rule::unique('patients', 'phone')->where(function ($query) use ($clinicId) {
                    return $query->where('clinic_id', $clinicId);
                }),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                // Rule 1: Globally unique in clinic_staff
                'unique:clinic_staff,email',
                // Rule 2: Cannot be duplicated in patients for the same clinic
                Rule::unique('patients', 'email')->where(function ($query) use ($clinicId) {
                    return $query->where('clinic_id', $clinicId);
                }),
            ],
            'password' => 'required|string|min:6',
            'staff_type' => 'required|string|in:secretary,nurse',
            'role_id' => [
                'required',
                'integer',
                // Role must belong to the doctor's clinic
                Rule::exists('roles', 'id')->where(function ($query) use ($clinicId) {
                    return $query->where('clinic_id', $clinicId);
                }),
            ],
            'branch_ids' => 'nullable|array',
            'branch_ids.*' => [
                'required',
                'integer',
                // Branches must belong to the doctor's clinic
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
            'name.required' => 'اسم الموظف إجاري.',
            'phone.required' => 'رقم الجوال إلزامي.',
            'phone.unique' => 'رقم الجوال مسجل بالفعل لطاقم آخر في النظام أو مريض في هذه العيادة.',
            'email.unique' => 'البريد الإلكتروني مسجل بالفعل لطاقم آخر في النظام أو مريض في هذه العيادة.',
            'email.email' => 'صيغة البريد الإلكتروني غير صالحة.',
            'password.required' => 'كلمة المرور مطلوبة.',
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
