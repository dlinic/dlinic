/**
 * 📋 Complete Medical Profile Screen Page Controller
 * Handles interactive health questionnaire, emergency contact, loading state, and redirection to Home.
 */

import { initSimulatorClock } from '../services/simulatorClock.js';
import { initTheme, toggleThemeMode } from '../services/themeManager.js';
import { showToast } from '../services/toastManager.js';
import { authService, getAuthUser, getClinicId, isAuthenticated } from '../services/apiService.js';

class CompleteProfilePage {
    constructor() {
        this.isSubmitting = false;
    }

    init() {
        // 1. Initialize Clock & Theme
        initSimulatorClock();
        initTheme();
        this.setupThemeToggle();

        // 2. Setup Checkbox Interactive Card Styling
        this.setupCardCheckboxes();

        // 3. Setup Form Submission & Validation
        this.setupForm();
    }

    setupThemeToggle() {
        const themeBtn = document.getElementById('theme-toggle-btn');
        const themeIcon = document.getElementById('theme-icon');

        const updateIcon = () => {
            const isDark = document.documentElement.classList.contains('dark');
            if (themeIcon) {
                themeIcon.textContent = isDark ? 'light_mode' : 'dark_mode';
            }
        };

        updateIcon();

        if (themeBtn) {
            themeBtn.addEventListener('click', () => {
                toggleThemeMode();
                updateIcon();
            });
        }
    }

    setupCardCheckboxes() {
        const checkboxes = document.querySelectorAll('input[name="conditions[]"]');
        checkboxes.forEach((cb) => {
            const label = cb.closest('label');
            const syncCard = () => {
                if (cb.checked) {
                    label.classList.add('border-clinic-primary', 'bg-clinic-primary-light');
                    label.classList.remove('border-clinic-border');
                } else {
                    label.classList.remove('border-clinic-primary', 'bg-clinic-primary-light');
                    label.classList.add('border-clinic-border');
                }
            };

            syncCard();
            cb.addEventListener('change', syncCard);
        });
    }

    setupForm() {
        const form = document.getElementById('complete-profile-form');
        const submitBtn = document.getElementById('medical-profile-submit-btn');
        const submitText = document.getElementById('medical-profile-submit-text');
        const submitIcon = document.getElementById('medical-profile-submit-icon');

        if (form && submitBtn) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();

                if (this.isSubmitting) return;

                // Loading State
                this.isSubmitting = true;
                submitBtn.disabled = true;
                if (submitText) submitText.textContent = 'جاري حفظ السجل الطبي...';
                if (submitIcon) {
                    submitIcon.textContent = 'progress_activity';
                    submitIcon.classList.add('animate-spin');
                }

                try {
                    const clinicId = getClinicId();
                    const user = getAuthUser();

                    // Collect selected medical conditions & allergies
                    const selectedConditions = Array.from(document.querySelectorAll('input[name="conditions[]"]:checked'))
                        .map(cb => cb.value);
                    const allergiesInput = document.querySelector('input[name="allergies"]') || document.querySelector('textarea[name="allergies"]');
                    const allergies = allergiesInput ? allergiesInput.value.trim() : '';

                    const medicalProfile = {
                        conditions: selectedConditions,
                        allergies: allergies,
                        saved_at: new Date().toISOString(),
                    };

                    localStorage.setItem('myclinic_medical_profile', JSON.stringify(medicalProfile));

                    // If authenticated, update user profile on backend
                    if (isAuthenticated() && user?.name) {
                        try {
                            await authService.completePatientProfile({
                                name: user.name,
                                email: user.email || null,
                            });
                        } catch (apiErr) {
                            console.warn('[CompleteProfilePage] API profile update notice:', apiErr.message);
                        }
                    }

                    showToast({
                        message: 'تم حفظ بياناتك الطبية بنجاح! مرحباً بك 🩺',
                        type: 'success'
                    });

                    setTimeout(() => {
                        window.location.href = `/mobile/home?clinic_id=${clinicId}`;
                    }, 600);

                } catch (error) {
                    console.error('[CompleteProfilePage] Error:', error);
                    showToast({
                        message: error.message || 'حدث خطأ أثناء حفظ البيانات.',
                        type: 'error'
                    });
                } finally {
                    this.isSubmitting = false;
                    submitBtn.disabled = false;
                    if (submitText) submitText.textContent = 'حفظ وبدء استخدام التطبيق';
                    if (submitIcon) {
                        submitIcon.textContent = 'arrow_back';
                        submitIcon.classList.remove('animate-spin');
                    }
                }
            });
        }
    }
}

// 🚀 Boot Page Controller on DOM Ready
document.addEventListener('DOMContentLoaded', () => {
    const page = new CompleteProfilePage();
    page.init();
});

