<?php

declare(strict_types=1);

namespace Modules\VideoCall\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PollSignalsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'after_id' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
