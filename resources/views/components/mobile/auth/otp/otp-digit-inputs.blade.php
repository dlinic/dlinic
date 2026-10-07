@props([
    'length' => 6,
    'defaultValues' => [],
])

{{--
    ==============================================================================
    🌟 OTP Digit Input Boxes Component (Responsive 4 or 6 Digits)
    ==============================================================================
--}}
<div class="py-2 select-none w-full">
    <div class="flex justify-center items-center {{ $length > 4 ? 'gap-2 sm:gap-2.5 max-w-[360px]' : 'gap-3 max-w-[280px]' }} mx-auto w-full px-1" dir="ltr" id="otp-inputs-container">
        @for($i = 0; $i < $length; $i++)
            <input type="tel"
                   inputmode="numeric"
                   pattern="[0-9]*"
                   maxlength="1"
                   data-index="{{ $i }}"
                   value="{{ $defaultValues[$i] ?? '' }}"
                   autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}"
                   aria-label="{{ __('mobile.otp.digit_label', ['number' => $i + 1]) }}"
                   class="otp-digit-input bg-clinic-card text-clinic-text text-xl sm:text-2xl font-black font-mono caret-clinic-primary cursor-text selection:bg-transparent shrink-0" />
        @endfor
    </div>
</div>
