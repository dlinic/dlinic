<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>{{ __('mobile.register.page_title') }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">

        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header
            backUrl="/mobile/auth-welcome"
            :avatarImage="asset('images/dlinic/Dlinic_Symbol_Transparent.png')"
            :title="'Dlinic'"
            :subtitle="__('mobile.common.platform_subtitle')"
            :showThemeToggle="false"
            :showLanguageSwitcher="false"
        />

        <!-- 🔹 2. Scrollable Registration Form Content (Natural Native Flow) -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar px-6 py-5 space-y-5 text-start">

            <!-- Registration Intro -->
            <div class="space-y-2 pt-1">
                <x-mobile.auth.intro
                    :title="__('mobile.register.intro_title')"
                    :description="__('mobile.register.intro_desc')"
                />
            </div>

            <form id="register-form" method="POST" action="/mobile/register" class="space-y-4 pt-1" novalidate data-on-submit="return false;">
                @csrf

                <!-- Full Name Field -->
                <x-mobile.auth.register.name-field
                    name="name"
                    value=""
                    :label="__('mobile.identity.name_national') . ' *'"
                    :placeholder="__('mobile.identity.name_example')"
                />

                <!-- Phone Field -->
                <x-mobile.auth.phone-field
                    id="register-phone-input"
                    name="phone"
                    value=""
                    :label="__('mobile.register.phone_label') . ' *'"
                    :placeholder="__('mobile.register.phone_placeholder')"
                />

                <!-- National ID (or passport) -->
                <x-mobile.auth.register.identity-field />

                <!-- Gender & Birth Date: read from the national ID; typed only with a passport -->
                <div id="register-gender-birth-row" class="hidden">
                <x-mobile.auth.register.gender-age-row
                    genderName="gender"
                    birthDateName="birth_date"
                />
                </div>

                <!-- Password Field -->
                <x-mobile.auth.password-field
                    id="register-password-input"
                    toggleBtnId="toggle-register-password-btn"
                    toggleIconId="register-password-icon"
                    name="password"
                    value=""
                    :label="__('mobile.register.password_label') . ' *'"
                    :placeholder="__('mobile.register.password_placeholder')"
                    autocomplete="new-password"
                />

                <!-- Password Confirmation Field -->
                <x-mobile.auth.password-field
                    id="register-password-conf-input"
                    toggleBtnId="toggle-register-password-conf-btn"
                    toggleIconId="register-password-conf-icon"
                    name="password_confirmation"
                    value=""
                    :label="__('mobile.new_password.confirm_password_label') . ' *'"
                    :placeholder="__('mobile.new_password.confirm_password_placeholder')"
                    autocomplete="new-password"
                />

                <!-- Terms & Medical Consent Checkbox -->
                <div class="pt-1">
                    <x-mobile.auth.register.terms-check/>
                </div>
            </form>

        </div>

        @php
            $rawReturnTo = request('return_to');
            $safeReturnTo = null;
            if ($rawReturnTo && is_string($rawReturnTo)) {
                $host = parse_url($rawReturnTo, PHP_URL_HOST);
                $path = parse_url($rawReturnTo, PHP_URL_PATH);
                $query = parse_url($rawReturnTo, PHP_URL_QUERY);
                $isSameHost = empty($host) || $host === request()->getHost();
                if ($isSameHost && is_string($path) && str_starts_with($path, '/mobile/') && !str_starts_with($path, '//') && !str_contains($path, '\\')) {
                    $safeReturnTo = $path . ($query ? '?' . $query : '');
                }
            }

            $loginParams = array_filter([
                'clinic_id' => request('clinic_id'),
                'return_to' => $safeReturnTo,
            ]);
            $loginUrl = '/mobile/login' . (!empty($loginParams) ? '?' . http_build_query($loginParams) : '');
        @endphp

        <!-- 🔹 3. Unified Sticky Action Bottom Bar (Identical to Gateway Pattern) -->
        <x-mobile.auth.sticky-bottom-action
            type="submit"
            formId="register-form"
            buttonId="register-submit-btn"
            buttonTextId="register-submit-text"
            buttonIconId="register-submit-icon"
            :btnText="__('mobile.register.submit_btn')"
            :btnIcon="null"
            :switchText="__('mobile.register.already_have_account')"
            :switchActionText="__('mobile.register.login_link')"
            :switchActionUrl="$loginUrl"
            :securityText="__('mobile.login.security_badge')"
        />

        <!-- 🔹 4. Medical Terms & Conditions Slide-up Drawer Modal -->
        <x-mobile.auth.register.terms-modal/>

    </div>

    @push('scripts')
        @vite(['resources/js/mobile/pages/registerPage.js'])
    @endpush
</x-mobile.layout>
