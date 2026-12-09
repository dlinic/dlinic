<?php

declare(strict_types=1);

namespace Modules\Notification\Http\Requests;

use Modules\Clinic\Models\ClinicStaff;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Clinic\Models\ClinicStaff as ModuleClinicStaff;

class BroadcastNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        if (! ($user instanceof ClinicStaff || $user instanceof ModuleClinicStaff)) {
            return false;
        }

        // Doctor has full permissions
        if ($user->staff_type === 'doctor') {
            return true;
        }

        // Staff must have manage_notifications permission
        return method_exists($user, 'hasPermission') ? $user->hasPermission('manage_notifications') : true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required_without_all:body,message', 'nullable', 'string', 'max:1000'],
            'body' => ['nullable', 'string', 'max:1000'],
            'message' => ['nullable', 'string', 'max:1000'],
            'target_audience' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => __('عنوان الإشعار مطلوب.'),
            'title.max' => __('يجب ألا يتجاوز عنوان الإشعار 255 حرفاً.'),
            'description.required_without_all' => __('تفاصيل أو نص الإشعار مطلوب.'),
            'description.max' => __('يجب ألا تتجاوز تفاصيل الإشعار 1000 حرف.'),
            'body.max' => __('يجب ألا يتجاوز نص الإشعار 1000 حرف.'),
            'message.max' => __('يجب ألا يتجاوز نص الإشعار 1000 حرف.'),
        ];
    }
}
