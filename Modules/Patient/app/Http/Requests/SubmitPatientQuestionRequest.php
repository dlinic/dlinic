<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Requests;

class SubmitPatientQuestionRequest extends PatientApiRequest
{
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required_without:question', 'string', 'min:5', 'max:255'],
            'question' => ['sometimes', 'required_without:title', 'string', 'min:5', 'max:255'],
            'details' => ['nullable', 'string', 'max:3000'],
            'category_id' => ['nullable'],
            'ask_category' => ['nullable', 'string'],
            'is_anonymous' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required_without' => __('يرجى كتابة عنوان السؤال أو الاستشارة.'),
            'question.required_without' => __('يرجى كتابة عنوان السؤال أو الاستشارة.'),
            'title.min' => __('عنوان السؤال يجب أن يحتوي على 5 أحرف على الأقل.'),
        ];
    }
}
