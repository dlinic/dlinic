<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Chat;

use Illuminate\Foundation\Http\FormRequest;

class SendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // نوع الرسالة: نصي أو فويس أو مرفق
            'type' => ['nullable', 'string', 'in:text,voice,attachment'],

            // نص الرسالة: مطلوب فقط إذا لم يتم إرفاق ملف أو فويس
            'message' => [
                'nullable',
                'string',
                'max:5000',
                'required_without:attachment',
            ],

            // الملف المرفق أو التسجيل الصوتي
            // يدعم الصور والمستندات الطبية والصوتيات حتى 25 ميجابايت
            'attachment' => [
                'nullable',
                'file',
                'max:25600', // 25 MB max
                'required_without:message',
                'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,mp3,m4a,wav,ogg,aac,webm',
            ],

            // مدة التسجيل الصوتي بالثواني (اختياري، يرسله الفرونت مع الفويس)
            'duration' => ['nullable', 'integer', 'min:1', 'max:7200'],
        ];
    }

    public function messages(): array
    {
        return [
            'message.required_without'    => 'يرجى كتابة نص للرسالة أو إرفاق ملف/تسجيل صوتي.',
            'attachment.required_without' => 'يرجى كتابة نص للرسالة أو إرفاق ملف/تسجيل صوتي.',
            'attachment.max'              => 'حجم الملف يجب ألا يتجاوز 25 ميجابايت.',
            'attachment.mimes'            => 'صيغة الملف غير مدعومة. الصيغ المدعومة تشمل الصور والـ PDF والمستندات والتسجيلات الصوتية.',
            'type.in'                     => 'نوع الرسالة غير صالح (يجب أن يكون text أو voice أو attachment).',
            'duration.integer'            => 'مدة التسجيل الصوتي يجب أن تكون رقماً صحيحاً بالثواني.',
        ];
    }

    public function attributes(): array
    {
        return [
            'message'    => 'نص الرسالة',
            'attachment' => 'الملف المرفق / التسجيل الصوتي',
            'type'       => 'نوع الرسالة',
            'duration'   => 'مدة التسجيل الصوتي',
        ];
    }
}
