<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RevokeAllSessionsRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return ['tokenable_type' => ['required', 'string'], 'tokenable_id' => ['required', 'integer']];
    }
}
