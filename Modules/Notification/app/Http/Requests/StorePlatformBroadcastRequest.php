<?php

declare(strict_types=1);

namespace Modules\Notification\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePlatformBroadcastRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        if ($this->input('target_audience') !== 'clinic') {
            $this->merge(['clinic_id' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:191'],
            'title_en' => ['nullable', 'string', 'max:191'],
            'message' => ['required', 'string', 'max:1000'],
            'message_en' => ['nullable', 'string', 'max:1000'],
            'target_audience' => ['required', 'in:all,patients,doctors,clinic'],
            'clinic_id' => ['nullable', 'required_if:target_audience,clinic', 'exists:clinics,id'],
            'platform' => ['required', 'in:all,android,ios'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => __('عنوان الإشعار مطلوب.'),
            'message.required' => __('نص الإشعار مطلوب.'),
            'target_audience.required' => __('يرجى تحديد الفئة المستهدفة.'),
            'clinic_id.required_if' => __('يرجى اختيار العيادة المستهدفة.'),
            'platform.required' => __('يرجى تحديد نظام التشغيل المستهدف.'),
        ];
    }
}
