/**
 * 📋 Complete Medical Profile Screen Page Controller
 * Handles interactive health questionnaire, emergency contact, loading state, and redirection to Home.
 */

import {initSimulatorClock} from '../services/simulatorClock.js';
import {initTheme, toggleThemeMode} from '../services/themeManager.js';
import {showToast} from '../services/toastManager.js';
import {authService, getAuthUser, getClinicId, isAuthenticated} from '../services/apiService.js';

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

        // 3. Setup Blood Type Dropdown Picker
        this.setupBloodTypeDropdown();

        // 4. Setup Quick Allergy Fill Shortcuts
        this.setupQuickAllergyFills();

        // 5. Setup Form Submission & Validation
        this.setupForm();
    }

    setupBloodTypeDropdown() {
        const trigger = document.getElementById('bloodtype-trigger-btn');
        const menu = document.getElementById('bloodtype-menu');
        const input = document.getElementById('selected-blood-type-input');
        const label = document.getElementById('bloodtype-selected-label');
        const chevron = document.getElementById('bloodtype-chevron');
        const items = document.querySelectorAll('.bloodtype-option-item');

        if (!trigger || !menu || !input) return;

        const toggleMenu = (show) => {
            const isOpen = show !== undefined ? show : menu.classList.contains('hidden');
            if (isOpen) {
                menu.classList.remove('hidden');
                if (chevron) chevron.style.transform = 'rotate(180deg)';
            } else {
                menu.classList.add('hidden');
                if (chevron) chevron.style.transform = 'rotate(0deg)';
            }
        };

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            toggleMenu();
        });

        items.forEach((item) => {
            item.addEventListener('click', (e) => {
                e.stopPropagation();
                const val = item.dataset.bloodType;
                if (!val) return;

                input.value = val;
                if (label) {
                    label.textContent = val === 'لا أعلم' ? 'لا أعلم فصيلة الدم' : `${val} (فصيلة الدم)`;
                }

                items.forEach((i) => {
                    if (i === item) {
                        i.classList.add('bg-clinic-primary-light', 'text-clinic-primary', 'font-black', 'border-clinic-primary');
                        i.classList.remove('text-clinic-text', 'bg-clinic-card');
                    } else {
                        i.classList.remove('bg-clinic-primary-light', 'text-clinic-primary', 'font-black', 'border-clinic-primary');
                        i.classList.add('text-clinic-text', 'bg-clinic-card');
                    }
                });

                toggleMenu(false);
            });
        });

        document.addEventListener('click', () => {
            toggleMenu(false);
        });
    }

    setupQuickAllergyFills() {
        const buttons = document.querySelectorAll('.allergy-quick-fill');
        const input = document.getElementById('medical-allergies-input');
        if (!buttons.length || !input) return;

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const val = btn.dataset.allergyVal || btn.textContent.trim();
                if (val.includes('لا أعاني') || val.includes('لا يوجد')) {
                    input.value = 'لا أعاني من أي حساسية دوائية';
                } else {
                    if (input.value.includes('لا أعاني')) {
                        input.value = '';
                    }
                    if (!input.value.includes(val)) {
                        input.value = input.value ? `${input.value}، ${val}` : val;
                    }
                }
                input.focus();
            });
        });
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
                    label.classList.add('active-selected', 'border-clinic-primary', 'bg-clinic-primary-light');
                    label.classList.remove('border-clinic-border');
                } else {
                    label.classList.remove('active-selected', 'border-clinic-primary', 'bg-clinic-primary-light');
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

                    const otherConditionInput = document.getElementById('other-condition-input');
                    if (otherConditionInput && otherConditionInput.value.trim()) {
                        selectedConditions.push(otherConditionInput.value.trim());
                    }

                    const bloodTypeInput = document.getElementById('selected-blood-type-input');
                    const bloodType = bloodTypeInput ? bloodTypeInput.value.trim() : '';

                    const allergiesInput = document.getElementById('medical-allergies-input')
                        || document.querySelector('input[name="allergies"]')
                        || document.querySelector('textarea[name="allergies"]');
                    const allergies = allergiesInput ? allergiesInput.value.trim() : '';

                    const emRelInput = document.getElementById('emergency-relation-input')
                        || document.querySelector('input[name="emergency_relation"]');
                    const emPhoneInput = document.getElementById('emergency-phone-input')
                        || document.querySelector('input[name="emergency_phone"]');
                    const emergencyContact = {
                        relation: emRelInput ? emRelInput.value.trim() : '',
                        phone: emPhoneInput ? emPhoneInput.value.trim() : ''
                    };

                    const medicalProfile = {
                        blood_type: bloodType,
                        conditions: selectedConditions,
                        allergies: allergies,
                        emergency_contact: emergencyContact,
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

