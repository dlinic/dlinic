/**
 * ==============================================================================
 * 🎨 themeManager.js — مدير الثيمات والألوان الديناميكية للعيادة
 * ==============================================================================
 * 
 * 💡 شرح تعليمي (Educational Concept):
 * هذا الموديول يتيح تحكمين أساسيين:
 * 1. التبديل بين الوضع الفاتح والداكن (Light/Dark Mode Toggle) وحفظ تفضيل المستخدم في LocalStorage.
 * 2. تطبيق هوية العيادة المخصصة (Custom Clinic Colors) عبر تعديل CSS Custom Properties برمجياً 
 *    في الـ Runtime بناءً على استجابة الـ API دون الحاجة لعمل Re-build للتطبيق!
 */

/**
 * تهيئة الثيم عند تحميل التطبيق لأول مرة
 */
export function initTheme() {
    // 1. فحص التفضيل المحفوظ للوضع الداكن/الفاتح
    const savedMode = localStorage.getItem('myclinic_theme_mode');
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

    if (savedMode === 'dark' || (!savedMode && prefersDark)) {
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }

    // 2. فحص وتطبيق ألوان العيادة المخصصة إذا كانت محفوظة محلياً
    const customColors = localStorage.getItem('myclinic_custom_branding');
    if (customColors) {
        try {
            applyClinicColors(JSON.parse(customColors));
        } catch (e) {
            console.error('Failed to parse cached clinic branding:', e);
        }
    }
}

/**
 * التبديل بين الوضع الليلي والفاتح (Toggle Dark/Light Mode)
 * @returns {'dark'|'light'} الوضع الجديد
 */
export function toggleThemeMode() {
    const isDark = document.documentElement.classList.toggle('dark');
    const newMode = isDark ? 'dark' : 'light';
    localStorage.setItem('myclinic_theme_mode', newMode);
    return newMode;
}

/**
 * تطبيق ألوان هوية العيادة برمجياً (Dynamic Color Injection)
 * يتيح للطبيب تغيير لونه الأساسي من السيتينج وينعكس فوراً على كامل التطبيق
 * 
 * @param {Object} branding - كائن يحتوي الألوان القادمة من الـ API
 * @param {string} [branding.primary_color] - اللون الأساسي (Hex)
 * @param {string} [branding.secondary_color] - اللون الثانوي (Hex)
 * @param {string} [branding.accent_color] - لون النجاح/التمييز (Hex)
 */
export function applyClinicColors(branding = {}) {
    const root = document.documentElement;

    if (branding.primary_color) {
        root.style.setProperty('--clinic-primary', branding.primary_color);
        // حفظ في الكاش ليعمل التطبيق بها فوراً في المرات القادمة
        localStorage.setItem('myclinic_custom_branding', JSON.stringify(branding));
    }

    if (branding.secondary_color) {
        root.style.setProperty('--clinic-border', branding.secondary_color);
    }

    if (branding.accent_color) {
        root.style.setProperty('--clinic-success', branding.accent_color);
    }
}
