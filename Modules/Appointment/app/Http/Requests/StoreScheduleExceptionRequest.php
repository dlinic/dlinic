<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreScheduleExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'branch_id'       => ['required', 'integer', 'exists:branches,id'],
            'clinic_staff_id' => ['nullable', 'integer', 'exists:clinic_staff,id'],
            'date'            => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'is_closed'       => ['required', 'boolean'],
            'start_time'      => ['required_if:is_closed,false', 'nullable', 'date_format:H:i'],
            'end_time'        => ['required_if:is_closed,false', 'nullable', 'date_format:H:i', 'after:start_time'],
            'capacity'        => ['nullable', 'integer', 'min:1'],
            'reason'          => ['nullable', 'string', 'max:255'],
            'reason_en'       => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'branch_id.required' => __('حقل الفرع مطلوب.'),
            'branch_id.exists'   => __('الفرع المحدد غير موجود.'),
            'date.required'      => __('حقل التاريخ مطلوب.'),
            'is_closed.required' => __('حقل حالة الإغلاق مطلوب.'),
        ];
    }
}
