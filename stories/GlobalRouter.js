/**
 * 🌐 GlobalRouter.js - Master Navigation Engine for MyClinic Prototype
 * يتيح التفاعل الكامل والانتقال الفوري بين الشاشات والـ 58 فلو في Storybook
 */

// Import all 58 screen creators
import { createHomeScreen } from './HomeScreen.js';
import { createBookingScreen } from './BookingScreen.js';
import { createBookingPaymentScreen } from './BookingPaymentScreen.js';
import { createBookingSuccessScreen } from './BookingSuccessScreen.js';
import { createMyAppointmentsScreen } from './MyAppointmentsScreen.js';
import { createAppointmentDetailsScreen } from './AppointmentDetailsScreen.js';
import { createLiveChatScreen } from './LiveChatScreen.js';
import { createVideoConsultationScreen } from './VideoConsultationScreen.js';
import { createWaitlistScreen } from './WaitlistScreen.js';
import { createPatientProfileScreen } from './PatientProfileScreen.js';
import { createEditProfileScreen } from './EditProfileScreen.js';
import { createPrescriptionsScreen } from './PrescriptionsScreen.js';
import { createLabReportsScreen } from './LabReportsScreen.js';
import { createNotificationsCenterScreen } from './NotificationsCenterScreen.js';
import { createMedicalHistoryScreen } from './MedicalHistoryScreen.js';
import { createEmergencySOSScreen } from './EmergencySOSScreen.js';
import { createPatientFeedbackSuggestionsScreen } from './PatientFeedbackSuggestionsScreen.js';
import { createBloodPressureTrackerScreen } from './BloodPressureTrackerScreen.js';
import { createClinicServicesScreen } from './ClinicServicesScreen.js';
import { createPaymentMethodsScreen } from './PaymentMethodsScreen.js';
import { createHealthArticlesTipsScreen } from './HealthArticlesTipsScreen.js';
import { createArticleDetailScreen } from './ArticleDetailScreen.js';
import { createDoctorStoryVideoScreen } from './DoctorStoryVideoScreen.js';
import { createFamilyMembersScreen } from './FamilyMembersScreen.js';
import { createBranchLocatorMapScreen } from './BranchLocatorMapScreen.js';
import { createAppSettingsScreen } from './AppSettingsScreen.js';
import { createHelpCenterFAQScreen } from './HelpCenterFAQScreen.js';
import { createInsurancePartnersScreen } from './InsurancePartnersScreen.js';
import { createHomeVisitBookingScreen } from './HomeVisitBookingScreen.js';
import { createOnboardingWelcomeScreen } from './OnboardingWelcomeScreen.js';
import { createDietNutritionGuideScreen } from './DietNutritionGuideScreen.js';
import { createReferralProgramScreen } from './ReferralProgramScreen.js';
import { createMedicationRefillRequestScreen } from './MedicationRefillRequestScreen.js';
import { createDoctorCertificatesAwardsScreen } from './DoctorCertificatesAwardsScreen.js';
import { createDoctorProfileBranchesScreen } from './DoctorProfileBranchesScreen.js';
import { createAuthWelcomeScreen } from './AuthWelcomeScreen.js';
import { createLoginScreen } from './LoginScreen.js';
import { createRegisterScreen } from './RegisterScreen.js';
import { createLoginOtpScreen } from './LoginOtpScreen.js';
import { createForgotPasswordScreen } from './ForgotPasswordScreen.js';
import { createNewPasswordScreen } from './NewPasswordScreen.js';
import { createCompleteMedicalProfileScreen } from './CompleteMedicalProfileScreen.js';
import { createStaffDoctorDashboardScreen } from './StaffDoctorDashboardScreen.js';
import { createDoctorRxBuilderScreen } from './DoctorRxBuilderScreen.js';
import { createSecretaryQueueScannerScreen } from './SecretaryQueueScannerScreen.js';
import { createNurseVitalsIntakeScreen } from './NurseVitalsIntakeScreen.js';
import { createWorkspaceSelectorScreen } from './WorkspaceSelectorScreen.js';
import { createStaffManagementScreen } from './StaffManagementScreen.js';
import { createDoctorScheduleExceptionsScreen } from './DoctorScheduleExceptionsScreen.js';
import { createStaffPatientsListScreen } from './StaffPatientsListScreen.js';
import { createClinicRevenueReportScreen } from './ClinicRevenueReportScreen.js';
import { createUploadClinicStoryScreen } from './UploadClinicStoryScreen.js';
import { createStaffChatConversationsScreen } from './StaffChatConversationsScreen.js';
import { createScanWorkspaceQrScreen } from './ScanWorkspaceQrScreen.js';
import { createRealtimeQueueTrackerScreen } from './RealtimeQueueTrackerScreen.js';
import { createRescheduleCancelAppointmentScreen } from './RescheduleCancelAppointmentScreen.js';
import { createVideoCallWaitingRoomScreen } from './VideoCallWaitingRoomScreen.js';
import { createPatientFeedbackManagementScreen } from './PatientFeedbackManagementScreen.js';
import { createChooseDoctorGatewayScreen } from './ChooseDoctorGatewayScreen.js';
import { createMedicineReminderAlarmScreen } from './MedicineReminderAlarmScreen.js';
import { createDigitalInvoiceReceiptScreen } from './DigitalInvoiceReceiptScreen.js';
import { createEmptyStateOfflineScreen } from './EmptyStateOfflineScreen.js';
import { createClinicStoreCatalogScreen } from './ClinicStoreCatalogScreen.js';
import { createProductDetailScreen } from './ProductDetailScreen.js';
import { createStoreCartCheckoutScreen } from './StoreCartCheckoutScreen.js';
import { createStoreOrderTrackingScreen } from './StoreOrderTrackingScreen.js';

// Doctor Admin & Control Portal Screens
import { createDoctorAdminDashboardScreen } from './doctor_admin/DoctorAdminDashboardScreen.js';
import { createDoctorStaffListScreen } from './doctor_admin/DoctorStaffListScreen.js';
import { createDoctorAddEditStaffScreen } from './doctor_admin/DoctorAddEditStaffScreen.js';
import { createDoctorAppBrandingScreen } from './doctor_admin/DoctorAppBrandingScreen.js';
import { createDoctorAppFeaturesToggleScreen } from './doctor_admin/DoctorAppFeaturesToggleScreen.js';
import { createDoctorBranchesSchedulesScreen } from './doctor_admin/DoctorBranchesSchedulesScreen.js';
import { createDoctorServicesPricingScreen } from './doctor_admin/DoctorServicesPricingScreen.js';
import { createDoctorRxMedicinesHubScreen } from './doctor_admin/DoctorRxMedicinesHubScreen.js';
import { createDoctorContentStoriesScreen } from './doctor_admin/DoctorContentStoriesScreen.js';
import { createDoctorFinanceReportsScreen } from './doctor_admin/DoctorFinanceReportsScreen.js';
import { createDoctorPatientReviewsScreen } from './doctor_admin/DoctorPatientReviewsScreen.js';
import { createDoctorBroadcastNotificationsScreen } from './doctor_admin/DoctorBroadcastNotificationsScreen.js';
import { createDoctorAdminAuditLogScreen } from './doctor_admin/DoctorAdminAuditLogScreen.js';
import { createDoctorPromoCouponsScreen } from './doctor_admin/DoctorPromoCouponsScreen.js';
import { createDoctorPrintableRxScreen } from './doctor_admin/DoctorPrintableRxScreen.js';
import { createDoctorProductsStoreAdminScreen } from './doctor_admin/DoctorProductsStoreAdminScreen.js';
import { createDoctorStoreOrdersManagementScreen } from './doctor_admin/DoctorStoreOrdersManagementScreen.js';

// Dynamic Theme & Typography Manager
import {
    applyClinicColors,
    applyClinicFont,
    applyClinicFontScale,
    applyClinicThemeConfig,
    getAppliedThemeConfig
} from '../resources/js/mobile/services/themeManager.js';

export const allScreenRenderers = {
    home: () => createHomeScreen(),
    choose_doctor_gateway: () => createChooseDoctorGatewayScreen(),
    admin_dashboard: () => createDoctorAdminDashboardScreen(),
    admin_staff_list: () => createDoctorStaffListScreen(),
    admin_add_staff: () => createDoctorAddEditStaffScreen(),
    admin_branding: () => createDoctorAppBrandingScreen(),
    admin_features: () => createDoctorAppFeaturesToggleScreen(),
    admin_branches: () => createDoctorBranchesSchedulesScreen(),
    admin_services: () => createDoctorServicesPricingScreen(),
    admin_rx_medicines: () => createDoctorRxMedicinesHubScreen(),
    admin_content: () => createDoctorContentStoriesScreen(),
    admin_finance: () => createDoctorFinanceReportsScreen(),
    admin_reviews: () => createDoctorPatientReviewsScreen(),
    admin_notifications: () => createDoctorBroadcastNotificationsScreen(),
    admin_audit_log: () => createDoctorAdminAuditLogScreen(),
    admin_coupons: () => createDoctorPromoCouponsScreen(),
    admin_printable_rx: () => createDoctorPrintableRxScreen(),
    admin_store_products: () => createDoctorProductsStoreAdminScreen(),
    admin_store_orders: () => createDoctorStoreOrdersManagementScreen(),
    store_catalog: () => createClinicStoreCatalogScreen(),
    product_detail: () => createProductDetailScreen(),
    store_cart: () => createStoreCartCheckoutScreen(),
    order_tracking: () => createStoreOrderTrackingScreen(),
    booking: () => createBookingScreen(),
    payment: () => createBookingPaymentScreen(),
    success: () => createBookingSuccessScreen(),
    appointments: () => createMyAppointmentsScreen(),
    ticket: () => createAppointmentDetailsScreen(),
    invoice_receipt: () => createDigitalInvoiceReceiptScreen(),
    medicine_reminder: () => createMedicineReminderAlarmScreen(),
    offline_empty: () => createEmptyStateOfflineScreen(),
    chat: () => createLiveChatScreen(),
    video: () => createVideoConsultationScreen(),
    waitlist: () => createWaitlistScreen(),
    notifications: () => createNotificationsCenterScreen(),
    profile: () => createPatientProfileScreen(),
    edit_profile: () => createEditProfileScreen(),
    prescriptions: () => createPrescriptionsScreen(),
    refill: () => createMedicationRefillRequestScreen(),
    reports: () => createLabReportsScreen(),
    tracker: () => createBloodPressureTrackerScreen(),
    history: () => createMedicalHistoryScreen(),
    emergency: () => createEmergencySOSScreen(),
    feedback: () => createPatientFeedbackSuggestionsScreen(),
    review: () => createPatientFeedbackSuggestionsScreen(),
    services: () => createClinicServicesScreen(),
    branches: () => createBranchLocatorMapScreen(),
    doctor_profile: () => createDoctorProfileBranchesScreen(),
    credentials: () => createDoctorCertificatesAwardsScreen(),
    story: () => createDoctorStoryVideoScreen(),
    articles: () => createHealthArticlesTipsScreen(),
    article_detail: () => createArticleDetailScreen(),
    nutrition: () => createDietNutritionGuideScreen(),
    instructions: () => createDietNutritionGuideScreen(),
    diet_instructions: () => createDietNutritionGuideScreen(),
    family: () => createFamilyMembersScreen(),
    payment_methods: () => createPaymentMethodsScreen(),
    insurance: () => createInsurancePartnersScreen(),
    referral: () => createReferralProgramScreen(),
    home_visit: () => createHomeVisitBookingScreen(),
    onboarding: () => createOnboardingWelcomeScreen(),
    auth_welcome: () => createAuthWelcomeScreen(),
    login: () => createLoginScreen(),
    register: () => createRegisterScreen(),
    otp: () => createLoginOtpScreen(),
    forgot_password: () => createForgotPasswordScreen(),
    new_password: () => createNewPasswordScreen(),
    complete_medical_profile: () => createCompleteMedicalProfileScreen(),
    staff_dashboard: () => createStaffDoctorDashboardScreen(),
    doctor_rx: () => createDoctorRxBuilderScreen(),
    secretary_scanner: () => createSecretaryQueueScannerScreen(),
    nurse_vitals: () => createNurseVitalsIntakeScreen(),
    workspaces: () => createWorkspaceSelectorScreen(),
    staff_management: () => createStaffManagementScreen(),
    doctor_schedule: () => createDoctorScheduleExceptionsScreen(),
    staff_patients: () => createStaffPatientsListScreen(),
    clinic_revenue: () => createClinicRevenueReportScreen(),
    upload_story: () => createUploadClinicStoryScreen(),
    staff_chat: () => createStaffChatConversationsScreen(),
    scan_workspace_qr: () => createScanWorkspaceQrScreen(),
    queue_tracker: () => createRealtimeQueueTrackerScreen(),
    reschedule: () => createRescheduleCancelAppointmentScreen(),
    video_waiting_room: () => createVideoCallWaitingRoomScreen(),
    feedback_management: () => createPatientFeedbackManagementScreen(),
    doctor_reviews: () => createPatientFeedbackManagementScreen(),
    settings: () => createAppSettingsScreen(),
    help: () => createHelpCenterFAQScreen(),
};

// Global Navigation History State
let navigationHistory = ['home'];

export function showToast(message, type = 'success') {
    const existing = document.getElementById('global-clinic-toast');
    if (existing) existing.remove();

    const toast = document.createElement('div');
    toast.id = 'global-clinic-toast';
    toast.className = `fixed top-6 left-1/2 -translate-x-1/2 z-[9999] px-4 py-2.5 rounded-2xl shadow-xl border flex items-center gap-2 text-xs font-bold font-cairo transition-all duration-300 transform translate-y-0 opacity-100 ${
        type === 'success' 
            ? 'bg-emerald-600 text-white border-emerald-400/40 shadow-emerald-600/30' 
            : 'bg-slate-900 text-white border-slate-700 shadow-slate-900/40'
    }`;
    toast.innerHTML = `
        <span class="material-symbols-outlined text-[18px]">${type === 'success' ? 'check_circle' : 'info'}</span>
        <span>${message}</span>
    `;
    document.body.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translate(-50%, -20px)';
        setTimeout(() => toast.remove(), 300);
    }, 2400);
}

/**
 * Perform smooth screen transition inside target simulator container
 */
export function navigateToScreen(targetContainer, screenKey, isBack = false) {
    if (!allScreenRenderers[screenKey]) return;

    if (!isBack && navigationHistory[navigationHistory.length - 1] !== screenKey) {
        navigationHistory.push(screenKey);
    }

    const htmlContent = allScreenRenderers[screenKey]();
    
    const applyDomChange = () => {
        const storybookRoot = document.getElementById('storybook-root');
        const simWrapper = document.getElementById('active-mobile-simulator');
        const phoneContainer = document.querySelector('.relative.w-\\[390px\\]');

        if (simWrapper) {
            simWrapper.innerHTML = htmlContent;
        } else if (phoneContainer) {
            phoneContainer.outerHTML = htmlContent;
        } else if (storybookRoot) {
            storybookRoot.innerHTML = htmlContent;
        }

        // Scroll to top
        const scrollable = document.querySelector('.overflow-y-auto');
        if (scrollable) scrollable.scrollTop = 0;
    };

    if (document.startViewTransition) {
        document.startViewTransition(() => {
            applyDomChange();
        });
    } else {
        applyDomChange();
    }
}

export function handleBackNavigation(targetContainer) {
    if (navigationHistory.length > 1) {
        navigationHistory.pop();
        const prevScreen = navigationHistory[navigationHistory.length - 1];
        navigateToScreen(targetContainer, prevScreen, true);
    } else {
        navigateToScreen(targetContainer, 'home', true);
    }
}

/**
 * Universal Click Interceptor that handles all user interactions in Storybook
 */
export function handleGlobalClick(e) {
    // Check if clicked element or parent is interactive
    let el = e.target;
    const rootPhone = el.closest('.relative') || document.querySelector('.relative.w-\\[390px\\]') || document.getElementById('active-mobile-simulator') || document.getElementById('storybook-root');
    if (!rootPhone) return;

    // Dark Mode Toggle Button
    const themeBtn = el.closest('#theme-toggle-btn, [title="تبديل الوضع الليلي"]');
    if (themeBtn) {
        e.preventDefault(); e.stopPropagation();
        const isDark = document.documentElement.classList.toggle('dark');
        const icon = themeBtn.querySelector('.material-symbols-outlined') || themeBtn;
        if (icon) icon.textContent = isDark ? 'light_mode' : 'dark_mode';
        showToast(isDark ? 'تم تفعيل الوضع الليلي 🌙' : 'تم تفعيل الوضع النهاري ☀️', 'info');
        return;
    }

    // Side Drawer Open / Close (HomeScreen)
    const hamburgerBtn = el.closest('#hamburger-menu-btn, [title="القائمة الرئيسية"]');
    if (hamburgerBtn) {
        e.preventDefault(); e.stopPropagation();
        const drawerContainer = rootPhone.querySelector('#side-drawer-container');
        const drawerPanel = rootPhone.querySelector('#drawer-panel');
        const backdrop = rootPhone.querySelector('#drawer-backdrop');
        if (drawerContainer && drawerPanel && backdrop) {
            drawerContainer.classList.remove('pointer-events-none');
            backdrop.classList.remove('opacity-0');
            backdrop.classList.add('opacity-100');
            drawerPanel.classList.remove('translate-x-full');
            drawerPanel.classList.add('translate-x-0');
            return;
        }
    }
    const closeDrawerBtn = el.closest('#close-drawer-btn, #drawer-backdrop');
    if (closeDrawerBtn) {
        e.preventDefault(); e.stopPropagation();
        const drawerContainer = rootPhone.querySelector('#side-drawer-container');
        const drawerPanel = rootPhone.querySelector('#drawer-panel');
        const backdrop = rootPhone.querySelector('#drawer-backdrop');
        if (drawerContainer && drawerPanel && backdrop) {
            drawerContainer.classList.add('pointer-events-none');
            backdrop.classList.add('opacity-0');
            backdrop.classList.remove('opacity-100');
            drawerPanel.classList.add('translate-x-full');
            drawerPanel.classList.remove('translate-x-0');
            return;
        }
    }

    // Register Terms Modal Open / Close (RegisterScreen)
    const openTermsBtn = el.closest('#open-terms-btn, #open-consent-btn');
    if (openTermsBtn) {
        e.preventDefault(); e.stopPropagation();
        const termsContainer = rootPhone.querySelector('#terms-modal-container');
        const termsBackdrop = rootPhone.querySelector('#terms-modal-backdrop');
        const termsCard = rootPhone.querySelector('#terms-modal-card');
        if (termsContainer && termsBackdrop && termsCard) {
            termsContainer.classList.remove('pointer-events-none');
            termsBackdrop.classList.remove('opacity-0');
            termsBackdrop.classList.add('opacity-100');
            termsCard.classList.remove('translate-y-full');
            termsCard.classList.add('translate-y-0');
            return;
        }
    }
    const closeTermsBtn = el.closest('#close-terms-modal-btn, #terms-modal-backdrop, #accept-terms-btn');
    if (closeTermsBtn) {
        e.preventDefault(); e.stopPropagation();
        const termsContainer = rootPhone.querySelector('#terms-modal-container');
        const termsBackdrop = rootPhone.querySelector('#terms-modal-backdrop');
        const termsCard = rootPhone.querySelector('#terms-modal-card');
        const checkbox = rootPhone.querySelector('#terms-checkbox');
        if (closeTermsBtn.id === 'accept-terms-btn' && checkbox) {
            checkbox.checked = true;
        }
        if (termsContainer && termsBackdrop && termsCard) {
            termsContainer.classList.add('pointer-events-none');
            termsBackdrop.classList.add('opacity-0');
            termsBackdrop.classList.remove('opacity-100');
            termsCard.classList.add('translate-y-full');
            termsCard.classList.remove('translate-y-0');
            return;
        }
    }

    // Gender Dropdown Trigger (RegisterScreen)
    const genderTrigger = el.closest('#register-gender-trigger');
    if (genderTrigger) {
        e.preventDefault(); e.stopPropagation();
        const genderMenu = rootPhone.querySelector('#register-gender-menu');
        const genderChevron = rootPhone.querySelector('#register-gender-chevron');
        if (genderMenu) {
            const isHidden = genderMenu.classList.contains('hidden');
            genderMenu.classList.toggle('hidden', !isHidden);
            if (genderChevron) genderChevron.classList.toggle('rotate-180', isHidden);
            return;
        }
    }
    const genderOption = el.closest('.gender-menu-item, [data-value="male"], [data-value="female"]');
    if (genderOption) {
        e.preventDefault(); e.stopPropagation();
        const val = genderOption.getAttribute('data-value') || 'male';
        const labelText = val === 'female' ? 'أنثى' : 'ذكر';
        const genderInput = rootPhone.querySelector('#register-gender-input');
        const genderLabel = rootPhone.querySelector('#register-gender-label');
        const genderMenu = rootPhone.querySelector('#register-gender-menu');
        const genderChevron = rootPhone.querySelector('#register-gender-chevron');
        if (genderInput) genderInput.value = val;
        if (genderLabel) {
            genderLabel.textContent = labelText;
            genderLabel.classList.remove('text-clinic-muted');
            genderLabel.classList.add('text-clinic-text');
        }
        if (genderMenu) genderMenu.classList.add('hidden');
        if (genderChevron) genderChevron.classList.remove('rotate-180');
        return;
    }

    // Dynamic Font Family Selector Button
    const fontBtn = el.closest('[data-theme-font]');
    if (fontBtn) {
        e.preventDefault(); e.stopPropagation();
        const font = fontBtn.getAttribute('data-theme-font');
        applyClinicFont(font);
        const fontLabel = rootPhone.querySelector('#current-font-label');
        if (fontLabel) fontLabel.textContent = `${font} (تم التفعيل)`;
        const options = fontBtn.parentElement ? Array.from(fontBtn.parentElement.children) : [];
        options.forEach(btn => {
            btn.classList.remove('border-clinic-primary', 'bg-clinic-primary-soft/40', 'text-clinic-primary');
            btn.classList.add('border-clinic-border', 'bg-clinic-bg', 'text-clinic-text');
        });
        fontBtn.classList.remove('border-clinic-border', 'bg-clinic-bg', 'text-clinic-text');
        fontBtn.classList.add('border-clinic-primary', 'bg-clinic-primary-soft/40', 'text-clinic-primary');
        showToast(`تم تغيير خط التطبيق إلى ${font} بنجاح ✨`, 'success');
        return;
    }

    // Dynamic Font Scale Selector Button
    const scaleBtn = el.closest('[data-theme-font-scale]');
    if (scaleBtn) {
        e.preventDefault(); e.stopPropagation();
        const scale = scaleBtn.getAttribute('data-theme-font-scale');
        applyClinicFontScale(scale);
        const scaleLabel = rootPhone.querySelector('#current-scale-label');
        if (scaleLabel) scaleLabel.textContent = `${Math.round(parseFloat(scale) * 100)}%`;
        const options = scaleBtn.parentElement ? Array.from(scaleBtn.parentElement.children) : [];
        options.forEach(btn => {
            btn.classList.remove('border-2', 'border-clinic-primary', 'bg-clinic-primary-soft/40', 'text-clinic-primary');
            btn.classList.add('border-clinic-border', 'bg-clinic-bg', 'text-clinic-text');
        });
        scaleBtn.classList.remove('border-clinic-border', 'bg-clinic-bg', 'text-clinic-text');
        scaleBtn.classList.add('border-2', 'border-clinic-primary', 'bg-clinic-primary-soft/40', 'text-clinic-primary');
        showToast(`تم تعديل مقياس الخط إلى ${Math.round(parseFloat(scale) * 100)}% بنجاح 📏`, 'info');
        return;
    }

    // Dynamic Primary Color Selection
    const primaryColorBtn = el.closest('[data-theme-primary]');
    if (primaryColorBtn) {
        e.preventDefault(); e.stopPropagation();
        const hex = primaryColorBtn.getAttribute('data-theme-primary');
        applyClinicColors({ primary_color: hex });
        const hexLabel = rootPhone.querySelector('#current-hex-label');
        if (hexLabel) hexLabel.textContent = hex;
        const customHex = rootPhone.querySelector('#custom-primary-hex');
        if (customHex) customHex.value = hex;
        const palette = primaryColorBtn.parentElement ? Array.from(primaryColorBtn.parentElement.children) : [];
        palette.forEach(btn => {
            btn.classList.remove('ring-2', 'ring-offset-2');
            btn.innerHTML = '';
        });
        primaryColorBtn.classList.add('ring-2', 'ring-offset-2');
        primaryColorBtn.innerHTML = '<span class="material-symbols-outlined text-[16px] text-white">check</span>';
        showToast(`تم تفعيل اللون الأساسي (${hex}) بنجاح 🎨`, 'success');
        return;
    }

    // Dynamic Accent Color Selection
    const accentColorBtn = el.closest('[data-theme-accent]');
    if (accentColorBtn) {
        e.preventDefault(); e.stopPropagation();
        const hex = accentColorBtn.getAttribute('data-theme-accent');
        applyClinicColors({ accent_color: hex });
        const hexLabel = rootPhone.querySelector('#current-accent-hex-label');
        if (hexLabel) hexLabel.textContent = hex;
        const palette = accentColorBtn.parentElement ? Array.from(accentColorBtn.parentElement.children) : [];
        palette.forEach(btn => {
            btn.classList.remove('ring-2', 'ring-offset-2');
            btn.innerHTML = '';
        });
        accentColorBtn.classList.add('ring-2', 'ring-offset-2');
        accentColorBtn.innerHTML = '<span class="material-symbols-outlined text-[14px] text-white">check</span>';
        showToast(`تم تفعيل اللون الثانوي (${hex}) بنجاح 💎`, 'success');
        return;
    }

    // Save & Persist Branding Button
    const saveBrandingBtn = el.closest('[data-save-branding]');
    if (saveBrandingBtn) {
        e.preventDefault(); e.stopPropagation();
        const customHexInput = rootPhone.querySelector('#custom-primary-hex');
        if (customHexInput && customHexInput.value) {
            applyClinicColors({ primary_color: customHexInput.value.trim() });
        }
        showToast('تم حفظ وتطبيق الهوية والخطوط لكافة واجهات التطبيق بنجاح! 🎉', 'success');
        setTimeout(() => {
            navigateToScreen(rootPhone, 'admin_dashboard');
        }, 600);
        return;
    }

    // Hamburger Menu Button
    const menuBtn = el.closest('#hamburger-menu-btn, [title="القائمة الرئيسية"]');
    if (menuBtn) {
        e.preventDefault(); e.stopPropagation();
        navigateToScreen(rootPhone, 'profile');
        return;
    }

    // Direct data-nav routing attribute
    const navAttrEl = el.closest('[data-nav]');
    if (navAttrEl) {
        let dest = navAttrEl.getAttribute('data-nav');
        if (dest === 'home' && navigationHistory.includes('forgot_password')) {
            dest = 'new_password';
            showToast('تم التحقق من الرمز بنجاح! يمكنك الآن كتابة كلمة المرور الجديدة 🔒', 'success');
        }
        if (dest && allScreenRenderers[dest]) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, dest);
            return;
        }
    }

    // Back Button Handling
    const isBack = el.closest('[data-nav-back]') || 
                   (el.closest('button, a') && (el.closest('button, a').textContent || '').includes('arrow_forward')) || 
                   (el.textContent || '').trim() === 'arrow_forward';
    if (isBack) {
        e.preventDefault(); e.stopPropagation();
        handleBackNavigation(rootPhone);
        return;
    }

    // Tab / Date / Time pill selections (Visual Micro-Interactions)
    const pillBtn = el.closest('.cursor-pointer, .interactive-card');
    if (pillBtn && !pillBtn.hasAttribute('data-nav')) {
        // Toggle selected styling within parent grid
        const siblings = pillBtn.parentElement ? Array.from(pillBtn.parentElement.children) : [];
        if (siblings.length > 1 && (pillBtn.classList.contains('rounded-xl') || pillBtn.classList.contains('rounded-2xl'))) {
            siblings.forEach(s => {
                s.classList.remove('border-clinic-primary', 'bg-clinic-primary-soft/40', 'text-clinic-primary', 'border-2');
            });
            pillBtn.classList.add('border-clinic-primary', 'bg-clinic-primary-soft/40', 'text-clinic-primary', 'border-2');
        }
    }

    // Content Text & Route Matcher
    while (el && el !== rootPhone) {
        const text = (el.innerText || '').trim();
        const html = el.innerHTML || '';
        const href = (el.getAttribute && el.getAttribute('href') || '').toLowerCase();
        const id = el.id || '';

        // 1. Direct href match
        if (href && !href.startsWith('tel:') && !href.startsWith('https://wa.me')) {
            e.preventDefault(); e.stopPropagation();
            if (href.includes('booking/success') || href.includes('ticket') || href.includes('appointment-detail')) { navigateToScreen(rootPhone, 'ticket'); return; }
            if (href.includes('payment')) { navigateToScreen(rootPhone, 'payment'); return; }
            if (href.includes('queue')) { navigateToScreen(rootPhone, 'queue_tracker'); return; }
            if (href.includes('reschedule') || href.includes('cancel')) { navigateToScreen(rootPhone, 'reschedule'); return; }
            if (href.includes('video-consultation') || href.includes('video')) { navigateToScreen(rootPhone, 'video_waiting_room'); return; }
            if (href.includes('booking') || href.includes('book')) { navigateToScreen(rootPhone, 'booking'); return; }
            if (href.includes('appointment')) { navigateToScreen(rootPhone, 'appointments'); return; }
            if (href.includes('chat')) { navigateToScreen(rootPhone, 'chat'); return; }
            if (href.includes('notification')) { navigateToScreen(rootPhone, 'notifications'); return; }
            // Profile Specific Sub-Routes
            if (href.includes('profile/edit')) { navigateToScreen(rootPhone, 'edit_profile'); return; }
            if (href.includes('profile/medical-history') || href.includes('medical-history')) { navigateToScreen(rootPhone, 'history'); return; }
            if (href.includes('profile/refill-request') || href.includes('refill')) { navigateToScreen(rootPhone, 'refill'); return; }
            if (href.includes('profile/prescriptions') || href.includes('prescription')) { navigateToScreen(rootPhone, 'prescriptions'); return; }
            if (href.includes('profile/lab-reports') || href.includes('lab') || href.includes('report')) { navigateToScreen(rootPhone, 'reports'); return; }
            if (href.includes('profile/diet-instructions') || href.includes('nutrition') || href.includes('instruction')) { navigateToScreen(rootPhone, 'nutrition'); return; }
            if (href.includes('profile/family-members') || href.includes('family')) { navigateToScreen(rootPhone, 'family'); return; }
            if (href.includes('profile/payment-methods') || href.includes('payment-method')) { navigateToScreen(rootPhone, 'payment_methods'); return; }
            if (href.includes('profile/insurance') || href.includes('insurance')) { navigateToScreen(rootPhone, 'insurance'); return; }
            if (href.includes('profile/referral') || href.includes('referral')) { navigateToScreen(rootPhone, 'referral'); return; }

            // General Profile
            if (href.includes('profile')) { navigateToScreen(rootPhone, 'profile'); return; }
            if (href.includes('waitlist')) { navigateToScreen(rootPhone, 'waitlist'); return; }
            if (href.includes('emergency') || href.includes('sos')) { navigateToScreen(rootPhone, 'emergency'); return; }
            if (href.includes('service')) { navigateToScreen(rootPhone, 'services'); return; }
            if (href.includes('branch')) { navigateToScreen(rootPhone, 'branches'); return; }
            if (href.includes('workspace')) { navigateToScreen(rootPhone, 'workspaces'); return; }
            if (href.includes('setting')) { navigateToScreen(rootPhone, 'settings'); return; }
            if (href.includes('help') || href.includes('faq')) { navigateToScreen(rootPhone, 'help'); return; }
            if (href === '/' || href.includes('home')) { navigateToScreen(rootPhone, 'home'); return; }
        }

        // 2. Bottom Navigation Items
        if (text === 'الرئيسية' || (text.includes('الرئيسية') && html.includes('home'))) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'home');
            return;
        }
        if (text === 'المواعيد' || (text.includes('المواعيد') && html.includes('calendar'))) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'appointments');
            return;
        }
        if (text === 'المحادثة' || (text.includes('المحادثة') && (html.includes('chat') || html.includes('message')))) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'chat');
            return;
        }
        if (text === 'التنبيهات' || (text.includes('التنبيهات') && html.includes('notifications'))) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'notifications');
            return;
        }
        if (text === 'حسابي' || text === 'ملفي الطبي' || (text.includes('حسابي') && html.includes('person'))) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'profile');
            return;
        }

        // 3. Action Buttons & Cards
        if (text.includes('متجر مستلزمات العيادة') || text.includes('متجر العيادة') || text.includes('المستلزمات الطبية') || text.includes('تصفح المنتجات') || text === 'المتجر' || (text.includes('المتجر') && html.includes('storefront'))) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'store_catalog');
            return;
        }
        if (text.includes('سلة المشتريات') || text.includes('إضافة للسلة') || text.includes('سلة المتجر') || text.includes('شراء فوري') || text.includes('shopping_bag') || (text.includes('السلة') && html.includes('shopping'))) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'store_cart');
            return;
        }
        if (text.includes('تتبع شحنة الطلب') || text.includes('تتبع الشحنة') || text.includes('تتبع التوصيل') || text.includes('تأكيد الطلب والدفع')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'order_tracking');
            return;
        }
        if (text.includes('إدارة منتجات ومتجر العيادة') || text.includes('إدارة المتجر') || text.includes('مخزون المتجر') || text.includes('منتجات ومتجر')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'admin_store_products');
            return;
        }
        if (text.includes('طلبات متجر وتوصيل العيادة') || text.includes('طلبات المتجر') || text.includes('طلبات التوصيل') || text.includes('عرض الطلبات ↗')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'admin_store_orders');
            return;
        }
        if (text.includes('منبه وجدول جرعات الدواء') || text.includes('منبه الدواء') || text.includes('جدول الجرعات') || text.includes('تتبع مواعيد العلاج')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'medicine_reminder');
            return;
        }
        if (text.includes('الفاتورة الإلكترونية وإيصال الدفع') || text.includes('الفاتورة الإلكترونية') || text.includes('إيصال الدفع') || text.includes('تحميل الفاتورة')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'invoice_receipt');
            return;
        }
        if (text.includes('سجل حركات ونشاط العيادة') || text.includes('سجل الحركات') || text.includes('Audit Log') || text.includes('تدقيق الأمان')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'admin_audit_log');
            return;
        }
        if (text.includes('كوبونات الخصم والعروض') || text.includes('كوبونات الخصم') || text.includes('كوبون جديد') || text.includes('العروض الترويجية')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'admin_coupons');
            return;
        }
        if (text.includes('معاينة وطباعة الروشتة') || text.includes('طباعة الروشتة') || text.includes('الروشتة الورقية')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'admin_printable_rx');
            return;
        }
        if (text.includes('الوضع غير المتصل والأوفلاين') || text.includes('أوفلاين') || text.includes('Offline Mode') || text.includes('لا يوجد اتصال بالإنترنت')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'offline_empty');
            return;
        }
        if (text.includes('حجز كشف عيادة') || text.includes('احجز الآن') || text.includes('حجز موعد جديد') || text.includes('حجز بالمعادي') || text.includes('حجز بالتجمع')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'booking');
            return;
        }
        if (text.includes('استشارة فيديو أونلاين') || text.includes('كشف أونلاين') || text.includes('استشارة فيديو')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'video_waiting_room');
            return;
        }
        if (text.includes('call_end') || text.includes('إنهاء الاستشارة') || text.includes('إنهاء المكالمة') || html.includes('call_end')) {
            e.preventDefault(); e.stopPropagation();
            showToast('تم إنهاء المكالمة الطبية بنجاح', 'info');
            navigateToScreen(rootPhone, 'feedback');
            return;
        }
        if (text.includes('الانضمام للمكالمة') || text.includes('Join Room') || text.includes('بدء الاستشارة المرئية')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'video');
            return;
        }
        if (text.includes('روشتاتي الطبية') || text.includes('الروشتات والتحاليل') || text.includes('روشتاتي')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'prescriptions');
            return;
        }
        if (text.includes('طلب صرف وتوصيل') || text.includes('تجديد وصرف الدواء') || text.includes('صرف الدواء')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'refill');
            return;
        }
        if (text.includes('إرسال الفحوصات') || text.includes('الفحوصات ورسم القلب') || text.includes('رسم قلب') || text.includes('رفع التحاليل')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'reports');
            return;
        }
        if (text.includes('متابعة ضغط الدم') || text.includes('ضغط الدم') || text.includes('معدل النبض') || text.includes('120/80')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'tracker');
            return;
        }
        if (text.includes('طوارئ القلب') || text.includes('الدعم العاجل') || text.includes('طلب مساعدة طبية عاجلة')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'emergency');
            return;
        }
        if (text.includes('طابور العيادة اللحظي') || text.includes('طابور العيادة') || text.includes('تتبع الطابور') || text.includes('متابعة دوري')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'queue_tracker');
            return;
        }
        if (text.includes('تعديل أو إلغاء') || text.includes('تعديل الموعد') || text.includes('إلغاء الموعد')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'reschedule');
            return;
        }
        if (text.includes('إرسال الملاحظات لإدارة العيادة') || text.includes('إرسال الملاحظات') || text.includes('إرسال الاقتراح')) {
            e.preventDefault(); e.stopPropagation();
            showToast('شكراً لك! تم إرسال ملاحظاتك لإدارة العيادة بنجاح 🌟', 'success');
            navigateToScreen(rootPhone, 'home');
            return;
        }
        if (text.includes('ملاحظات ومقترحات') || text.includes('رأيك يهمنا') || text.includes('اقتراحات المريض')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'feedback');
            return;
        }
        if (text.includes('عياداتي (Workspaces)') || text.includes('الـ Workspaces') || text.includes('تطبيق Dlinic المشترك') || text.includes('تطبيق My Clinic المشترك') || text.includes('اختيار الطبيب والعيادة')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'workspaces');
            return;
        }
        if (text.includes('مسح كود العيادة (QR)') || text.includes('إضافة عيادة جديدة') || text.includes('مسح كود العيادة') || text.includes('مسح QR لإضافة دكتور جديد') || text.includes('مسح QR كود الطبيب') || text.includes('مسح QR كود')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'scan_workspace_qr');
            return;
        }
        if (text.includes('تأكيد إضافة الطبيب والدخول لعيادته') || text.includes('إضافة الطبيب والدخول')) {
            e.preventDefault(); e.stopPropagation();
            showToast('تمت إضافة الطبيب بنجاح والتبديل إلى عيادته! 🎉', 'success');
            navigateToScreen(rootPhone, 'home');
            return;
        }
        if (text.includes('دخول إلى عيادة الطبيب المحدد') || text.includes('دخول إلى عيادة')) {
            e.preventDefault(); e.stopPropagation();
            showToast('تم الدخول لعيادة الطبيب المحددة بنجاح 🏥', 'success');
            navigateToScreen(rootPhone, 'home');
            return;
        }
        if (text.includes('المتابعة لتأكيد الحجز والدفع') || text.includes('متابعة للدفع') || text.includes('تأكيد الموعد والمتابعة للدفع') || text.includes('تأكيد الموعد')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'payment');
            return;
        }
        if (text.includes('تأكيد طلب الحجز النهائي') || text.includes('تأكيد طلب الحجز') || text.includes('تأكيد الحجز والدفع الآن') || text.includes('سداد وتأكيد الحجز') || text.includes('تأكيد وسداد')) {
            e.preventDefault(); e.stopPropagation();
            showToast('تم تأكيد حجز الموعد بنجاح! 🎉', 'success');
            navigateToScreen(rootPhone, 'success');
            return;
        }
        if (text.includes('عرض تذكرة الكشف والباركود') || text.includes('تذكرة الكشف') || text.includes('عرض التذكرة')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'ticket');
            return;
        }
        if (text.includes('العودة للرئيسية') || text.includes('الرجوع للرئيسية')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'home');
            return;
        }
        if (text.includes('عرض تفاصيل مواعيدي') || text.includes('مواعيدي السابقة والقادمة')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'appointments');
            return;
        }
        if (text.includes('قائمة الانتظار') || text.includes('الانضمام لقائمة الانتظار')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'waitlist');
            return;
        }
        if (text.includes('طلب كشف منزلي') || text.includes('زيارة منزلية')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'home_visit');
            return;
        }
        if (text.includes('دليل خدمات وباقات العيادة') || text.includes('خدمات العيادة') || text.includes('كافة الخدمات')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'services');
            return;
        }
        if (text.includes('فروع ومواعيد') || text.includes('فروع العيادة') || text.includes('الاتجاهات') || text.includes('موقع الفرع')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'branches');
            return;
        }
        if (text.includes('بروفايل الدكتور والفروع') || text.includes('بروفايل الطبيب') || text.includes('عن الدكتور')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'doctor_profile');
            return;
        }
        if (text.includes('الشهادات والاعتمادات') || text.includes('الاعتمادات والخبرات') || text.includes('السيرة الذاتية')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'credentials');
            return;
        }
        if (text.includes('الحمية والتغذية') || text.includes('حمية القلب')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'nutrition');
            return;
        }
        if (text.includes('أفراد العائلة') || text.includes('إضافة فرد جديد')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'family');
            return;
        }
        if (text.includes('السجل المرضي') || text.includes('الحساسية')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'history');
            return;
        }
        if (text.includes('طرق الدفع والمحافظ') || text.includes('طرق الدفع') || text.includes('إضافة بطاقة')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'payment_methods');
            return;
        }
        if (text.includes('التأمين الطبي') || text.includes('بطاقة التأمين')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'insurance');
            return;
        }
        if (text.includes('برنامج الإحالة') || text.includes('المكافآت') || text.includes('نقاط مكافأة')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'referral');
            return;
        }
        if (text.includes('إعدادات التطبيق') || text.includes('المظهر والأمان')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'settings');
            return;
        }
        if (text.includes('مركز المساعدة') || text.includes('الأسئلة الشائعة') || text.includes('الدعم')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'help');
            return;
        }

        // Staff Actions
        if (text.includes('لوحة تحكم الطبيب') || text.includes('Staff Portal') || text.includes('بوابة الطاقم')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'staff_dashboard');
            return;
        }
        if (text.includes('تحرير روشتة') || text.includes('تحرير الروشتة') || text.includes('كتابة الروشتة')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'doctor_rx');
            return;
        }
        if (text.includes('استقبال العيادة') || text.includes('مسح باركود') || text.includes('تسجيل الحضور')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'secretary_scanner');
            return;
        }
        if (text.includes('تسجيل المؤشرات الحيوية') || text.includes('التمريض (Nursing Intake)')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'nurse_vitals');
            return;
        }
        if (text.includes('إدارة طاقم العيادة') || text.includes('طاقم العيادة') || text.includes('دعوة موظف')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'staff_management');
            return;
        }
        if (text.includes('جداول العمل والاستثناءات') || text.includes('الجدول الأسبوعي') || text.includes('إلغاء يوم عمل')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'doctor_schedule');
            return;
        }
        if (text.includes('سجل مرضى العيادة') || text.includes('سجل المرضى') || text.includes('الملفات الطبية')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'staff_patients');
            return;
        }
        if (text.includes('تقرير الإيرادات') || text.includes('تقرير الدخل') || text.includes('الخزينة')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'clinic_revenue');
            return;
        }
        if (text.includes('رفع فيديو') || text.includes('رفع ستوري') || text.includes('فيديوهات وستوري العيادة')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'upload_story');
            return;
        }
        if (text.includes('محادثات المرضى')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'staff_chat');
            return;
        }
        if (text.includes('صندوق ملاحظات ومقترحات المرضى') || text.includes('ملاحظات المرضى')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'feedback_management');
            return;
        }

        // Auth Transitions
        if (text.includes('تسجيل الخروج')) {
            e.preventDefault(); e.stopPropagation();
            showToast('تم تسجيل الخروج بنجاح', 'info');
            navigateToScreen(rootPhone, 'auth_welcome');
            return;
        }
        if (text.includes('تسجيل الدخول') || text === 'دخول') {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'login');
            return;
        }
        if (text.includes('إنشاء حساب مريض جديد') || text.includes('إنشاء حساب جديد') || text.includes('إنشاء حساب')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'register');
            return;
        }
        if (text.includes('نسيت كلمة المرور') || text.includes('استعادة كلمة المرور')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'forgot_password');
            return;
        }
        if (text.includes('إرسال رمز التحقق') || text.includes('إرسال رمز الـ OTP')) {
            e.preventDefault(); e.stopPropagation();
            showToast('تم إرسال رمز التحقق لهاتفك 📲', 'info');
            navigateToScreen(rootPhone, 'otp');
            return;
        }
        if (text.includes('متابعة والدخول إلى عيادة') || text.includes('دخول إلى عيادة الطبيب المحدد') || text.includes('دخول إلى عيادة')) {
            e.preventDefault(); e.stopPropagation();
            showToast('تم الدخول لعيادة الطبيب المحددة بنجاح 🏥', 'success');
            navigateToScreen(rootPhone, 'home');
            return;
        }
        if (text.includes('تأكيد الرمز والدخول') || text.includes('تأكيد الدخول والمتابعة') || text.includes('تأكيد الرمز والبدء') || text.includes('تأكيد الرمز')) {
            e.preventDefault(); e.stopPropagation();
            const wasForgotPassword = navigationHistory.includes('forgot_password');
            if (wasForgotPassword) {
                showToast('تم التحقق من الرمز بنجاح! يمكنك الآن كتابة كلمة المرور الجديدة 🔒', 'success');
                navigateToScreen(rootPhone, 'new_password');
            } else {
                showToast('تم تسجيل الدخول بنجاح! اختر عيادة الطبيب للمتابعة 🏥', 'success');
                navigateToScreen(rootPhone, 'choose_doctor_gateway');
            }
            return;
        }
        if (text.includes('حفظ وتحديث كلمة المرور') || text.includes('تحديث كلمة المرور')) {
            e.preventDefault(); e.stopPropagation();
            showToast('تم تحديث وتعيين كلمة المرور بنجاح! 🎉', 'success');
            navigateToScreen(rootPhone, 'login');
            return;
        }
        if (text.includes('حفظ وبدء استخدام التطبيق') || text.includes('استكمال الملف والبدء') || text.includes('المتابعة كزائر لحجز سريع')) {
            e.preventDefault(); e.stopPropagation();
            navigateToScreen(rootPhone, 'choose_doctor_gateway');
            return;
        }

        el = el.parentElement;
    }
}
