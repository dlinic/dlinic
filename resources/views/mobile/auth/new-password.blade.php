<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>{{ __('mobile.new_password.page_title') }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">

        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header
            backUrl="/mobile/login-otp"
            :avatarImage="asset('images/dlinic/Dlinic_Symbol_Transparent.png')"
            :title="'Dlinic'"
            :subtitle="__('mobile.common.platform_subtitle')"
            :showThemeToggle="false"
            :showLanguageSwitcher="false"
        />

        <!-- 🔹 2. Scrollable New Password Form Content (Centered Vertically) -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar px-6 py-5 flex flex-col [justify-content:safe_center] space-y-6 text-start">

            <!-- Intro Heading -->
            <div class="space-y-2 pt-1">
                <x-mobile.auth.intro
                    title="{{ __('mobile.new_password.title') }}"
                    description="{{ __('mobile.new_password.subtitle') }}"
                />
            </div>

            <!-- Form -->
            <form id="new-password-form" method="POST" action="/mobile/new-password" class="space-y-4 pt-1" novalidate data-on-submit="return false;">
                @csrf

                <!-- New Password Field -->
                <x-mobile.auth.password-field
                    id="new-password-input"
                    toggleBtnId="toggle-new-password-btn"
                    toggleIconId="new-password-icon"
                    name="password"
                    value=""
                    label="{{ __('mobile.new_password.password_label') }}"
                    placeholder="{{ __('mobile.new_password.password_placeholder') }}"
                    autocomplete="new-password"
                    icon="lock"
                />

                <!-- Dynamic Strength Meter -->
                <x-mobile.auth.new-password.strength-meter/>

                <!-- Confirm Password Field -->
                <x-mobile.auth.password-field
                    id="confirm-password-input"
                    toggleBtnId="toggle-confirm-password-btn"
                    toggleIconId="confirm-password-icon"
                    name="password_confirmation"
                    value=""
                    label="{{ __('mobile.new_password.confirm_label') }}"
                    placeholder="{{ __('mobile.new_password.confirm_placeholder') }}"
                    autocomplete="new-password"
                    icon="lock_clock"
                />
            </form>

        </div>

        <!-- 🔹 3. Unified Sticky Action Bottom Bar (Identical to Gateway Pattern) -->
        <x-mobile.auth.sticky-bottom-action
            type="submit"
            formId="new-password-form"
            buttonId="new-password-submit-btn"
            buttonTextId="new-password-submit-text"
            buttonIconId="new-password-submit-icon"
            btnText="{{ __('mobile.new_password.btn_submit') }}"
            :btnIcon="null"
            switchText="{{ __('mobile.new_password.remember_text') }}"
            switchActionText="{{ __('mobile.new_password.login_action') }}"
            switchActionUrl="/mobile/login"
            :securityText="__('mobile.login.security_badge')"
        />

    </div>

    @push('scripts')
        @vite(['resources/js/mobile/pages/newPasswordPage.js'])
    @endpush
</x-mobile.layout>
