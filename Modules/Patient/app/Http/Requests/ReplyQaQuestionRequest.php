<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Requests;

class ReplyQaQuestionRequest extends PatientApiRequest
{
    public function rules(): array
    {
        return [
            'answer' => ['required', 'string', 'max:2000'],
            'answer_en' => ['nullable', 'string', 'max:2000'],
            'doctor_note_en' => ['nullable', 'string', 'max:2000'],
            'tags_en' => ['nullable'],
            'publish' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'answer.required' => __('يرجى كتابة نص الإجابة الطبية.'),
            'answer.max' => __('يجب ألا تتجاوز الإجابة 2000 حرف.'),
        ];
    }
}
