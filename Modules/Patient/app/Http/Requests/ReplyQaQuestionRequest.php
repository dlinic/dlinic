<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Requests;

class ReplyQaQuestionRequest extends PatientApiRequest
{
    public function rules(): array
    {
        return [
            'answer' => ['required', 'string', 'max:2000'],
            'publish' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'answer.required' => 'يرجى كتابة نص الإجابة الطبية.',
            'answer.max' => 'يجب ألا تتجاوز الإجابة 2000 حرف.',
        ];
    }
}
