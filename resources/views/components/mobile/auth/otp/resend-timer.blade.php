@props([
    'seconds' => 45,
])

{{--
    ==============================================================================
    🌟 OTP Resend Countdown Timer Component
    ==============================================================================
--}}
<div class="space-y-2 text-center text-xs select-none">
    <!-- Active Countdown View -->
    <div id="otp-timer-wrapper" class="text-clinic-muted font-bold flex items-center justify-center gap-1.5">
        <span class="material-symbols-outlined text-[16px] text-clinic-primary" aria-hidden="true">timer</span>
        <span>{{ __('mobile.otp.resend_within') }}</span>
        <span id="otp-timer-display" class="text-clinic-primary font-mono font-black text-sm" dir="ltr">00:{{ str_pad($seconds, 2, '0', STR_PAD_LEFT) }}</span>
    </div>

    <!-- Expired Resend Action Button (Hidden Initially) -->
    <div id="otp-resend-wrapper" class="hidden">
        <button type="button"
                id="otp-resend-btn"
                class="inline-flex items-center gap-1.5 text-xs font-black text-clinic-primary hover:underline hover:text-clinic-primary-hover active:scale-95 transition-all cursor-pointer py-1 px-3 rounded-xl bg-clinic-primary-light border border-clinic-primary/20 shadow-2xs">
            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">refresh</span>
            <span>{{ __('mobile.otp.resend_action') }}</span>
        </button>
    </div>
</div>
