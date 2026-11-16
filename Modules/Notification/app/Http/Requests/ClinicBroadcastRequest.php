<?php

declare(strict_types=1);

namespace Modules\Notification\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ClinicBroadcastRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->exists('description') && $this->exists('body')) {
            $this->merge(['description' => $this->input('body')]);
        }
    }

    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:4000'],
            'target_audience' => ['sometimes', 'in:patients,secretary,all'],
        ];
    }
}
