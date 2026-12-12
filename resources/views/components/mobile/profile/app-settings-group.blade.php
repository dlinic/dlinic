@props([
    'stats' => []
])

<div class="space-y-2 text-start">
    <div class="flex items-center justify-between px-1">
        <div class="flex items-center gap-2">
            <div class="w-6 h-6 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[15px]">manage_accounts</span>
            </div>
            <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.settings_title') }}</h3>
        </div>
        <span class="text-[10px] text-clinic-muted font-bold">{{ __('mobile.profile.components.settings_badge') }}</span>
    </div>

    <div class="bg-clinic-card rounded-2xl border border-clinic-border shadow-2xs overflow-hidden divide-y divide-clinic-border/60">
        <a href="/mobile/workspaces"
           class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div
                    class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[18px]">hub</span>
                </div>
                <div class="text-start min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">{{ __('mobile.profile.components.my_clinics_title') }}</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">{{ __('mobile.profile.components.my_clinics_desc') }}</span>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="text-[9px] font-black px-2 py-0.5 rounded-lg bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20">
                    {{ __('mobile.profile.components.my_clinics_badge') }}
                </span>
                <span class="material-symbols-outlined text-[18px] text-clinic-muted ltr:rotate-180 group-hover:-translate-x-1 transition-transform">chevron_left</span>
            </div>
        </a>

        <a href="/mobile/profile/payment-methods"
           class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div
                    class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 border border-indigo-500/20 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[18px]">credit_card</span>
                </div>
                <div class="text-start min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">{{ __('mobile.profile.components.payment_methods_title') }}</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">{{ __('mobile.profile.components.payment_methods_desc') }}</span>
                </div>
            </div>
            <span class="material-symbols-outlined text-[18px] text-clinic-muted ltr:rotate-180 group-hover:-translate-x-1 transition-transform">chevron_left</span>
        </a>

        @if (config('dlinic.store_enabled'))
        <a href="/mobile/store/orders-history"
           class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div
                    class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 border border-amber-500/20 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[18px]">shopping_bag</span>
                </div>
                <div class="text-start min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">{{ __('mobile.profile.components.store_orders_title') }}</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">{{ __('mobile.profile.components.store_orders_desc') }}</span>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="text-[9px] font-black px-2 py-0.5 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                    {{ __('mobile.profile.components.store_badge') }}
                </span>
                <span class="material-symbols-outlined text-[18px] text-clinic-muted ltr:rotate-180 group-hover:-translate-x-1 transition-transform">chevron_left</span>
            </div>
        </a>
        @endif

        <button type="button"
                onclick="window.openBackgroundGuide && window.openBackgroundGuide()"
                class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer text-start bg-transparent border-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-500/20 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[18px]">notifications_active</span>
                </div>
                <div class="text-start min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">{{ __('mobile.background_guide.settings_title') }}</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">{{ __('mobile.background_guide.settings_desc') }}</span>
                </div>
            </div>
            <span class="material-symbols-outlined text-[18px] text-clinic-muted ltr:rotate-180 group-hover:-translate-x-1 transition-transform">chevron_left</span>
        </button>

        <button type="button"
                id="settings-language-toggle-btn"
                onclick="window.toggleSettingsLanguage && window.toggleSettingsLanguage()"
                class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer text-start bg-transparent border-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0 border border-blue-500/20 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[18px]">translate</span>
                </div>
                <div class="text-start min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">{{ __('mobile.common.app_language') }}</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5" id="settings-current-lang-desc">
                        {{ app()->getLocale() === 'en' ? 'English (Current)' : 'العربية (الحالية)' }}
                    </span>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="text-[10px] font-black px-2.5 py-1 rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20 font-bold" id="settings-lang-badge">
                    {{ app()->getLocale() === 'en' ? 'English' : 'العربية' }}
                </span>
                <span class="material-symbols-outlined text-[18px] text-clinic-muted group-hover:-translate-x-1 transition-transform">swap_horiz</span>
            </div>
        </button>

        <button type="button"
                id="settings-theme-toggle-btn"
                onclick="window.toggleSettingsTheme && window.toggleSettingsTheme()"
                class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer text-start bg-transparent border-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0 border border-purple-500/20 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[18px]" id="settings-theme-icon">dark_mode</span>
                </div>
                <div class="text-start min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">{{ __('mobile.common.theme_appearance') }}</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5" id="settings-current-theme-desc">{{ __('mobile.profile.components.theme_desc') }}</span>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="text-[10px] font-black px-2.5 py-1 rounded-lg bg-purple-500/10 text-purple-600 dark:text-purple-400 border border-purple-500/20 font-bold" id="settings-theme-badge">
                    {{ __('mobile.profile.components.theme_light') }}
                </span>
                <span class="material-symbols-outlined text-[18px] text-clinic-muted group-hover:-translate-x-1 transition-transform">brightness_medium</span>
            </div>
        </button>
    </div>

    <script>
        (function() {
            var lightThemeLabel = @js(__('mobile.profile.components.theme_light'));
            var darkThemeLabel = @js(__('mobile.profile.components.theme_dark'));
            function updateSettingsUI() {
                var isDark = document.documentElement.classList.contains('dark') || localStorage.getItem('myclinic_theme_mode') === 'dark';
                var themeBadge = document.getElementById('settings-theme-badge');
                var themeIcon = document.getElementById('settings-theme-icon');
                if (themeBadge) {
                    themeBadge.textContent = isDark ? darkThemeLabel : lightThemeLabel;
                }
                if (themeIcon) {
                    themeIcon.textContent = isDark ? 'light_mode' : 'dark_mode';
                }
            }

            window.toggleSettingsTheme = function() {
                var isDark = document.documentElement.classList.toggle('dark');
                var newMode = isDark ? 'dark' : 'light';
                localStorage.setItem('myclinic_theme_mode', newMode);
                try { document.cookie = 'myclinic_theme_mode=' + newMode + '; path=/; max-age=31536000'; } catch (_) {}
                updateSettingsUI();

                var token = localStorage.getItem('myclinic_auth_token');
                if (token) {
                    fetch('/api/v1/auth/user-preferences', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'Authorization': 'Bearer ' + token
                        },
                        body: JSON.stringify({ theme_mode: newMode })
                    }).catch(function(e) { console.warn('Theme preference sync error:', e); });
                }
            };

            window.toggleSettingsLanguage = function() {
                var currentLocale = document.documentElement.lang || (localStorage.getItem('myclinic_locale') || 'ar');
                var nextLocale = currentLocale.toLowerCase().startsWith('en') ? 'ar' : 'en';

                localStorage.setItem('myclinic_locale', nextLocale);
                try { document.cookie = 'myclinic_locale=' + nextLocale + '; path=/; max-age=31536000'; } catch (_) {}

                var token = localStorage.getItem('myclinic_auth_token');
                if (token) {
                    fetch('/api/v1/auth/user-preferences', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'Authorization': 'Bearer ' + token
                        },
                        body: JSON.stringify({ locale: nextLocale })
                    }).catch(function(e) { console.warn('Locale preference sync error:', e); })
                    .finally(function() {
                        window.location.href = '/mobile/set-locale/' + nextLocale + '?redirect=/mobile/profile';
                    });
                } else {
                    window.location.href = '/mobile/set-locale/' + nextLocale + '?redirect=/mobile/profile';
                }
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', updateSettingsUI);
            } else {
                updateSettingsUI();
            }
        })();
    </script>
</div>
