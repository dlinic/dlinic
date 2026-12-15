<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>{{ __('mobile.preferences.page_title') }}</x-slot:title>

    <script nonce="{{ $cspNonce ?? '' }}">
        (function() {
            try {
                var isConfigured = localStorage.getItem('myclinic_preferences_configured');
                if (isConfigured === 'true' || isConfigured === '1') {
                    document.cookie = 'myclinic_preferences_configured=1; path=/; max-age=31536000; SameSite=Lax';
                    var token = localStorage.getItem('myclinic_auth_token') || localStorage.getItem('patient_token');
                    if (token) {
                        window.location.replace('/mobile/active-doctor');
                    } else {
                        var hasSeenOnboarding = localStorage.getItem('myclinic_has_seen_onboarding');
                        if (hasSeenOnboarding === '1' || hasSeenOnboarding === 'true') {
                            window.location.replace('/mobile/auth-welcome');
                        } else {
                            window.location.replace('/mobile/onboarding');
                        }
                    }
                }
            } catch (e) {}
        })();
    </script>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" id="preferences-page-root">

        <!-- 🔹 Top Brand Header -->
        <header class="w-full pb-3 px-6 flex items-center justify-center shrink-0 pt-safe-header" style="padding-top: max(2.75rem, calc(env(safe-area-inset-top, 0px) + 0.75rem));">
            @php
                $whiteLabelBranding = app(\App\Services\Mobile\WhiteLabelAppResolver::class)->brandingForRequest(request());
            @endphp
            <img src="{{ $whiteLabelBranding['logo_url'] ?? asset('images/dlinic/Dlinic_Logo_Transparent.png') }}"
                 alt="{{ $whiteLabelBranding['name'] ?? 'Dlinic' }}"
                 class="h-28 w-auto object-contain drop-shadow-sm" />
        </header>

        <!-- 🔹 Main Preferences Body -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar px-6 pt-2 pb-8 flex flex-col justify-between">
            
            <div class="space-y-6">
                <!-- Title & Description -->
                <div class="text-center space-y-1.5 pt-0">
                    <div class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-clinic-primary-soft text-clinic-primary text-xs font-bold">
                        <span class="material-symbols-outlined text-[15px]">tune</span>
                        <span id="pref-badge-text">{{ __('mobile.preferences.badge') }}</span>
                    </div>
                    <h1 class="text-2xl font-black text-clinic-text leading-tight mt-1" id="pref-main-title">
                        {{ __('mobile.preferences.title') }}
                    </h1>
                    <p class="text-xs text-clinic-muted max-w-[290px] mx-auto leading-relaxed mt-1" id="pref-main-desc">
                        {{ __('mobile.preferences.subtitle') }}
                    </p>
                </div>

                <!-- 1. Language Section -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between px-1">
                        <span class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[18px] text-clinic-primary">translate</span>
                            <span id="pref-lang-section-title">{{ __('mobile.preferences.lang_section') }}</span>
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-3.5">
                        <!-- Arabic Option Card -->
                        <div data-lang-choice="ar"
                             id="card-lang-ar"
                             class="pref-card relative p-4 rounded-2xl border-2 transition-all cursor-pointer flex flex-col items-center justify-center gap-2.5 border-clinic-primary bg-clinic-primary-soft/30 shadow-xs">
                            <div class="w-11 h-11 rounded-xl bg-clinic-card border border-clinic-border/60 flex items-center justify-center text-xl font-black text-clinic-text shadow-2xs">
                                {{ __('mobile.preferences.ar_short') }}
                            </div>
                            <div class="text-center">
                                <span class="text-sm font-black text-clinic-text block">{{ __('mobile.common.arabic') }}</span>
                                <span class="text-[11px] text-clinic-muted font-medium block mt-0.5">{{ __('mobile.preferences.ar_ltr_desc') }}</span>
                            </div>
                            <div class="pref-radio-check absolute top-3 ltr:right-3 rtl:left-3 w-5 h-5 rounded-full bg-clinic-primary text-white flex items-center justify-center text-[12px] shadow-xs" style="top: 12px; inset-inline-end: 12px;">
                                <span class="material-symbols-outlined text-[14px]">check</span>
                            </div>
                        </div>

                        <!-- English Option Card -->
                        <div data-lang-choice="en"
                             id="card-lang-en"
                             class="pref-card relative p-4 rounded-2xl border-2 transition-all cursor-pointer flex flex-col items-center justify-center gap-2.5 border-clinic-border bg-clinic-card hover:border-clinic-primary/50 shadow-2xs">
                            <div class="w-11 h-11 rounded-xl bg-clinic-card border border-clinic-border/60 flex items-center justify-center text-xl font-black text-clinic-text shadow-2xs font-mono">
                                EN
                            </div>
                            <div class="text-center">
                                <span class="text-sm font-black text-clinic-text block">{{ __('mobile.common.english') }}</span>
                                <span class="text-[11px] text-clinic-muted font-medium block mt-0.5">{{ __('mobile.preferences.en_ltr_desc') }}</span>
                            </div>
                            <div class="pref-radio-check hidden absolute top-3 ltr:right-3 rtl:left-3 w-5 h-5 rounded-full bg-clinic-primary text-white flex items-center justify-center text-[12px] shadow-xs" style="top: 12px; inset-inline-end: 12px;">
                                <span class="material-symbols-outlined text-[14px]">check</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Theme Mode Section -->
                <div class="space-y-3 pt-1">
                    <div class="flex items-center justify-between px-1">
                        <span class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[18px] text-clinic-primary">palette</span>
                            <span id="pref-theme-section-title">{{ __('mobile.preferences.theme_section') }}</span>
                        </span>
                        <span class="text-[11px] text-clinic-muted font-bold" id="theme-current-label">{{ __('mobile.preferences.live_preview') }}</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3.5">
                        <!-- Light Theme Card -->
                        <div data-theme-choice="light"
                             id="card-theme-light"
                             class="pref-card relative p-4 rounded-2xl border-2 transition-all cursor-pointer flex flex-col items-center justify-center gap-2.5 border-clinic-primary bg-clinic-primary-soft/30 shadow-xs">
                            <div class="w-11 h-11 rounded-xl bg-amber-500/10 text-amber-500 border border-amber-500/20 flex items-center justify-center shadow-2xs">
                                <span class="material-symbols-outlined text-[24px]">light_mode</span>
                            </div>
                            <div class="text-center">
                                <span class="text-sm font-black text-clinic-text block">{{ __('mobile.preferences.light_theme') }}</span>
                                <span class="text-[11px] text-clinic-muted font-medium block mt-0.5">{{ __('mobile.preferences.light_desc') }}</span>
                            </div>
                            <div class="pref-radio-check absolute top-3 ltr:right-3 rtl:left-3 w-5 h-5 rounded-full bg-clinic-primary text-white flex items-center justify-center text-[12px] shadow-xs" style="top: 12px; inset-inline-end: 12px;">
                                <span class="material-symbols-outlined text-[14px]">check</span>
                            </div>
                        </div>

                        <!-- Dark Theme Card -->
                        <div data-theme-choice="dark"
                             id="card-theme-dark"
                             class="pref-card relative p-4 rounded-2xl border-2 transition-all cursor-pointer flex flex-col items-center justify-center gap-2.5 border-clinic-border bg-clinic-card hover:border-clinic-primary/50 shadow-2xs">
                            <div class="w-11 h-11 rounded-xl bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 flex items-center justify-center shadow-2xs">
                                <span class="material-symbols-outlined text-[24px]">dark_mode</span>
                            </div>
                            <div class="text-center">
                                <span class="text-sm font-black text-clinic-text block">{{ __('mobile.preferences.dark_theme') }}</span>
                                <span class="text-[11px] text-clinic-muted font-medium block mt-0.5">{{ __('mobile.preferences.dark_desc') }}</span>
                            </div>
                            <div class="pref-radio-check hidden absolute top-3 ltr:right-3 rtl:left-3 w-5 h-5 rounded-full bg-clinic-primary text-white flex items-center justify-center text-[12px] shadow-xs" style="top: 12px; inset-inline-end: 12px;">
                                <span class="material-symbols-outlined text-[14px]">check</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- 🔹 Bottom Actions -->
            <div class="pt-8 pb-4 space-y-3.5">
                <button type="button"
                        id="save-preferences-btn"
                        class="w-full py-4 px-5 bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white font-black text-base rounded-2xl flex items-center justify-center gap-2.5 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                    <span id="btn-text">{{ __('mobile.preferences.apply_and_continue') }}</span>
                </button>
                <x-mobile.app-version />
            </div>

        </div>

    </div>

    @push('scripts')
        @php
            $prefTranslations = [
                'ar' => array_merge(
                    \Illuminate\Support\Facades\Lang::get('mobile.preferences', [], 'ar'),
                    ['version_label' => \Illuminate\Support\Facades\Lang::get('mobile.preferences.app_version_footer', [], 'ar')]
                ),
                'en' => array_merge(
                    \Illuminate\Support\Facades\Lang::get('mobile.preferences', [], 'en'),
                    ['version_label' => \Illuminate\Support\Facades\Lang::get('mobile.preferences.app_version_footer', [], 'en')]
                ),
            ];
        @endphp
        <script nonce="{{ $cspNonce ?? '' }}">
            window.__PREF_TRANSLATIONS__ = @json($prefTranslations);
        </script>
        @vite(['resources/js/mobile/pages/preferencesPage.js'])
    @endpush
</x-mobile.layout>
