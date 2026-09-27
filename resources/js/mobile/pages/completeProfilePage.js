/**
 * 📋 Complete Medical Profile Screen Page Controller
 * Handles interactive health questionnaire, emergency contact, loading state, and redirection to Home.
 */

import {initSimulatorClock} from '../services/simulatorClock.js';
import {initTheme, toggleThemeMode} from '../services/themeManager.js';
import {showToast} from '../services/toastManager.js';
import {authService, getAuthUser, getClinicId, setClinicId, isAuthenticated} from '../services/apiService.js';

class CompleteProfilePage {
    constructor() {
        this.isSubmitting = false;
    }

    init() {
        // 1. Initialize Clock & Theme
        initSimulatorClock();
        initTheme();
        this.setupThemeToggle();

        // 2. Sync Clinic ID from URL if provided
        const urlParams = new URLSearchParams(window.location.search);
        const urlClinic = urlParams.get('clinic_id');
        if (urlClinic) {
            setClinicId(urlClinic);
        }

        // 3. Setup Checkbox Interactive Card Styling
        this.setupCardCheckboxes();

        // 4. Setup Blood Type Dropdown Picker
        this.setupBloodTypeDropdown();

        // 5. Setup Quick Allergy Fill Shortcuts
        this.setupQuickAllergyFills();

        // 6. Setup Form Submission & Validation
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

        document.addEventListener('click', (e) => {
            if (!e.target.closest('#bloodtype-dropdown-wrapper')) {
                toggleMenu(false);
            }
        });
    }

    setupQuickAllergyFills() {
        const checkboxes = document.querySelectorAll('input[name="allergies_quick[]"]');
        const input = document.getElementById('medical-allergies-input');
        if (!checkboxes.length) return;

        const noneCheckbox = Array.from(checkboxes).find(cb => cb.value.includes('لا أعاني') || cb.value.includes('لا يوجد'));
        const allergenCheckboxes = Array.from(checkboxes).filter(cb => cb !== noneCheckbox);

        const syncCard = (cb) => {
            const label = cb.closest('label');
            if (!label) return;
            if (cb.checked) {
                label.classList.add('active-selected', 'border-clinic-primary', 'bg-clinic-primary-light');
                label.classList.remove('border-clinic-border');
            } else {
                label.classList.remove('active-selected', 'border-clinic-primary', 'bg-clinic-primary-light');
                label.classList.add('border-clinic-border');
            }
        };

        // Initialize cards visual state
        checkboxes.forEach((cb) => {
            syncCard(cb);
            cb.addEventListener('change', () => {
                if (cb === noneCheckbox && cb.checked) {
                    // If "No allergies" is selected, uncheck other allergens and clear custom input
                    allergenCheckboxes.forEach((otherCb) => {
                        otherCb.checked = false;
                        syncCard(otherCb);
                    });
                    if (input) input.value = '';
                } else if (cb.checked && noneCheckbox && noneCheckbox.checked) {
                    // If an allergen is checked, uncheck "No allergies"
                    noneCheckbox.checked = false;
                    syncCard(noneCheckbox);
                }
                syncCard(cb);
            });
        });

        // If user writes into the custom other-allergy input, uncheck "No allergies"
        if (input) {
            input.addEventListener('input', () => {
                if (input.value.trim() && noneCheckbox && noneCheckbox.checked) {
                    noneCheckbox.checked = false;
                    syncCard(noneCheckbox);
                }
            });
        }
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
                    if (!clinicId) {
                        showToast({
                            message: 'يرجى اختيار العيادة أولاً لحفظ الملف الطبي 🏥',
                            type: 'warning'
                        });
                        setTimeout(() => {
                            window.location.href = '/mobile/choose-doctor';
                        }, 1000);
                        return;
                    }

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

                    // Collect selected allergies & custom allergy text
                    const selectedAllergies = Array.from(document.querySelectorAll('input[name="allergies_quick[]"]:checked'))
                        .map(cb => cb.value);

                    const allergiesInput = document.getElementById('medical-allergies-input')
                        || document.querySelector('input[name="allergies"]')
                        || document.querySelector('textarea[name="allergies"]');
                    const customAllergy = allergiesInput ? allergiesInput.value.trim() : '';

                    if (customAllergy) {
                        selectedAllergies.push(customAllergy);
                    }
                    const allergies = selectedAllergies.join('، ');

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

                    // If authenticated, update user profile and medical notes on backend
                    if (isAuthenticated()) {
                        try {
                            await authService.completePatientProfile({
                                name: user?.name,
                                email: user?.email || null,
                                blood_type: bloodType || null,
                                chronic_conditions: selectedConditions,
                                allergies: allergies || null,
                                emergency_contact: emergencyContact,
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
                        window.location.href = `/mobile/active-doctor?clinic_id=${clinicId}`;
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

export function initCompleteProfilePage() {
    const page = new CompleteProfilePage();
    page.init();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCompleteProfilePage);
} else {
    initCompleteProfilePage();
}

document.addEventListener('mobile:navigated', () => {
    if (window.location.pathname.includes('/complete-profile')) {
        initCompleteProfilePage();
    }
});

