<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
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

        return [
            'name'         => ['required', 'string', 'max:91'],
            'email'        => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($adminId)],
            'phone'        => ['required', 'regex:/^01[0-9]{9}$/'],
            'password'     => ['nullable', 'string', 'min:8'],
            'old_password' => [$this->filled('password') ? 'required' : 'nullable'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($this->filled('password')) {
                $admin = auth('web')->user();

                if ($admin && ! Hash::check($this->input('old_password'), $admin->password)) {
                    $validator->errors()->add('old_password', 'كلمة المرور القديمة غير صحيحة.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'name.required'         => 'الاسم مطلوب.',
            'name.max'              => 'الاسم يجب ألا يتجاوز 91 حرفاً.',

            'email.required'        => 'البريد الإلكتروني مطلوب.',
            'email.email'           => 'صيغة البريد الإلكتروني غير صحيحة.',
            'email.unique'          => 'هذا البريد الإلكتروني مستخدم بالفعل.',
            'email.max'             => 'البريد الإلكتروني يجب ألا يتجاوز 100 حرفاً.',

            'phone.required'        => 'رقم الهاتف مطلوب.',
            'phone.regex'           => 'رقم الهاتف يجب أن يتكون من 11 رقمًا ويبدأ بـ 01.',

            'password.min'          => 'كلمة المرور الجديدة يجب أن تكون على الأقل 8 أحرف.',
            'old_password.required' => 'يرجى إدخال كلمة المرور القديمة لتتمكن من تغيير كلمة المرور.',
        ];
    }
}
