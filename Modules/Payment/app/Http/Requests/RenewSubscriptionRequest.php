<?php

declare(strict_types=1);

namespace Modules\Payment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RenewSubscriptionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Normalize renewal inputs before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'renewal_mode' => $this->input('renewal_mode', 'request_renewal'),
            'payment_reference' => is_string($this->input('payment_reference'))
                ? trim($this->input('payment_reference'))
                : $this->input('payment_reference'),
            'collection_reason' => is_string($this->input('collection_reason'))
                ? trim($this->input('collection_reason'))
                : $this->input('collection_reason'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'renewal_mode' => ['required', 'in:request_renewal,manual_collection'],
            'payment_reference' => ['required_if:renewal_mode,manual_collection', 'nullable', 'string', 'max:120'],
            'collection_reason' => ['required_if:renewal_mode,manual_collection', 'nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Custom error messages for validation.
     */
    public function messages(): array
    {
        return [
            'renewal_mode.required' => __('يرجى تحديد نوع عملية التجديد (طلب تجديد أو تحصيل يدوي مؤكد).'),
            'renewal_mode.in' => __('نوع عملية التجديد المحدد غير صالح.'),
            'payment_reference.required_if' => __('مرجع التحصيل (رقم الإيصال أو التحويل) إجباري عند تسجيل تحصيل يدوي مؤكد.'),
            'payment_reference.max' => __('مرجع التحصيل يجب ألا يتجاوز 120 حرفاً.'),
            'collection_reason.required_if' => __('سبب التحصيل اليدوي إجباري عند تسجيل تحصيل يدوي مؤكد.'),
            'collection_reason.max' => __('سبب التحصيل اليدوي يجب ألا يتجاوز 500 حرف.'),
        ];
    }
}
