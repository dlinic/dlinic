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
            // With a national ID the birth date and gender are read from it.
            'birth_date' => ['required_if:id_document_type,passport', 'nullable', 'date', 'before:today', 'after:1900-01-01'],
            'id_document_type' => ['required', 'in:national_id,passport'],
            'national_id' => ['required', 'string', 'max:30'],
            'age' => ['nullable', 'integer', 'min:0', 'max:150'],
            'gender' => ['nullable', 'string', 'in:male,female'],
            'terms_accepted' => ['required', 'accepted'],
            'clinic_id' => $this->clinicIdRule(),
        ];
    }

    /**
     * National ID: valid, and agreeing with the birth date / gender typed. The name is the
     * full name as on the ID card (four names; two for a passport).
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->hasAny(['id_document_type', 'national_id'])) {
                return;
            }
            $isEn = \Modules\Auth\Services\UnifiedAuthService::isEnglish();
            $type = (string) $this->input('id_document_type');
            $number = (string) $this->input('national_id');
            $words = \App\Support\NationalId::nameWordCount((string) $this->input('name'));

            if ($type === \App\Support\NationalId::TYPE_PASSPORT) {
                if (! \App\Support\NationalId::isValidPassport($number)) {
                    $validator->errors()->add('national_id', $isEn ? 'Invalid passport number.' : __('رقم جواز السفر غير صحيح.'));
                }
                if ($words < 2) {
                    $validator->errors()->add('name', $isEn ? 'Write your full name as in the passport.' : __('اكتب الاسم كاملاً كما في جواز السفر.'));
                }

                return;
            }

            $parsed = \App\Support\NationalId::parse($number);
            if (! $parsed) {
                $validator->errors()->add('national_id', $isEn ? 'Invalid national ID (14 digits).' : __('الرقم القومي غير صحيح (14 رقماً).'));

                return;
            }
            if ($words < 4) {
                $validator->errors()->add('name', $isEn ? 'Write your full four-part name as on your ID card.' : __('اكتب الاسم رباعياً كما في البطاقة.'));
            }
            $birthDate = $this->input('birth_date');
            if ($birthDate && ! $validator->errors()->has('birth_date')
                && \Carbon\Carbon::parse((string) $birthDate)->toDateString() !== $parsed['birth_date']->toDateString()) {
                $validator->errors()->add('birth_date', $isEn ? 'Birth date does not match the national ID.' : __('تاريخ الميلاد غير مطابق للرقم القومي.'));
            }
            $gender = $this->input('gender');
            if ($gender && $gender !== $parsed['gender']) {
                $validator->errors()->add('gender', $isEn ? 'Gender does not match the national ID.' : __('النوع غير مطابق للرقم القومي.'));
            }
        });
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
            'birth_date.required_if' => $isEn ? 'Birth date is required.' : __('تاريخ الميلاد مطلوب.'),
            'id_document_type.required' => $isEn ? 'Choose national ID or passport.' : __('اختر الرقم القومي أو جواز السفر.'),
            'national_id.required' => $isEn ? 'National ID is required.' : __('الرقم القومي مطلوب.'),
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
            'national_id' => $isEn ? 'National ID' : __('الرقم القومي'),
            'age' => $isEn ? 'Age' : __('العمر'),
            'gender' => $isEn ? 'Gender' : __('النوع'),
            'terms_accepted' => $isEn ? 'Terms and Conditions' : __('الشروط والأحكام'),
            'clinic_id' => $isEn ? 'Clinic ID' : __('معرف العيادة'),
        ];
    }
}
