<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SwitchWorkspaceClinicRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'clinic_id' => ['required', 'integer', 'exists:clinics,id'],
            // A staff member proves they own the other clinic's account: the phone alone is not proof.
            'password' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'clinic_id.required' => __('معرّف العيادة (clinic_id) مطلوب.'),
            'clinic_id.integer'  => __('معرّف العيادة يجب أن يكون رقماً صحيحاً.'),
            'clinic_id.exists'   => __('العيادة المحددة غير موجودة.'),
        ];
    }

    public function attributes(): array
    {
        return [
            'clinic_id' => __('معرّف العيادة'),
        ];
    }
}
