<?php

namespace App\Http\Requests\Api\Auth;

use Illuminate\Foundation\Http\FormRequest;

class CompletePatientProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $clinicId = $this->user()->clinic_id;
        $patientId = $this->user()->id;

        return [
            'name' => 'required|string|max:255',
            'email' => [
                'nullable',
                'email',
                'max:255',
                new \App\Rules\UniqueAcrossStaffAndPatients($clinicId, $patientId, \App\Models\Patient::class),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'الاسم مطلوب.',
            'email.email' => 'البريد الإلكتروني يجب أن يكون صالحاً.',
        ];
    }
}
