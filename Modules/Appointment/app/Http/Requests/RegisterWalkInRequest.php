<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterWalkInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'patient_name' => ['required', 'string', 'max:100'],
            'patient_phone' => ['required', 'string', 'max:20'],
            'branch_id' => ['nullable', 'integer'],
            'clinic_staff_id' => ['nullable', 'integer'],
            'service_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
