<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReportClinicAppTelemetryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Newlines are rejected so an anonymous caller can never forge
            // build log lines inside the admin build console.
            'app_version' => ['required', 'string', 'max:50', 'not_regex:/[\r\n]/'],
            'build_id' => ['required', 'string', 'max:50', 'not_regex:/[\r\n]/'],
            'clinic_id' => ['nullable', 'integer'],
            'slug' => ['nullable', 'string', 'max:100'],
            'platform' => ['nullable', 'string', 'in:android,ios,web'],
            'device_info' => ['nullable', 'array'],
        ];
    }
}
