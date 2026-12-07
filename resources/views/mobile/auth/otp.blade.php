@php
    $phone = request()->query('phone', '');
    $phone = is_string($phone) && preg_match('/^\\+?[0-9]{7,15}$/', $phone) ? $phone : '';
@endphp

<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>{{ __('mobile.otp.page_title') }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">

        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header
            backUrl="/mobile/login"
            :avatarImage="asset('images/dlinic/Dlinic_Symbol_Transparent.png')"
            :title="'Dlinic'"
            :subtitle="__('mobile.common.platform_subtitle')"
            :showThemeToggle="false"
            :showLanguageSwitcher="false"
        />

        <!-- 🔹 2. Scrollable OTP Form Content (Centered Vertically) -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar px-6 py-5 flex flex-col [justify-content:safe_center] space-y-6 text-center">

            <!-- Phone Intro -->
            <div class="pt-1">
                <x-mobile.auth.otp.intro
                    :phone="$phone"
                    changePhoneUrl="/mobile/login"
                />
            </div>

            <!-- 6-Digit Input Boxes -->
            <div class="py-2">
                <x-mobile.auth.otp.otp-digit-inputs
                    :length="6"
                    :defaultValues="[]"
                />
            </div>

            <!-- Resend Countdown Timer -->
            <div class="pt-1">
                <x-mobile.auth.otp.resend-timer
                    :seconds="45"
                />
            </div>

        </div>

        <!-- 🔹 3. Unified Sticky Action Bottom Bar (Identical to Gateway Pattern) -->
        <x-mobile.auth.sticky-bottom-action
            type="button"
            buttonId="otp-submit-btn"
            buttonTextId="otp-submit-text"
            buttonIconId="otp-submit-icon"
            btnText="{{ __('mobile.otp.btn_submit') }}"
            :btnIcon="null"
            switchText="{{ __('mobile.otp.trouble_text') }}"
            switchActionText="{{ __('mobile.otp.trouble_action') }}"
            switchActionUrl="/mobile/login"
            securityText="{{ __('mobile.common.security_encrypted') }}"
        />

    </div>

    @push('scripts')
        @vite(['resources/js/mobile/pages/loginOtpPage.js'])
    @endpush
</x-mobile.layout>
