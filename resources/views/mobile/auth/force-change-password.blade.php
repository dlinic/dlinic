<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>{{ __('mobile.force_change_password.page_title') }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" data-testid="force-change-password-page">

        <!-- Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header
            backUrl="/mobile/logout"
            :avatarImage="asset('images/dlinic/Dlinic_Symbol_Transparent.png')"
            :title="'Dlinic'"
            :subtitle="__('mobile.common.platform_subtitle')"
            :showThemeToggle="false"
            :showLanguageSwitcher="false"
        />

        <!-- Scrollable Form Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar px-6 py-5 flex flex-col [justify-content:safe_center] space-y-5 text-start">

            <!-- Security Alert Banner -->
            <div class="rounded-2xl border border-amber-300/70 bg-amber-50 dark:bg-amber-950/30 dark:border-amber-700/50 p-3.5 flex items-start gap-3">
                <span class="material-symbols-outlined text-amber-600 dark:text-amber-400 text-[22px] shrink-0 mt-0.5">shield_lock</span>
                <p class="text-xs font-bold text-amber-900 dark:text-amber-200 leading-relaxed">
                    {{ __('mobile.force_change_password.security_notice') }}
                </p>
            </div>

            <!-- Intro Heading -->
            <div class="space-y-2">
                <x-mobile.auth.intro
                    :title="__('mobile.force_change_password.title')"
                    :description="__('mobile.force_change_password.subtitle')"
                />
            </div>

            <!-- Form -->
            <form id="force-change-password-form" method="POST" action="/api/v1/auth/change-password" class="space-y-4" novalidate data-on-submit="return false;">
                @csrf

                <!-- Current / Temporary Password Field -->
                <x-mobile.auth.password-field
                    id="current-password-input"
                    toggleBtnId="toggle-current-password-btn"
                    toggleIconId="current-password-icon"
                    name="current_password"
                    value=""
                    :label="__('mobile.force_change_password.current_password_label')"
                    :placeholder="__('mobile.force_change_password.current_password_placeholder')"
                    autocomplete="current-password"
                    icon="key"
                />

                <!-- New Password Field -->
                <x-mobile.auth.password-field
                    id="new-password-input"
                    toggleBtnId="toggle-new-password-btn"
                    toggleIconId="new-password-icon"
                    name="password"
                    value=""
                    :label="__('mobile.new_password.password_label')"
                    :placeholder="__('mobile.new_password.password_placeholder')"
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
                    :label="__('mobile.new_password.confirm_label')"
                    :placeholder="__('mobile.new_password.confirm_placeholder')"
                    autocomplete="new-password"
                    icon="lock_clock"
                />
            </form>

        </div>

        <!-- Unified Sticky Action Bottom Bar -->
        <x-mobile.auth.sticky-bottom-action
            type="submit"
            formId="force-change-password-form"
            buttonId="force-change-submit-btn"
            buttonTextId="force-change-submit-text"
            buttonIconId="force-change-submit-icon"
            :btnText="__('mobile.force_change_password.btn_submit')"
            :btnIcon="null"
            :switchText="__('mobile.force_change_password.switch_text')"
            :switchActionText="__('mobile.force_change_password.logout_action')"
            switchActionUrl="/mobile/logout"
            :securityText="__('mobile.login.security_badge')"
        />

    </div>

    @push('scripts')
        @vite(['resources/js/mobile/pages/forceChangePasswordPage.js'])
    @endpush
</x-mobile.layout>
