/**
 * ==============================================================================
 * ⚙️ preferencesPage.js — Initial Setup Controller (Language & Theme Mode)
 * ==============================================================================
 */

export function initPreferencesPage() {
    let selectedLocale = localStorage.getItem('myclinic_locale') || document.documentElement.lang || 'ar';
    let selectedTheme = localStorage.getItem('myclinic_theme_mode')
        || (document.documentElement.classList.contains('dark') ? 'dark' : 'light');

    const cardLangAr = document.getElementById('card-lang-ar');
    const cardLangEn = document.getElementById('card-lang-en');
    const cardThemeLight = document.getElementById('card-theme-light');
    const cardThemeDark = document.getElementById('card-theme-dark');
    const saveBtn = document.getElementById('save-preferences-btn');
    const btnText = document.getElementById('btn-text');
    const mainTitle = document.getElementById('pref-main-title');
    const mainDesc = document.getElementById('pref-main-desc');

    function updateLanguageUI(locale) {
        selectedLocale = locale;
        const isAr = locale === 'ar';

        if (cardLangAr) {
            updateCardState(cardLangAr, isAr);
        }
        if (cardLangEn) {
            updateCardState(cardLangEn, !isAr);
        }

        const btnIcon = document.getElementById('btn-icon');
        const langTitle = document.getElementById('pref-lang-section-title');
        const themeTitle = document.getElementById('pref-theme-section-title');
        const themeCurrent = document.getElementById('theme-current-label');
        const badgeText = document.getElementById('pref-badge-text');
        const versionText = document.getElementById('pref-app-version');

        const prefMap = (typeof window !== 'undefined' && window.__PREF_TRANSLATIONS__) ? window.__PREF_TRANSLATIONS__ : null;
        const copy = prefMap && prefMap[locale] ? prefMap[locale] : null;

        document.documentElement.dir = isAr ? 'rtl' : 'ltr';
        document.documentElement.lang = isAr ? 'ar' : 'en';

        if (btnIcon) btnIcon.textContent = isAr ? 'arrow_back' : 'arrow_forward';

        if (copy) {
            if (btnText && copy.apply_and_continue) btnText.textContent = copy.apply_and_continue;
            if (mainTitle && copy.title) mainTitle.textContent = copy.title;
            if (mainDesc && copy.subtitle) mainDesc.textContent = copy.subtitle;
            if (langTitle && copy.lang_section) langTitle.textContent = copy.lang_section;
            if (themeTitle && copy.theme_section) themeTitle.textContent = copy.theme_section;
            if (themeCurrent && copy.live_preview) themeCurrent.textContent = copy.live_preview;
            if (badgeText && copy.badge) badgeText.textContent = copy.badge;
            if (versionText && copy.version_label) versionText.textContent = copy.version_label;
        } else if (!isAr) {
            if (btnText) btnText.textContent = 'Apply & Continue';
            if (mainTitle) mainTitle.textContent = 'Choose Language & Appearance';
            if (mainDesc) mainDesc.textContent = 'You can always modify these preferences anytime from your account settings.';
            if (langTitle) langTitle.textContent = 'App Language';
            if (themeTitle) themeTitle.textContent = 'Appearance';
            if (themeCurrent) themeCurrent.textContent = 'Live Preview';
            if (badgeText) badgeText.textContent = 'Initial Setup';
            if (versionText) versionText.textContent = 'Dlinic • Version 1.0.0';
        }
    }

    function updateThemeUI(theme) {
        selectedTheme = theme;
        const isDark = theme === 'dark';

        if (cardThemeLight) {
            updateCardState(cardThemeLight, !isDark);
        }
        if (cardThemeDark) {
            updateCardState(cardThemeDark, isDark);
        }

        // Live preview theme
        if (isDark) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    }

    function updateCardState(card, isSelected) {
        const check = card.querySelector('.pref-radio-check');
        if (isSelected) {
            card.classList.remove('border-clinic-border', 'bg-clinic-card');
            card.classList.add('border-clinic-primary', 'bg-clinic-primary-soft/30', 'shadow-xs');
            if (check) check.classList.remove('hidden');
        } else {
            card.classList.remove('border-clinic-primary', 'bg-clinic-primary-soft/30', 'shadow-xs');
            card.classList.add('border-clinic-border', 'bg-clinic-card');
            if (check) check.classList.add('hidden');
        }
    }

    // Attach listeners to Language cards
    if (cardLangAr) {
        cardLangAr.addEventListener('click', () => updateLanguageUI('ar'));
    }
    if (cardLangEn) {
        cardLangEn.addEventListener('click', () => updateLanguageUI('en'));
    }

    // Attach listeners to Theme cards
    if (cardThemeLight) {
        cardThemeLight.addEventListener('click', () => updateThemeUI('light'));
    }
    if (cardThemeDark) {
        cardThemeDark.addEventListener('click', () => updateThemeUI('dark'));
    }

    // Initialize state
    updateLanguageUI(selectedLocale);
    updateThemeUI(selectedTheme);

    // Save & Continue
    if (saveBtn) {
        saveBtn.addEventListener('click', () => {
            saveBtn.disabled = true;
            saveBtn.classList.add('opacity-80', 'pointer-events-none');

            // 1. Save to LocalStorage
            localStorage.setItem('myclinic_locale', selectedLocale);
            localStorage.setItem('myclinic_theme_mode', selectedTheme);
            localStorage.setItem('myclinic_preferences_configured', 'true');

            // 2. Save Cookies for server-side recognition
            try {
                document.cookie = `myclinic_locale=${selectedLocale}; path=/; max-age=31536000; SameSite=Lax`;
                document.cookie = `myclinic_theme_mode=${selectedTheme}; path=/; max-age=31536000; SameSite=Lax`;
                document.cookie = `myclinic_preferences_configured=1; path=/; max-age=31536000; SameSite=Lax`;
            } catch (_) {}

            const navigateNext = () => {
                const authToken = localStorage.getItem('myclinic_auth_token') || localStorage.getItem('patient_token') || localStorage.getItem('sanctum_token');
                const guard = localStorage.getItem('myclinic_auth_guard');
                if (authToken) {
                    if (guard === 'staff') {
                        window.location.href = '/mobile/doctor-admin/dashboard';
                    } else {
                        window.location.href = '/mobile/active-doctor';
                    }
                } else {
                    const hasSeenOnboarding = localStorage.getItem('myclinic_has_seen_onboarding');
                    if (hasSeenOnboarding === '1' || hasSeenOnboarding === 'true') {
                        window.location.href = '/mobile/auth-welcome';
                    } else {
                        window.location.href = '/mobile/onboarding';
                    }
                }
            };

            // 3. If user is authenticated, sync preferences directly to backend DB
            const authToken = localStorage.getItem('myclinic_auth_token') || localStorage.getItem('sanctum_token');
            if (authToken) {
                try {
                    fetch('/api/v1/auth/user-preferences', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Authorization': `Bearer ${authToken}`,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ locale: selectedLocale, theme_mode: selectedTheme })
                    }).catch(() => {});
                } catch (_) {}
            }

            // 4. Persist locale & theme to session/cookies via POST then navigate
            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                fetch(`/mobile/set-locale/${selectedLocale}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ locale: selectedLocale, theme_mode: selectedTheme })
                }).then(() => {
                    navigateNext();
                }).catch(() => {
                    navigateNext();
                });
            } catch (_) {
                navigateNext();
            }
        });
    }
}

// Auto-run when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPreferencesPage);
} else {
    initPreferencesPage();
}

document.addEventListener('mobile:navigated', () => {
    if (window.location.pathname.includes('/preferences')) {
        initPreferencesPage();
    }
});
