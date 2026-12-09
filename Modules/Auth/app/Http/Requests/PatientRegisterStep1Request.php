<?php

namespace Modules\Auth\Http\Requests;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Auth\Http\Requests\Concerns\HasClinicIdRule;

class PatientRegisterStep1Request extends FormRequest
{
    use HasClinicIdRule;
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', new ValidPhoneNumber],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'birth_date' => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'age' => ['nullable', 'integer', 'min:0', 'max:150'],
            'gender' => ['nullable', 'string', 'in:male,female'],
            'terms_accepted' => ['required', 'accepted'],
            'clinic_id' => $this->clinicIdRule(),
        ];
    }

    public function messages(): array
    {
        $isEn = \Modules\Auth\Services\UnifiedAuthService::isEnglish();

        return [
            'phone.required' => $isEn ? 'Phone number is required.' : __('رقم الهاتف مطلوب.'),
            'phone.string' => $isEn ? 'Phone number must be a string.' : __('رقم الهاتف يجب أن يكون نصاً.'),
            'name.required' => $isEn ? 'Name is required.' : __('الاسم مطلوب.'),
            'name.string' => $isEn ? 'Name must be a string.' : __('الاسم يجب أن يكون نصاً.'),
            'name.max' => $isEn ? 'Name must not exceed 255 characters.' : __('يجب ألا يتجاوز الاسم 255 حرفاً.'),
            'email.email' => $isEn ? 'Invalid email address.' : __('البريد الإلكتروني غير صالح.'),
            'password.required' => $isEn ? 'Password is required.' : __('كلمة المرور مطلوبة.'),
            'password.string' => $isEn ? 'Password must be a string.' : __('كلمة المرور يجب أن تكون نصاً.'),
            'password.min' => $isEn ? 'Password must be at least 6 characters.' : __('يجب ألا تقل كلمة المرور عن 6 أحرف.'),
            'password.confirmed' => $isEn ? 'Password confirmation does not match.' : __('تأكيد كلمة المرور غير متطابق.'),
            'birth_date.required' => $isEn ? 'Birth date is required.' : __('تاريخ الميلاد مطلوب.'),
            'birth_date.date' => $isEn ? 'Invalid birth date (required format: YYYY-MM-DD).' : __('تاريخ الميلاد غير صالح (الصيغة المطلوبة: YYYY-MM-DD).'),
            'birth_date.before' => $isEn ? 'Birth date must be before today.' : __('تاريخ الميلاد يجب أن يكون تاريخاً سابقاً لتاريخ اليوم.'),
            'birth_date.after' => $isEn ? 'Birth date must be after 1900.' : __('تاريخ الميلاد غير صالح (يجب أن يكون بعد عام 1900).'),
            'age.integer' => $isEn ? 'Age must be an integer.' : __('العمر يجب أن يكون رقماً صحيحاً.'),
            'gender.in' => $isEn ? 'Selected gender is invalid.' : __('النوع المحدد غير صالح.'),
            'terms_accepted.required' => $isEn ? 'Terms and conditions must be accepted to register.' : __('يجب الموافقة على الشروط والأحكام لتسجيل حساب جديد.'),
            'terms_accepted.accepted' => $isEn ? 'Terms and conditions must be accepted to register.' : __('يجب الموافقة على الشروط والأحكام لتسجيل حساب جديد.'),
            'clinic_id.integer' => $isEn ? 'Clinic ID must be an integer.' : __('معرف العيادة يجب أن يكون رقماً صحيحاً.'),
            'clinic_id.exists' => $isEn ? 'The specified clinic does not exist.' : __('العيادة المحددة غير موجودة.'),
        ];
    }

    public function attributes(): array
    {
        $isEn = \Modules\Auth\Services\UnifiedAuthService::isEnglish();

        return [
            'name' => $isEn ? 'Name' : __('الاسم'),
            'phone' => $isEn ? 'Phone' : __('رقم الهاتف'),
            'email' => $isEn ? 'Email' : __('البريد الإلكتروني'),
            'password' => $isEn ? 'Password' : __('كلمة المرور'),
            'password_confirmation' => $isEn ? 'Password Confirmation' : __('تأكيد كلمة المرور'),
            'birth_date' => $isEn ? 'Birth Date' : __('تاريخ الميلاد'),
            'age' => $isEn ? 'Age' : __('العمر'),
            'gender' => $isEn ? 'Gender' : __('النوع'),
            'terms_accepted' => $isEn ? 'Terms and Conditions' : __('الشروط والأحكام'),
            'clinic_id' => $isEn ? 'Clinic ID' : __('معرف العيادة'),
        ];
    }
}
