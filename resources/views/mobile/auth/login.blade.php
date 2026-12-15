<x-mobile.layout :hideBottomNav="true">
    @php
        $role = $role ?? (request('role') === 'doctor' ? 'doctor' : 'patient');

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

        $loginContextParams = array_filter([
            'clinic_id' => request('clinic_id'),
            'return_to' => $safeReturnTo,
            'simulator' => request()->has('simulator') ? '1' : null,
        ]);
        $patientLoginUrl = '/mobile/login?' . http_build_query(array_merge($loginContextParams, ['role' => 'patient']));
        $doctorLoginUrl = '/mobile/login?' . http_build_query(array_merge($loginContextParams, ['role' => 'doctor']));
    @endphp
    <x-slot:title>{{ $role === 'doctor' ? __('mobile.login.doctor_page_title') : __('mobile.login.patient_page_title') }}</x-slot:title>

    {{-- Signed in on this phone but the server session ended: the page signs back in by
         itself and moves on, so cover the form meanwhile instead of flashing it. --}}
    <div id="login-restoring" class="hidden fixed inset-0 z-[300] bg-clinic-bg flex items-center justify-center">
        <div class="w-10 h-10 rounded-full border-4 border-clinic-primary/20 border-t-clinic-primary animate-spin"></div>
    </div>
    <script nonce="{{ $cspNonce ?? '' }}">
        try {
            if (localStorage.getItem('myclinic_auth_token') && localStorage.getItem('myclinic_clinic_id')) {
                document.getElementById('login-restoring').classList.remove('hidden');
                setTimeout(() => document.getElementById('login-restoring')?.classList.add('hidden'), 8000);
            }
        } catch (_) {}
    </script>
    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" data-role="{{ $role }}" data-testid="{{ $role }}-login-page">

        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header
            backUrl="/mobile/auth-welcome"
            :avatarImage="asset('images/dlinic/Dlinic_Symbol_Transparent.png')"
            :title="'Dlinic'"
            :subtitle="__('mobile.common.platform_subtitle')"
            :showThemeToggle="false"
            :showLanguageSwitcher="false"
        />

        <!-- 🔹 2. Scrollable Login Form Content (Centered Vertically) -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar px-6 py-5 flex flex-col [justify-content:safe_center] space-y-6 text-start">

            <!-- Account type switch: one form, explicit role context -->
            <div class="w-full max-w-md mx-auto space-y-2" data-login-role-tabs role="tablist" aria-label="{{ __('mobile.login.account_type_aria') }}">
                <p class="text-[11px] font-bold text-clinic-muted text-center">{{ __('mobile.login.choose_account_type') }}</p>
                <div class="grid grid-cols-2 gap-1.5 rounded-2xl bg-clinic-bg-subtle border border-clinic-border p-1.5">
                    <a href="{{ $patientLoginUrl }}"
                       data-login-role="patient"
                       role="tab"
                       aria-selected="{{ $role === 'patient' ? 'true' : 'false' }}"
                       class="flex items-center justify-center gap-2 rounded-xl px-3 py-3 text-xs font-black transition-all {{ $role === 'patient' ? 'bg-gradient-to-r from-clinic-primary to-clinic-accent text-white shadow-md' : 'text-clinic-muted hover:bg-clinic-card hover:text-clinic-primary' }}">
                        <span class="material-symbols-outlined text-[18px]">person</span>
                        <span>{{ __('mobile.login.tab_patient') }}</span>
                    </a>
                    <a href="{{ $doctorLoginUrl }}"
                       data-login-role="doctor"
                       role="tab"
                       aria-selected="{{ $role === 'doctor' ? 'true' : 'false' }}"
                       class="flex items-center justify-center gap-2 rounded-xl px-3 py-3 text-xs font-black transition-all {{ $role === 'doctor' ? 'bg-gradient-to-r from-clinic-primary to-clinic-accent text-white shadow-md' : 'text-clinic-muted hover:bg-clinic-card hover:text-clinic-primary' }}">
                        <span class="material-symbols-outlined text-[18px]">medical_services</span>
                        <span>{{ __('mobile.login.tab_doctor') }}</span>
                    </a>
                </div>
            </div>

            <!-- Welcome Intro & Brand Greeting -->
            <div class="space-y-2">
                    <x-mobile.auth.intro
                        :title="$role === 'doctor' ? __('mobile.login.doctor_intro_title') : __('mobile.login.intro_title')"
                    :description="__('mobile.login.intro_desc')"
                />
            </div>

            <!-- Login Form -->
            <form id="login-form" data-role="{{ $role }}" method="POST" action="/mobile/login" class="space-y-4" novalidate data-on-submit="return false;">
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
            $registerParams = array_filter([
                'clinic_id' => request('clinic_id'),
                'return_to' => $safeReturnTo,
            ]);
            $registerUrl = '/mobile/register' . (!empty($registerParams) ? '?' . http_build_query($registerParams) : '');
        @endphp

        {{-- Signing up is for patients; doctors and staff get their accounts from the clinic. --}}
        <!-- 🔹 3. Unified Sticky Action Bottom Bar (Identical to Gateway Pattern) -->
            <x-mobile.auth.sticky-bottom-action
            type="submit"
            formId="login-form"
            buttonId="login-submit-btn"
            buttonTextId="login-submit-text"
            buttonIconId="login-submit-icon"
            :btnText="__('mobile.login.submit_btn')"
            :btnIcon="null"
            :switchText="$role === 'doctor' ? null : __('mobile.login.no_account')"
            :switchActionText="$role === 'doctor' ? null : __('mobile.login.register_link')"
            :switchActionUrl="$role === 'doctor' ? null : $registerUrl"
            :securityText="__('mobile.login.security_badge')"
            />

    </div>

    @push('scripts')
        @vite(['resources/js/mobile/pages/loginPage.js'])
    @endpush
</x-mobile.layout>
