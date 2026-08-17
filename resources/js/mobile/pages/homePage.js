/**
 * ==============================================================================
 * 🚀 homePage.js — كود الجافاسكريبت الحديث الخاص بالشاشة الرئيسية
 * ==============================================================================
 * 
 * 💡 شرح تعليمي (Educational Notes):
 * 1. نستخدم `import` لاستيراد الدوال من الـ Modules (ES6 Modules).
 * 2. نستخدم `async/await` للتعامل مع العمليات غير المتزامنة (Asynchronous Operations).
 * 3. نستخدم `document.addEventListener('DOMContentLoaded')` للتأكد من جاهزية الـ DOM قبل التعديل.
 * 4. نربط زر الثيم بموديول `themeManager.js` للتبديل الفوري بين Light/Dark Mode.
 */

import { initTheme, toggleThemeMode } from '../services/themeManager.js';
import { mockPatientHomeData, mockClinicConfig } from '../mocks/clinicMockData.js';

// تهيئة الصفحة عند اكتمال تحميل عناصر الـ DOM
document.addEventListener('DOMContentLoaded', () => {
    // 1. تهيئة وضع الثيم (Light / Dark)
    initTheme();
    setupThemeToggleButton();

    // 2. جلب وتعبئة بيانات الشاشة الرئيسية
    loadHomeData();
});

/**
 * دالة مسؤولة عن إعداد زر تبديل الثيم
 */
function setupThemeToggleButton() {
    const toggleBtn = document.getElementById('theme-toggle-btn');
    const themeIcon = document.getElementById('theme-icon');

    if (!toggleBtn) return;

    // تحديث أيقونة الزر حسب الوضع الحالي
    const updateIcon = () => {
        const isDark = document.documentElement.classList.contains('dark');
        if (themeIcon) {
            themeIcon.textContent = isDark ? 'light_mode' : 'dark_mode';
        }
    };

    updateIcon();

    // إضافة Event Listener للنقر
    toggleBtn.addEventListener('click', () => {
        toggleThemeMode();
        updateIcon();
    });
}

/**
 * دالة جلب بيانات المريض والعيادة وتحديث عناصر الشاشة
 */
async function loadHomeData() {
    try {
        // محاكاة استدعاء الـ API مع تأخير زمني بسيط (Simulated Network Latency)
        const homeData = mockPatientHomeData.data;
        const clinicData = mockClinicConfig.data.clinic;

        // 1. تحديث بيانات الهيدر
        const clinicNameEl = document.getElementById('clinic-name');
        if (clinicNameEl) {
            clinicNameEl.innerHTML = `<span class="w-2.5 h-2.5 rounded-full bg-clinic-primary animate-pulse"></span> ${clinicData.name}`;
        }

        // 2. تحديث تحية المريض
        const greetingEl = document.getElementById('patient-greeting');
        const statusEl = document.getElementById('patient-status-summary');
        if (greetingEl) greetingEl.textContent = `أهلاً بك، ${homeData.patient.name} 👋`;
        if (statusEl) statusEl.textContent = homeData.patient.health_status_summary;

        // 3. تحديث كارت الموعد القادم
        const apt = homeData.upcoming_appointment;
        if (apt) {
            const aptTypeEl = document.getElementById('apt-type');
            const aptDoctorEl = document.getElementById('apt-doctor');
            const aptTimeEl = document.getElementById('apt-time');
            const aptBranchEl = document.getElementById('apt-branch');

            if (aptTypeEl) aptTypeEl.textContent = apt.type;
            if (aptDoctorEl) aptDoctorEl.textContent = apt.doctor;
            if (aptTimeEl) aptTimeEl.textContent = `${apt.date_formatted} - ${apt.time}`;
            if (aptBranchEl) aptBranchEl.textContent = apt.branch;
        }

    } catch (error) {
        console.error('فشل في جلب بيانات الشاشة الرئيسية:', error);
    }
}
