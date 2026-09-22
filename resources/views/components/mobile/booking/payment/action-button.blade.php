@props([
    'total' => 400,
    'url' => null,
    'formId' => null,
    'buttonId' => 'submit-payment-btn',
])

@php
    $actionUrl = $url ?? route('mobile.booking.success');
@endphp

{{--
    ==============================================================================
    🌟 Booking Payment Action Button Component
    Branded gradient matching Auth screens, smooth shadows, and banking-grade security pill.
    ==============================================================================
--}}
<div class="space-y-1.5">
    @if($formId)
        <button type="submit"
                form="{{ $formId }}"
                id="{{ $buttonId }}"
                class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white py-3.5 px-4 rounded-2xl font-black text-xs shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer select-none">
            <span class="material-symbols-outlined text-[19px]">verified_user</span>
            <span>تأكيد الحجز وسداد ({{ $total }} ج.م)</span>
        </button>
    @else
        <a href="{{ $actionUrl }}"
           id="{{ $buttonId }}"
           class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white py-3.5 px-4 rounded-2xl font-black text-xs shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer select-none">
            <span class="material-symbols-outlined text-[19px]">verified_user</span>
            <span>تأكيد الحجز وسداد ({{ $total }} ج.م)</span>
        </a>
    @endif

    <!-- Banking-Grade Security Assurance Footer Note -->
    <div class="flex items-center justify-center gap-1.5 text-[10px] text-clinic-muted text-center pt-0.5 select-none">
        <span class="material-symbols-outlined text-[14px] text-emerald-500">lock</span>
        <span>بياناتك وعمليات الدفع مشفرة 100% وفق معايير الأمان المصرفية (PCI-DSS)</span>
    </div>
</div>
