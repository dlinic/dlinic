@props([
    'otpUrl' => '/mobile/login-otp',
    'registerUrl' => '/mobile/register',
    'guestBookingUrl' => '/mobile/booking',
])

{{--
    ==============================================================================
    🌟 Login Actions & Navigation Component
    ==============================================================================
--}}
<div class="space-y-4 pt-1 select-none">
    <!-- Remember Me Checkbox -->
    <div class="flex items-center justify-between">
        <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox"
                   name="remember"
                   value="1"
                   checked
                   class="w-4 h-4 rounded-md text-clinic-primary focus:ring-clinic-primary border-clinic-border cursor-pointer">
            <span class="text-xs font-bold text-clinic-text">{{ __('mobile.login.remember_me') }}</span>
        </label>
    </div>

    <!-- Primary Submit Button -->
    <button type="submit"
            id="login-submit-btn"
            class="w-full py-3.5 px-4 bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white font-black text-xs rounded-2xl flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/25 transition-all cursor-pointer">
        <span id="login-submit-text">{{ __('mobile.login.submit_btn') }}</span>
        <span class="material-symbols-outlined text-[18px] rtl:rotate-0 ltr:rotate-180" id="login-submit-icon" aria-hidden="true">arrow_back</span>
    </button>

    <!-- Register Link -->
    <div class="pt-2 text-center">
        <p class="text-xs text-clinic-muted font-bold">
            {{ __('mobile.login.no_account') }}
            <a href="{{ $registerUrl }}" class="text-clinic-primary font-black hover:underline ms-1">{{ __('mobile.login.register_link') }}</a>
        </p>
    </div>

</div>
