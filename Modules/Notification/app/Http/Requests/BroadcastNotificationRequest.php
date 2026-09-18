<?php

declare(strict_types=1);

namespace Modules\Notification\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BroadcastNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'body'  => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'عنوان الإشعار مطلوب.',
            'title.max'      => 'يجب ألا يتجاوز عنوان الإشعار 255 حرفاً.',
            'body.required'  => 'نص الإشعار مطلوب.',
            'body.max'       => 'يجب ألا يتجاوز نص الإشعار 1000 حرف.',
        ];
    }
}
