<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>{{ __('mobile.forgot_password.page_title') }}</x-slot:title>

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

        <!-- 🔹 2. Scrollable Forgot Password Form Content (Centered Vertically) -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar px-6 py-5 flex flex-col [justify-content:safe_center] space-y-6 text-start">

            <!-- Forgot Intro -->
            <div class="space-y-2 pt-1">
                <x-mobile.auth.intro
                    title="{{ __('mobile.forgot_password.title') }}"
                    description="{{ __('mobile.forgot_password.subtitle') }}"
                />
            </div>

            <!-- Forgot Form -->
            <form id="forgot-form" method="POST" action="/mobile/forgot-password" class="space-y-4 pt-1" novalidate data-on-submit="return false;">
                @csrf

                <!-- Phone Field -->
                <x-mobile.auth.phone-field
                    id="forgot-phone-input"
                    name="phone"
                    value=""
                    label="{{ __('mobile.forgot_password.phone_label') }}"
                    placeholder="{{ __('mobile.login.phone_placeholder') }}"
                />

                <!-- SMS Information Card -->
                <div class="pt-2">
                    <x-mobile.auth.forgot-password.sms-info-box/>
                </div>
            </form>

        </div>

        <!-- 🔹 3. Unified Sticky Action Bottom Bar (Identical to Gateway Pattern) -->
        <x-mobile.auth.sticky-bottom-action
            type="submit"
            formId="forgot-form"
            buttonId="forgot-submit-btn"
            buttonTextId="forgot-submit-text"
            buttonIconId="forgot-submit-icon"
            btnText="{{ __('mobile.forgot_password.btn_submit') }}"
            :btnIcon="null"
            switchText="{{ __('mobile.forgot_password.remember_text') }}"
            switchActionText="{{ __('mobile.forgot_password.login_action') }}"
            switchActionUrl="/mobile/login"
            :securityText="__('mobile.login.security_badge')"
        />

    </div>

    @push('scripts')
        @vite(['resources/js/mobile/pages/forgotPasswordPage.js'])
    @endpush
</x-mobile.layout>
