<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>{{ __('mobile.complete_profile.page_title') }}</x-slot:title>

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            try {
                localStorage.removeItem('myclinic_custom_branding');
                var root = document.documentElement;
                ['--clinic-primary', '--clinic-primary-hover', '--clinic-primary-soft', '--clinic-primary-ghost', '--clinic-primary-light', '--clinic-primary-ring', '--clinic-accent', '--clinic-accent-hover'].forEach(function (p) {
                    root.style.removeProperty(p);
                });
            } catch (e) {
            }
        })();
    </script>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">

        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header
            backUrl="/mobile/register"
            :avatarImage="asset('images/dlinic/Dlinic_Symbol_Transparent.png')"
            :title="'Dlinic'"
            :subtitle="__('mobile.common.platform_subtitle')"
            :showThemeToggle="false"
            :showLanguageSwitcher="false"
        />

        <!-- 🔹 2. Scrollable Medical Profile Form Content (Natural Native Flow) -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar px-6 py-5 space-y-5 text-start">

            <!-- Intro Heading -->
            <div class="space-y-2 pt-1">
                <x-mobile.auth.intro
                    title="{{ __('mobile.complete_profile.title') }}"
                    description="{{ __('mobile.complete_profile.subtitle') }}"
                />
            </div>

            <!-- Form -->
            <form id="complete-profile-form" method="POST" action="/mobile/complete-profile" class="space-y-4 pt-1" data-on-submit="return false;">
                @csrf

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
                    $clinicId = request('clinic_id');
                    $skipUrl = $safeReturnTo ?: ($clinicId ? "/mobile/active-doctor?clinic_id={$clinicId}" : '/mobile/choose-doctor');
                @endphp

                @if ($safeReturnTo)
                    <input type="hidden" name="return_to" id="complete-profile-return-to" value="{{ $safeReturnTo }}">
                @endif
                @if ($clinicId)
                    <input type="hidden" name="clinic_id" id="complete-profile-clinic-id" value="{{ $clinicId }}">
                @endif

                <!-- Chronic Diseases Multi-Picker -->
                <x-mobile.auth.medical-profile.chronic-diseases-picker/>

                <!-- Blood Type Custom Selector -->
                <x-mobile.auth.medical-profile.blood-type-picker/>

                <!-- Drug Allergies Field -->
                <x-mobile.auth.medical-profile.allergies-field
                    name="allergies"
                    value=""
                    label="{{ __('mobile.complete_profile.allergies_label') }}"
                    placeholder="{{ __('mobile.complete_profile.allergies_placeholder') }}"
                />

                <!-- Emergency Contact Row -->
                <x-mobile.auth.medical-profile.emergency-contact-row
                    relName="emergency_relation"
                    phoneName="emergency_phone"
                    defaultRel=""
                    defaultPhone=""
                />
            </form>

        </div>

        <!-- 🔹 3. Unified Sticky Action Bottom Bar (Identical to Gateway Pattern) -->
        <x-mobile.auth.sticky-bottom-action
            type="submit"
            formId="complete-profile-form"
            buttonId="medical-profile-submit-btn"
            buttonTextId="medical-profile-submit-text"
            buttonIconId="medical-profile-submit-icon"
            :btnText="__('mobile.complete_profile.btn_submit')"
            :btnIcon="null"
            :switchText="__('mobile.home.skip_later_question')"
            :switchActionText="__('mobile.home.skip_now')"
            :switchActionUrl="$skipUrl"
            :securityText="__('mobile.login.security_badge')"
        />

    </div>

    @push('scripts')
        @vite(['resources/js/mobile/pages/completeProfilePage.js'])
    @endpush
</x-mobile.layout>
