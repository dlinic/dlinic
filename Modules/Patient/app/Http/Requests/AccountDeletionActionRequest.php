<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AccountDeletionActionRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return ['action' => ['required', 'in:hold,complete,reject'], 'note' => ['nullable', 'string', 'max:2000']];
    }
}
