<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetScheduleRequest extends FormRequest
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
        ];
    }

    public function messages(): array
    {
        return [
            'branch_id.required' => 'حقل الفرع مطلوب.',
            'branch_id.exists'   => 'الفرع المحدد غير موجود.',
        ];
    }
}
