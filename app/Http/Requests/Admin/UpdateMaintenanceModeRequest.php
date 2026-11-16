<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMaintenanceModeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mobile_maintenance_mode' => ['nullable', 'boolean'],
            'mobile_maintenance_message' => ['required', 'string', 'max:1000'],
            'mobile_maintenance_bypass_ips' => ['nullable', 'string', 'max:500'],
            'mobile_maintenance_bypass_key' => ['nullable', 'string', 'max:100'],
            'mobile_maintenance_end_time' => ['nullable', 'string', 'max:50'],
        ];
    }
}
