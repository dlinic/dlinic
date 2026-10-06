{{--
    ==============================================================================
    🌟 SMS Verification Information Box Component
    ==============================================================================
--}}
<div class="p-3.5 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/70 shadow-2xs space-y-1.5 text-start select-none">
    <div class="flex items-center gap-2 text-clinic-primary">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">sms</span>
        <h4 class="text-xs font-black text-clinic-text">{{ __('mobile.forgot_password.sms_card_title') }}</h4>
    </div>
    <p class="text-[11px] text-clinic-muted font-bold leading-relaxed">
        {{ __('mobile.forgot_password.sms_card_desc') }}
    </p>
</div>
