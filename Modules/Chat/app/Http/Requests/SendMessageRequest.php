<?php

declare(strict_types=1);

namespace Modules\Chat\Http\Requests;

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
            'type' => ['nullable', 'string', 'in:text,voice,attachment,video,sticker'],

            // نص الرسالة: مطلوب فقط إذا لم يتم إرفاق ملف أو فويس
            'message' => [
                'nullable',
                'string',
                'max:5000',
                'required_without_all:attachment,attachments,attachment_data,files',
            ],

            // الملف المرفق أو التسجيل الصوتي
            // يدعم الصور والمستندات الطبية والصوتيات حتى 25 ميجابايت
            'attachment' => [
                'nullable',
                'file',
                'max:25600', // 25 MB max
                'required_without_all:message,attachments,attachment_data,files',
                'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,mp3,m4a,mp4,mov,avi,mkv,wav,ogg,oga,aac,3gp,3gpp,amr,webm,weba',
            ],

            'files' => ['nullable', 'array', 'max:10', 'required_without_all:message,attachment,attachments,attachment_data'],
            'files.*' => [
                'file',
                'max:25600',
                'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,mp3,m4a,mp4,mov,avi,mkv,wav,ogg,oga,aac,3gp,3gpp,amr,webm,weba',
            ],

            // JSON data URLs are used by NativePHP WebView where FormData file
            // values are not preserved by the fetch bridge.
            // Max single file is 25 MB (~34,952,608 base64 chars including header);
            // total across all attachments is capped at 50 MB in after() before decoding.
            'attachment_data' => ['nullable', 'string', 'max:34952608'],
            'attachment_name' => ['nullable', 'string', 'max:255'],
            'attachments' => ['nullable', 'array', 'max:10', 'required_without_all:message,attachment,attachment_data'],
            'attachments.*.data' => ['required', 'string', 'max:34952608'],
            'attachments.*.name' => ['nullable', 'string', 'max:255'],
            'attachments.*.size' => ['nullable', 'string', 'max:50'],

            // مدة التسجيل الصوتي بالثواني (اختياري، يرسله الفرونت مع الفويس)
            'duration' => ['nullable', 'integer', 'min:0', 'max:7200'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $attachments = $this->input('attachments');
            if (! is_array($attachments) || $attachments === []) {
                return;
            }

            $maxFileBytes = 25 * 1024 * 1024;
            $maxTotalBytes = 50 * 1024 * 1024;
            $estimatedTotal = 0;

            foreach ($attachments as $index => $attachment) {
                $raw = is_array($attachment) ? (string) ($attachment['data'] ?? '') : '';
                $comma = strpos($raw, ',');
                if ($comma === false) {
                    continue;
                }

                $payloadLen = strlen($raw) - $comma - 1;
                if ($payloadLen <= 0) {
                    continue;
                }

                $padding = 0;
                $rawLen = strlen($raw);
                if ($raw[$rawLen - 1] === '=') {
                    $padding++;
                    if ($payloadLen >= 2 && $raw[$rawLen - 2] === '=') {
                        $padding++;
                    }
                }

                $estimatedBytes = max(0, intdiv($payloadLen * 3, 4) - $padding);
                if ($estimatedBytes > $maxFileBytes) {
                    $validator->errors()->add("attachments.{$index}.data", __('حجم الملف يجب ألا يتجاوز 25 ميجابايت.'));
                    return;
                }

                $estimatedTotal += $estimatedBytes;
                if ($estimatedTotal > $maxTotalBytes) {
                    $validator->errors()->add('attachments', __('الحد الأقصى للملف الواحد 25 ميجابايت وإجمالي المرفقات 50 ميجابايت.'));
                    return;
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'message.required_without' => __('يرجى كتابة نص للرسالة أو إرفاق ملف/تسجيل صوتي.'),
            'attachment.required_without' => __('يرجى كتابة نص للرسالة أو إرفاق ملف/تسجيل صوتي.'),
            'attachment.max' => __('حجم الملف يجب ألا يتجاوز 25 ميجابايت.'),
            'attachment.mimes' => __('صيغة الملف غير مدعومة. الصيغ المدعومة تشمل الصور والـ PDF والمستندات والتسجيلات الصوتية.'),
            'type.in' => __('نوع الرسالة غير صالح (يجب أن يكون text أو voice أو attachment).'),
            'duration.integer' => __('مدة التسجيل الصوتي يجب أن تكون رقماً صحيحاً بالثواني.'),
        ];
    }

    public function attributes(): array
    {
        return [
            'message' => __('نص الرسالة'),
            'attachment' => __('الملف المرفق / التسجيل الصوتي'),
            'type' => __('نوع الرسالة'),
            'duration' => __('مدة التسجيل الصوتي'),
        ];
    }
}
