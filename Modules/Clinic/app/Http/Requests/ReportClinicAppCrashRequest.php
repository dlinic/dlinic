<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReportClinicAppCrashRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('error_message')) {
            $this->merge([
                'error_message' => (string) ($this->input('message')
                    ?? $this->input('exception')
                    ?? $this->input('error')
                    ?? 'Unhandled Mobile Exception'),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'error_message' => ['required', 'string', 'max:5000'],
            'app_version' => ['nullable', 'string', 'max:50'],
            'build_id' => ['nullable', 'string', 'max:50'],
            'clinic_id' => ['nullable', 'integer'],
            'slug' => ['nullable', 'string', 'max:100'],
            'platform' => ['nullable', 'string', 'in:android,ios,web'],
            'stack_trace' => ['nullable', 'string'],
            'device_info' => ['nullable'],
            'user_type' => ['nullable', 'string', 'in:patient,doctor,guest,staff'],
            'user_id' => ['nullable', 'integer'],
        ];
    }
}
