<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('phone')) && preg_match('/^[+\p{Nd}\s().-]+$/u', $this->input('phone'))) {
            $this->merge(['phone' => \App\Support\PhoneNormalizer::normalize($this->input('phone'))]);
        }
    }
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth('web')->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $admin = auth('web')->user();
        $adminId = $admin ? $admin->id : null;
        // The phone number is a login identifier too, so changing it requires the current password.
        $credentialsChanging = $this->filled('password')
            || ($admin && $this->input('email') !== $admin->email)
            || ($admin && \App\Support\PhoneNormalizer::normalize(is_string($this->input('phone')) ? $this->input('phone') : '')
                !== \App\Support\PhoneNormalizer::normalize((string) $admin->phone));

        return [
            'name' => ['required', 'string', 'max:91'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($adminId)],
            'phone' => ['required', 'regex:/^01[0-9]{9}$/', Rule::unique(\App\Models\User::class, 'phone')->ignore($adminId)],
            'password' => ['nullable', 'string', 'min:8'],
            'old_password' => [$credentialsChanging ? 'required' : 'nullable', 'string', 'current_password:web'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('الاسم مطلوب.'),
            'name.max' => __('الاسم يجب ألا يتجاوز 91 حرفاً.'),

            'email.required' => __('البريد الإلكتروني مطلوب.'),
            'email.email' => __('صيغة البريد الإلكتروني غير صحيحة.'),
            'email.unique' => __('هذا البريد الإلكتروني مستخدم بالفعل.'),
            'email.max' => __('البريد الإلكتروني يجب ألا يتجاوز 100 حرفاً.'),

            'phone.required' => __('رقم الهاتف مطلوب.'),
            'phone.regex' => __('رقم الهاتف يجب أن يتكون من 11 رقمًا ويبدأ بـ 01.'),
            'phone.unique' => __('رقم الهاتف مستخدم بالفعل.'),

            'password.min' => __('كلمة المرور الجديدة يجب أن تكون على الأقل 8 أحرف.'),
            'old_password.required' => __('auth.profile_credentials_password_required'),
            'old_password.current_password' => __('admin.messages.profile_current_pw_invalid'),
        ];
    }
}
