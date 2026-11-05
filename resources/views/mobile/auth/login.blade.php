<x-mobile.layout :hideBottomNav="true">
    @php
        $role = $role ?? (request('role') === 'doctor' ? 'doctor' : 'patient');
    @endphp
    <x-slot:title>{{ $role === 'doctor' ? 'دخول الطبيب' : 'دخول المريض' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" data-role="{{ $role }}" data-testid="{{ $role }}-login-page">

        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header
            backUrl="/mobile/auth-welcome"
            :avatarImage="asset('images/dlinic/Dlinic_Symbol_Transparent.png')"
            :title="'Dlinic'"
            :subtitle="'منظومة الرعاية الصحية الذكية'"
            :showThemeToggle="false"
            :showLanguageSwitcher="false"
        />

        <!-- 🔹 2. Scrollable Login Form Content (Centered Vertically) -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar px-6 py-5 flex flex-col justify-center space-y-6 text-start">

            <!-- Welcome Intro & Brand Greeting -->
            <div class="space-y-2">
                    <x-mobile.auth.intro
                        :title="$role === 'doctor' ? 'تسجيل دخول الطبيب' : __('mobile.login.intro_title')"
                    :description="__('mobile.login.intro_desc')"
                />
            </div>

            <!-- Login Form -->
            <form id="login-form" data-role="{{ $role }}" method="POST" action="/mobile/login" class="space-y-4" novalidate onsubmit="return false;">
                @csrf

                <!-- Phone Field -->
                <x-mobile.auth.phone-field
                    id="login-phone-input"
                    name="phone"
                    value=""
                    :label="__('mobile.login.phone_label') . ' *'"
                    :placeholder="__('mobile.login.phone_placeholder')"
                />

                <!-- Password Field -->
                <x-mobile.auth.password-field
                    id="login-password-input"
                    toggleBtnId="toggle-password-btn"
                    toggleIconId="password-visibility-icon"
                    name="password"
                    value=""
                    :label="__('mobile.login.password_label') . ' *'"
                    :placeholder="__('mobile.login.password_placeholder')"
                    forgotPasswordUrl="/mobile/forgot-password"
                />

                <!-- Remember Me Checkbox -->
                <div class="flex items-center justify-between pt-1 select-none">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox"
                               name="remember"
                               value="1"
                               checked
                               class="w-4 h-4 rounded-md text-clinic-primary focus:ring-clinic-primary border-clinic-border cursor-pointer">
                        <span class="text-xs font-bold text-clinic-text">{{ __('mobile.login.remember_me') }}</span>
                    </label>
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

            $registerParams = array_filter([
                'clinic_id' => request('clinic_id'),
                'return_to' => $safeReturnTo,
            ]);
            $registerUrl = '/mobile/register' . (!empty($registerParams) ? '?' . http_build_query($registerParams) : '');
        @endphp

        <!-- 🔹 3. Unified Sticky Action Bottom Bar (Identical to Gateway Pattern) -->
            <x-mobile.auth.sticky-bottom-action
            type="submit"
            formId="login-form"
            buttonId="login-submit-btn"
            buttonTextId="login-submit-text"
            buttonIconId="login-submit-icon"
            :btnText="__('mobile.login.submit_btn')"
            :btnIcon="null"
            :switchText="__('mobile.login.no_account')"
            :switchActionText="__('mobile.login.register_link')"
            :switchActionUrl="$registerUrl"
            :securityText="__('mobile.login.security_badge')"
            />
            <div class="text-center text-xs mt-3"><a data-testid="switch-role-link" href="{{ $role === 'doctor' ? '/mobile/login?role=patient' : '/mobile/login?role=doctor' }}" class="text-clinic-primary font-bold">{{ $role === 'doctor' ? 'دخول المريض' : 'دخول الطبيب' }}</a></div>

    </div>

    @push('scripts')
        @vite(['resources/js/mobile/pages/loginPage.js'])
    @endpush
</x-mobile.layout>
