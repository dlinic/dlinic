<?php

namespace Modules\Payment\Http\Requests;

use App\Models\Clinic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Clinic\Models\Package;

class BillingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $subscription = $this->route('subscription');
        $isAddon = $subscription instanceof \Modules\Payment\Models\ClinicBilling && $subscription->isAddon();

        return [
            'clinic_id'        => ['required', Rule::exists(Clinic::class, 'id')],
            'package_id'       => ['nullable', Rule::exists(Package::class, 'id')],
            'amount'           => ['sometimes', 'required', 'numeric', 'min:0'],
            'starts_at'        => ['required', 'date'],
            'months_count'     => $isAddon ? ['nullable', 'integer', 'min:0', 'max:120'] : ['required', 'integer', 'min:1', 'max:120'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount_amount'  => ['nullable', 'numeric', 'min:0'],
            'payment_status'   => ['required', 'in:pending,paid,failed,refunded'],
            'auto_renew'       => ['nullable', 'boolean'],
        ];
    }

    /**
     * Custom error messages for validation.
     */
    public function messages(): array
    {
        return [
            'clinic_id.required'      => __('يرجى اختيار العيادة.'),
            'clinic_id.exists'        => __('العيادة المحددة غير موجودة بالنظام.'),
            'amount.required'         => __('يرجى إدخال السعر الشهري.'),
            'amount.numeric'          => __('السعر الشهري يجب أن يكون رقماً.'),
            'amount.min'              => __('السعر الشهري لا يمكن أن يكون أقل من 0.'),
            'starts_at.required'      => __('تاريخ بداية الاشتراك إجباري.'),
            'starts_at.date'          => __('تاريخ بداية الاشتراك غير صحيح.'),
            'months_count.required'   => __('عدد الشهور إجباري.'),
            'months_count.integer'    => __('عدد الشهور يجب أن يكون رقماً صحيحاً.'),
            'months_count.min'        => __('عدد الشهور يجب أن يكون 1 أو أكثر.'),
            'discount_percent.max'    => __('نسبة الخصم لا يمكن أن تتجاوز 100%.'),
            'payment_status.required' => __('حالة الدفع إجبارية.'),
            'payment_status.in'       => __('حالة الدفع المحددة غير صالحة.'),
        ];
    }
}
