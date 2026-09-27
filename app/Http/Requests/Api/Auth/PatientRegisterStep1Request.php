<?php

namespace App\Http\Requests\Api\Auth;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class PatientRegisterStep1Request extends FormRequest
{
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
            'clinic_id' => ['nullable', 'integer', 'exists:clinics,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'رقم الهاتف مطلوب.',
            'phone.string' => 'رقم الهاتف يجب أن يكون نصاً.',
            'name.required' => 'الاسم مطلوب.',
            'name.string' => 'الاسم يجب أن يكون نصاً.',
            'name.max' => 'يجب ألا يتجاوز الاسم 255 حرفاً.',
            'email.email' => 'البريد الإلكتروني غير صالح.',
            'password.required' => 'كلمة المرور مطلوبة.',
            'password.string' => 'كلمة المرور يجب أن تكون نصاً.',
            'password.min' => 'يجب ألا تقل كلمة المرور عن 6 أحرف.',
            'password.confirmed' => 'تأكيد كلمة المرور غير متطابق.',
            'birth_date.required' => 'تاريخ الميلاد مطلوب.',
            'birth_date.date' => 'تاريخ الميلاد غير صالح (الصيغة المطلوبة: YYYY-MM-DD).',
            'birth_date.before' => 'تاريخ الميلاد يجب أن يكون تاريخاً سابقاً لتاريخ اليوم.',
            'birth_date.after' => 'تاريخ الميلاد غير صالح (يجب أن يكون بعد عام 1900).',
            'age.integer' => 'العمر يجب أن يكون رقماً صحيحاً.',
            'gender.in' => 'النوع المحدد غير صالح.',
            'terms_accepted.required' => 'يجب الموافقة على الشروط والأحكام لتسجيل حساب جديد.',
            'terms_accepted.accepted' => 'يجب الموافقة على الشروط والأحكام لتسجيل حساب جديد.',
            'clinic_id.integer' => 'معرف العيادة يجب أن يكون رقماً صحيحاً.',
            'clinic_id.exists' => 'العيادة المحددة غير موجودة.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'الاسم',
            'phone' => 'رقم الهاتف',
            'email' => 'البريد الإلكتروني',
            'password' => 'كلمة المرور',
            'password_confirmation' => 'تأكيد كلمة المرور',
            'birth_date' => 'تاريخ الميلاد',
            'age' => 'العمر',
            'gender' => 'النوع',
            'terms_accepted' => 'الشروط والأحكام',
            'clinic_id' => 'معرف العيادة',
        ];
    }
}
