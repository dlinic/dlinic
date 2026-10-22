<?php

declare(strict_types=1);

namespace Modules\Notification\Http\Requests;

use App\Models\ClinicStaff;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Clinic\Models\ClinicStaff as ModuleClinicStaff;

class BroadcastNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof ClinicStaff || $user instanceof ModuleClinicStaff;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'عنوان الإشعار مطلوب.',
            'title.max' => 'يجب ألا يتجاوز عنوان الإشعار 255 حرفاً.',
            'body.required' => 'نص الإشعار مطلوب.',
            'body.max' => 'يجب ألا يتجاوز نص الإشعار 1000 حرف.',
        ];
    }
}
