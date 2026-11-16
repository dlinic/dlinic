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
            'phone.required' => $isEn ? 'Phone number is required.' : 'رقم الهاتف مطلوب.',
            'phone.string' => $isEn ? 'Phone number must be a string.' : 'رقم الهاتف يجب أن يكون نصاً.',
            'name.required' => $isEn ? 'Name is required.' : 'الاسم مطلوب.',
            'name.string' => $isEn ? 'Name must be a string.' : 'الاسم يجب أن يكون نصاً.',
            'name.max' => $isEn ? 'Name must not exceed 255 characters.' : 'يجب ألا يتجاوز الاسم 255 حرفاً.',
            'email.email' => $isEn ? 'Invalid email address.' : 'البريد الإلكتروني غير صالح.',
            'password.required' => $isEn ? 'Password is required.' : 'كلمة المرور مطلوبة.',
            'password.string' => $isEn ? 'Password must be a string.' : 'كلمة المرور يجب أن تكون نصاً.',
            'password.min' => $isEn ? 'Password must be at least 6 characters.' : 'يجب ألا تقل كلمة المرور عن 6 أحرف.',
            'password.confirmed' => $isEn ? 'Password confirmation does not match.' : 'تأكيد كلمة المرور غير متطابق.',
            'birth_date.required' => $isEn ? 'Birth date is required.' : 'تاريخ الميلاد مطلوب.',
            'birth_date.date' => $isEn ? 'Invalid birth date (required format: YYYY-MM-DD).' : 'تاريخ الميلاد غير صالح (الصيغة المطلوبة: YYYY-MM-DD).',
            'birth_date.before' => $isEn ? 'Birth date must be before today.' : 'تاريخ الميلاد يجب أن يكون تاريخاً سابقاً لتاريخ اليوم.',
            'birth_date.after' => $isEn ? 'Birth date must be after 1900.' : 'تاريخ الميلاد غير صالح (يجب أن يكون بعد عام 1900).',
            'age.integer' => $isEn ? 'Age must be an integer.' : 'العمر يجب أن يكون رقماً صحيحاً.',
            'gender.in' => $isEn ? 'Selected gender is invalid.' : 'النوع المحدد غير صالح.',
            'terms_accepted.required' => $isEn ? 'Terms and conditions must be accepted to register.' : 'يجب الموافقة على الشروط والأحكام لتسجيل حساب جديد.',
            'terms_accepted.accepted' => $isEn ? 'Terms and conditions must be accepted to register.' : 'يجب الموافقة على الشروط والأحكام لتسجيل حساب جديد.',
            'clinic_id.integer' => $isEn ? 'Clinic ID must be an integer.' : 'معرف العيادة يجب أن يكون رقماً صحيحاً.',
            'clinic_id.exists' => $isEn ? 'The specified clinic does not exist.' : 'العيادة المحددة غير موجودة.',
        ];
    }

    public function attributes(): array
    {
        $isEn = \Modules\Auth\Services\UnifiedAuthService::isEnglish();

        return [
            'name' => $isEn ? 'Name' : 'الاسم',
            'phone' => $isEn ? 'Phone' : 'رقم الهاتف',
            'email' => $isEn ? 'Email' : 'البريد الإلكتروني',
            'password' => $isEn ? 'Password' : 'كلمة المرور',
            'password_confirmation' => $isEn ? 'Password Confirmation' : 'تأكيد كلمة المرور',
            'birth_date' => $isEn ? 'Birth Date' : 'تاريخ الميلاد',
            'age' => $isEn ? 'Age' : 'العمر',
            'gender' => $isEn ? 'Gender' : 'النوع',
            'terms_accepted' => $isEn ? 'Terms and Conditions' : 'الشروط والأحكام',
            'clinic_id' => $isEn ? 'Clinic ID' : 'معرف العيادة',
        ];
    }
}
