<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateSlotsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'branch_id'         => ['required', 'integer', 'exists:branches,id'],
            'clinic_staff_id'   => ['nullable', 'integer', 'exists:clinic_staff,id'],
            'date'              => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'consultation_type' => ['nullable', 'string', 'in:in_clinic,video_call,online,video'],
        ];
    }

    public function messages(): array
    {
        return [
            'branch_id.required' => __('حقل الفرع مطلوب.'),
            'branch_id.exists'   => __('الفرع المحدد غير موجود.'),
            'date.required'      => __('حقل التاريخ مطلوب.'),
            'date.date_format'   => __('صيغة التاريخ غير صحيحة (Y-m-d).'),
            'date.after_or_equal'=> __('التاريخ يجب أن يكون اليوم أو في المستقبل.'),
        ];
    }
}
