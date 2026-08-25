@props([
    'length' => 4,
    'defaultValues' => ['4', '8', '2', '1'],
])

{{--
    ==============================================================================
    🌟 OTP 4-Digit Input Boxes Component
    ==============================================================================
--}}
<div class="py-2 select-none">
    <div class="flex justify-center items-center gap-3" dir="ltr" id="otp-inputs-container">
        @for($i = 0; $i < $length; $i++)
            <input type="tel"
                   inputmode="numeric"
                   pattern="[0-9]*"
                   maxlength="1"
                   data-index="{{ $i }}"
                   value="{{ $defaultValues[$i] ?? '' }}"
                   autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}"
                   aria-label="الرقم {{ $i + 1 }} من رمز التحقق"
                   class="otp-digit-input w-14 h-16 text-center text-2xl font-black rounded-2xl bg-clinic-card border-2 border-clinic-border text-clinic-text focus:border-clinic-primary focus:ring-4 focus:ring-clinic-primary/20 shadow-xs transition-all outline-hidden cursor-text selection:bg-transparent" />
        @endfor
    </div>
</div>
