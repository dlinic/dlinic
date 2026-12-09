<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class StaffCheckPhoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', new ValidPhoneNumber],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => __('رقم الهاتف مطلوب للتحقق من حساب الطاقم.'),
        ];
    }
}
