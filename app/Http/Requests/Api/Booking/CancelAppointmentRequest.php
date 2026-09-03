<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Booking;

use Illuminate\Foundation\Http\FormRequest;

class CancelAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.max' => 'سبب الإلغاء يجب ألا يتجاوز 255 حرفاً.',
            'reason.string' => 'سبب الإلغاء يجب أن يكون نصاً.',
        ];
    }

    public function attributes(): array
    {
        return [
            'reason' => 'سبب الإلغاء',
        ];
    }
}
