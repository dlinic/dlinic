<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBranchScheduleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Authorization is verified via Sanctum + ensure.clinic.token + staff.permission middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'clinic_staff_id'              => ['nullable', 'integer', 'exists:clinic_staff,id'],
            'slot_duration'                => ['nullable', 'integer', 'min:5', 'max:240'],
            'working_days'                 => ['required', 'array', 'min:1'],
            'working_days.*.day'           => ['required', 'string'],
            'working_days.*.is_open'       => ['required', 'boolean'],
            'working_days.*.start_time'    => ['nullable', 'required_if:working_days.*.is_open,true'],
            'working_days.*.end_time'      => ['nullable', 'required_if:working_days.*.is_open,true'],
            'working_days.*.slot_duration' => ['nullable', 'integer', 'min:5', 'max:240'],
            'working_days.*.capacity'      => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'clinic_staff_id'              => 'معرف الطبيب',
            'slot_duration'                => 'مدة الكشف الافتراضية',
            'working_days'                 => 'جدول أيام الأسبوع',
            'working_days.*.day'           => 'اليوم',
            'working_days.*.is_open'       => 'حالة تفعيل اليوم',
            'working_days.*.start_time'    => 'وقت بداية الدوام',
            'working_days.*.end_time'      => 'وقت نهاية الدوام',
            'working_days.*.slot_duration' => 'مدة الكشف',
            'working_days.*.capacity'      => 'أقصى عدد كشوفات',
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'working_days.required'                 => 'يجب إرسال جدول أيام الأسبوع.',
            'working_days.array'                    => 'يجب أن يكون جدول الأيام مصفوفة صالحة.',
            'working_days.*.day.required'           => 'اسم اليوم مطلوب.',
            'working_days.*.is_open.required'       => 'يجب تحديد حالة اليوم (مفتوح أو عطلة).',
            'working_days.*.start_time.required_if' => 'وقت بداية الدوام مطلوب عندما يكون اليوم مفتوحاً.',
            'working_days.*.end_time.required_if'   => 'وقت نهاية الدوام مطلوب عندما يكون اليوم مفتوحاً.',
            'slot_duration.min'                     => 'مدة الكشف لا يمكن أن تقل عن 5 دقائق.',
        ];
    }
}
