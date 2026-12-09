<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AppVersionRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'is_force_update' => $this->boolean('is_force_update'),
        ]);
    }

    public function rules(): array
    {
        return [
            'platform' => ['required', 'in:android,ios,all'],
            'app_type' => ['required', 'in:patient,doctor,unified'],
            'min_supported_version' => ['required', 'string', 'max:20', 'regex:/^\d+\.\d+\.\d+$/'],
            'latest_version' => ['required', 'string', 'max:20', 'regex:/^\d+\.\d+\.\d+$/', function ($attribute, $value, $fail) {
                if (is_string($this->input('min_supported_version')) && version_compare($value, $this->input('min_supported_version'), '<')) {
                    $fail(__('يجب ألا يقل أحدث إصدار عن الإصدار الأدنى المدعوم.'));
                }
            }],
            'is_force_update' => ['nullable', 'boolean'],
            'google_play_url' => ['nullable', 'url:http,https', 'max:255'],
            'app_store_url' => ['nullable', 'url:http,https', 'max:255'],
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
            'platform.required' => __('يرجى تحديد نظام التشغيل.'),
            'app_type.required' => __('يرجى تحديد نوع التطبيق.'),
            'min_supported_version.required' => __('رقم الإصدار الأدنى المدعوم مطلوب.'),
            'latest_version.required' => __('رقم أحدث إصدار متاح مطلوب.'),
        ];
    }
}
