<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Validator;

class PurgeTelemetryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('web')?->isSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'password' => ['required', 'string'],
            'scope' => ['nullable', 'string', 'in:all,resolved'],
        ];
    }

    public function messages(): array
    {
        return [
            'password.required' => __('يرجى إدخال كلمة المرور لتأكيد مسح سجلات الأعطال.'),
            'scope.in' => __('نطاق المسح المحدد غير صالح.'),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('password')) {
                return;
            }

            $admin = $this->user('web');
            $password = (string) $this->input('password', '');

            if (! $admin || ! Hash::check($password, (string) $admin->password)) {
                $validator->errors()->add('password', __('كلمة المرور غير صحيحة.'));
            }
        });
    }
}
