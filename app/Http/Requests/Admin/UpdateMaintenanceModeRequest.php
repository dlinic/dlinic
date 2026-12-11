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
            'mobile_maintenance_bypass_key' => ['nullable', 'string', 'min:16', 'max:100', 'not_in:clinic-ops-team'],
            // The stored key is never rendered back into the form; the form sends keep=1 so an
            // empty input keeps the current key, and clear=1 to remove it explicitly.
            'keep_existing_bypass_key' => ['nullable', 'boolean'],
            'clear_bypass_key' => ['nullable', 'boolean'],
            'mobile_maintenance_end_time' => ['nullable', 'string', 'max:50'],
            'mobile_maintenance_ends_at' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'mobile_maintenance_bypass_key.min' => __('يجب أن يتكون مفتاح التجاوز السري من 16 حرفاً على الأقل عند إدخاله.'),
            'mobile_maintenance_bypass_key.not_in' => __('لا يمكن استخدام المفتاح الافتراضي غير الآمن كمفتاح تجاوز.'),
        ];
    }
}
