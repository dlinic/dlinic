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
            'app_version' => ['required', 'string', 'max:50'],
            'build_id' => ['required', 'string', 'max:50'],
            'clinic_id' => ['nullable', 'integer'],
            'slug' => ['nullable', 'string', 'max:100'],
            'platform' => ['nullable', 'string', 'in:android,ios,web'],
            'device_info' => ['nullable', 'array'],
        ];
    }
}
