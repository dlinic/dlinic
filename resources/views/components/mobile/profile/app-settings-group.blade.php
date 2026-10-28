@props([
    'stats' => []
])

<div class="space-y-2 text-right">
    <div class="flex items-center justify-between px-1">
        <div class="flex items-center gap-2">
            <div class="w-6 h-6 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[15px]">manage_accounts</span>
            </div>
            <h3 class="text-xs font-black text-clinic-text">إعدادات الحساب والتطبيق</h3>
        </div>
        <span class="text-[10px] text-clinic-muted font-bold">الحساب والخدمات</span>
    </div>

    <div class="bg-clinic-card rounded-2xl border border-clinic-border shadow-2xs overflow-hidden divide-y divide-clinic-border/60">
        <!-- 1. قائمة الأطباء والعيادات المضافة -->
        <a href="/mobile/workspaces"
           class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div
                    class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[18px]">hub</span>
                </div>
                <div class="text-right min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">قائمة الأطباء وعياداتي</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">التبديل بين الأطباء وإضافة كود جديد</span>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="text-[9px] font-black px-2 py-0.5 rounded-lg bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20">
                    3 أطباء
                </span>
                <span class="material-symbols-outlined text-[18px] text-clinic-muted group-hover:-translate-x-1 transition-transform">chevron_left</span>
            </div>
        </a>

        <!-- 2. أفراد العائلة والتابعين -->
        <a href="/mobile/profile/family-members"
           class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div
                    class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 border border-amber-500/20 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[18px]">groups</span>
                </div>
                <div class="text-right min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">أفراد العائلة والتابعين</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">حجز ومتابعة ملفات الأبناء والأسرة</span>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <span
                    class="text-[9px] font-black px-2 py-0.5 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 font-mono">
                    {{ $stats['family_members'] ?? 2 }} أفراد
                </span>
                <span class="material-symbols-outlined text-[18px] text-clinic-muted group-hover:-translate-x-1 transition-transform">chevron_left</span>
            </div>
        </a>

        <!-- 3. طرق الدفع والمحافظ الإلكترونية -->
        <a href="/mobile/profile/payment-methods"
           class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div
                    class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 border border-indigo-500/20 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[18px]">credit_card</span>
                </div>
                <div class="text-right min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">طرق الدفع والمحافظ</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">البطاقات البنكية وفودافون كاش</span>
                </div>
            </div>
            <span class="material-symbols-outlined text-[18px] text-clinic-muted group-hover:-translate-x-1 transition-transform">chevron_left</span>
        </a>

        <!-- 4. بطاقة التأمين الطبي -->
        <a href="/mobile/profile/insurance"
           class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div
                    class="w-8 h-8 rounded-xl bg-teal-500/10 text-teal-600 dark:text-teal-400 flex items-center justify-center shrink-0 border border-teal-500/20 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[18px]">health_and_safety</span>
                </div>
                <div class="text-right min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">التأمين الطبي والشركاء</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">بوبا للتأمين • نسبة التغطية 85%</span>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="text-[9px] font-black px-2 py-0.5 rounded-lg bg-teal-500/10 text-teal-600 dark:text-teal-400 border border-teal-500/20 font-mono">
                    {{ $stats['insurance_provider'] ?? 'بوبا مصر' }}
                </span>
                <span class="material-symbols-outlined text-[18px] text-clinic-muted group-hover:-translate-x-1 transition-transform">chevron_left</span>
            </div>
        </a>

        <!-- 5. برنامج الإحالة ونقاط المكافأة -->
        <a href="/mobile/profile/referral"
           class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div
                    class="w-8 h-8 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0 border border-rose-500/20 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[18px]">card_giftcard</span>
                </div>
                <div class="text-right min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">دعوة أصدقاء ونقاط مكافأة</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">شارك رابط العيادة واكسب خصومات كشف</span>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="text-[9px] font-black px-2 py-0.5 rounded-lg bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20 font-mono">
                    {{ $stats['referral_points'] ?? 350 }} نقطة
                </span>
                <span class="material-symbols-outlined text-[18px] text-clinic-muted group-hover:-translate-x-1 transition-transform">chevron_left</span>
            </div>
        </a>

        <!-- 5.5. متجر العيادة والطلبات السابقة -->
        <a href="/mobile/store/orders-history"
           class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer">
            <div class="flex items-center gap-3 min-w-0">
                <div
                    class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 border border-amber-500/20 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[18px]">shopping_bag</span>
                </div>
                <div class="text-right min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">طلبات ومشتريات المتجر</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">تتبع الشحنات والمستلزمات الطبية السابقة</span>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="text-[9px] font-black px-2 py-0.5 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                    المتجر
                </span>
                <span class="material-symbols-outlined text-[18px] text-clinic-muted group-hover:-translate-x-1 transition-transform">chevron_left</span>
            </div>
        </a>

        <!-- 6. لغة التطبيق (App Language) -->
        <button type="button"
                id="settings-language-toggle-btn"
                onclick="window.toggleSettingsLanguage && window.toggleSettingsLanguage()"
                class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer text-right bg-transparent border-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0 border border-blue-500/20 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[18px]">translate</span>
                </div>
                <div class="text-right min-w-0">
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

        <!-- 7. مظهر التطبيق (Theme Mode: Dark / Light) -->
        <button type="button"
                id="settings-theme-toggle-btn"
                onclick="window.toggleSettingsTheme && window.toggleSettingsTheme()"
                class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle/70 active:scale-[0.99] transition-all group cursor-pointer text-right bg-transparent border-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0 border border-purple-500/20 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[18px]" id="settings-theme-icon">dark_mode</span>
                </div>
                <div class="text-right min-w-0">
                    <span class="text-xs font-black text-clinic-text block truncate">{{ __('mobile.common.theme_appearance') }}</span>
                    <span class="text-[10px] text-clinic-muted font-medium block mt-0.5" id="settings-current-theme-desc">التبديل بين الوضع الليلي والنهاري</span>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="text-[10px] font-black px-2.5 py-1 rounded-lg bg-purple-500/10 text-purple-600 dark:text-purple-400 border border-purple-500/20 font-bold" id="settings-theme-badge">
                    الوضع الفاتح
                </span>
                <span class="material-symbols-outlined text-[18px] text-clinic-muted group-hover:-translate-x-1 transition-transform">brightness_medium</span>
            </div>
        </button>
    </div>

    <script>
        (function() {
            function updateSettingsUI() {
                var isDark = document.documentElement.classList.contains('dark') || localStorage.getItem('myclinic_theme_mode') === 'dark';
                var themeBadge = document.getElementById('settings-theme-badge');
                var themeIcon = document.getElementById('settings-theme-icon');
                if (themeBadge) {
                    themeBadge.textContent = isDark ? 'الوضع الداكن' : 'الوضع الفاتح';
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
