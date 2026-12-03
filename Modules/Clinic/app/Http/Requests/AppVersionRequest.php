<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AppVersionRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'platform' => ['required', 'in:android,ios,all'],
            'app_type' => ['required', 'in:patient,doctor,unified'],
            'min_supported_version' => ['required', 'string', 'max:20'],
            'latest_version' => ['required', 'string', 'max:20'],
            'is_force_update' => ['nullable', 'boolean'],
            'google_play_url' => ['nullable', 'url', 'max:255'],
            'app_store_url' => ['nullable', 'url', 'max:255'],
            'update_title' => ['nullable', 'string', 'max:191'],
            'update_title_en' => ['nullable', 'string', 'max:191'],
            'update_message' => ['nullable', 'string', 'max:1000'],
            'update_message_en' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
    public function messages(): array
    {
        return [
            'platform.required' => 'يرجى تحديد نظام التشغيل.',
            'app_type.required' => 'يرجى تحديد نوع التطبيق.',
            'min_supported_version.required' => 'رقم الإصدار الأدنى المدعوم مطلوب.',
            'latest_version.required' => 'رقم أحدث إصدار متاح مطلوب.',
        ];
    }
}
