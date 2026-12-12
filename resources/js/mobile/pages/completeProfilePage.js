/**
 * 📋 Complete Medical Profile Screen Page Controller
 * Handles interactive health questionnaire, emergency contact, loading state, and redirection to Home.
 */

import {initSimulatorClock} from '../services/simulatorClock.js';
import {initTheme, toggleThemeMode} from '../services/themeManager.js';
import {showToast} from '../services/toastManager.js';
import {authService, getAuthUser, getClinicId, setClinicId, isAuthenticated, isValidEgyptianPhone, isPositiveInteger} from '../services/apiService.js';
import {t, getLocale} from '../services/i18n.js';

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

        // Dynamically update skip link if return_to is present
        const rawReturnTo = urlParams.get('return_to') || document.getElementById('complete-profile-return-to')?.value;
        if (rawReturnTo) {
            try {
                const parsed = new URL(rawReturnTo, window.location.origin);
                if (parsed.origin === window.location.origin && parsed.pathname.startsWith('/mobile/')) {
                    const skipLink = document.querySelector('a[href*="/mobile/choose-doctor"], a[href*="/mobile/active-doctor"]');
                    if (skipLink) {
                        skipLink.setAttribute('href', parsed.pathname + parsed.search);
                    }
                }
            } catch (_) {}
        }

        // 3. Setup Checkbox Interactive Card Styling
        this.setupCardCheckboxes();

        // 4. Setup Blood Type Dropdown Picker
        this.setupBloodTypeDropdown();

        // 5. Setup Quick Allergy Fill Shortcuts
        this.setupQuickAllergyFills();

        // 6. Setup Form Submission & Inline Validation Listeners
        this.setupForm();
        this.setupLiveErrorClearing();
    }

    showFieldError(input, errorEl, wrapper, message) {
        if (input) {
            input.setAttribute('aria-invalid', 'true');
            input.classList.add('border-rose-500', 'focus:border-rose-500');
            input.classList.remove('border-clinic-border');
        }
        if (wrapper) {
            wrapper.classList.add('border-rose-500');
            wrapper.classList.remove('border-clinic-border');
        }
        if (errorEl) {
            const textSpan = errorEl.querySelector('.error-text');
            if (textSpan) {
                textSpan.textContent = message;
            } else {
                errorEl.textContent = message;
            }
            errorEl.classList.remove('hidden');
            errorEl.classList.add('flex');
        }
    }

    clearFieldError(input, errorEl, wrapper) {
        if (input) {
            input.removeAttribute('aria-invalid');
            input.classList.remove('border-rose-500', 'focus:border-rose-500');
            input.classList.add('border-clinic-border');
        }
        if (wrapper) {
            wrapper.classList.remove('border-rose-500');
            wrapper.classList.add('border-clinic-border');
        }
        if (errorEl) {
            const textSpan = errorEl.querySelector('.error-text');
            if (textSpan) {
                textSpan.textContent = '';
            } else {
                errorEl.textContent = '';
            }
            errorEl.classList.add('hidden');
            errorEl.classList.remove('flex');
        }
    }

    setupLiveErrorClearing() {
        const emPhoneInput = document.getElementById('emergency-phone-input');
        const emPhoneError = document.getElementById('emergency-phone-input-error') || document.getElementById('emergency-phone-error');
        const emPhoneWrapper = document.getElementById('emergency-phone-input-wrapper') || document.getElementById('emergency-phone-wrapper');

        const emRelInput = document.getElementById('emergency-relation-input');
        const emRelError = document.getElementById('emergency-relation-input-error') || document.getElementById('emergency-relation-error');
        const emRelWrapper = document.getElementById('emergency-relation-input-wrapper') || document.getElementById('emergency-relation-wrapper');

        const allergiesInput = document.getElementById('medical-allergies-input');
        const allergiesError = document.getElementById('medical-allergies-error');

        if (emPhoneInput) {
            emPhoneInput.addEventListener('input', () => this.clearFieldError(emPhoneInput, emPhoneError, emPhoneWrapper));
        }
        if (emRelInput) {
            emRelInput.addEventListener('input', () => this.clearFieldError(emRelInput, emRelError, emRelWrapper));
        }
        if (allergiesInput) {
            allergiesInput.addEventListener('input', () => this.clearFieldError(allergiesInput, allergiesError, null));
        }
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
                    label.textContent = (val === 'لا أعلم' || val === 'unknown')
                        ? t('complete_profile.unknown_blood_type', 'لا أعلم فصيلة الدم')
                        : `${val} (${t('complete_profile.blood_type_label', 'فصيلة الدم')})`;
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
                if (submitText) submitText.textContent = t('complete_profile.saving', 'جاري حفظ السجل الطبي...');
                if (submitIcon) {
                    submitIcon.textContent = 'progress_activity';
                    submitIcon.classList.remove('!hidden', 'hidden');
                    submitIcon.style.display = 'inline-block';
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
                    const delimiter = getLocale() === 'en' ? ', ' : '، ';
                    const allergies = selectedAllergies.join(delimiter);

                    const emRelInput = document.getElementById('emergency-relation-input')
                        || document.querySelector('input[name="emergency_relation"]');
                    const emPhoneInput = document.getElementById('emergency-phone-input')
                        || document.querySelector('input[name="emergency_phone"]');
                    const emPhoneError = document.getElementById('emergency-phone-input-error') || document.getElementById('emergency-phone-error');
                    const emPhoneWrapper = document.getElementById('emergency-phone-input-wrapper') || document.getElementById('emergency-phone-wrapper');
                    const emRelError = document.getElementById('emergency-relation-input-error') || document.getElementById('emergency-relation-error');
                    const emRelWrapper = document.getElementById('emergency-relation-input-wrapper') || document.getElementById('emergency-relation-wrapper');
                    const allergiesError = document.getElementById('medical-allergies-input-error') || document.getElementById('medical-allergies-error');

                    const rawEmergencyPhone = emPhoneInput ? emPhoneInput.value.trim() : '';
                    const rawEmergencyRel = emRelInput ? emRelInput.value.trim() : '';

                    // Client-side Validation: Emergency Phone (must be valid Egyptian phone if entered)
                    if (rawEmergencyPhone) {
                        if (!isValidEgyptianPhone(rawEmergencyPhone)) {
                            this.showFieldError(
                                emPhoneInput,
                                emPhoneError,
                                emPhoneWrapper,
                                t('complete_profile.emergency_phone_invalid', 'رقم هاتف الطوارئ يجب أن يكون رقم هاتف مصري صحيح يبدأ بـ 01 ومكون من 11 رقماً.')
                            );
                            emPhoneInput?.focus();
                            showToast({
                                message: t('complete_profile.emergency_phone_fix', 'يرجى تصحيح رقم هاتف الطوارئ.'),
                                type: 'error'
                            });
                            return;
                        }
                    }

                    const emergencyContact = {
                        relation: rawEmergencyRel,
                        phone: rawEmergencyPhone
                    };

                    const medicalProfile = {
                        blood_type: bloodType || null,
                        conditions: selectedConditions,
                        allergies: allergies,
                        emergency_contact: emergencyContact,
                        saved_at: new Date().toISOString(),
                    };

                    localStorage.setItem('myclinic_medical_profile', JSON.stringify(medicalProfile));

                    // If authenticated, update user profile and medical notes on backend (NEVER swallow errors)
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
                            if (apiErr.response?.status === 422 && apiErr.response.data?.errors) {
                                const errs = apiErr.response.data.errors;
                                if (errs['emergency_contact.phone']) {
                                    this.showFieldError(emPhoneInput, emPhoneError, emPhoneWrapper, errs['emergency_contact.phone'][0]);
                                    emPhoneInput?.focus();
                                }
                                if (errs['emergency_contact.relation']) {
                                    this.showFieldError(emRelInput, emRelError, emRelWrapper, errs['emergency_contact.relation'][0]);
                                }
                                if (errs['allergies']) {
                                    this.showFieldError(allergiesInput, allergiesError, null, errs['allergies'][0]);
                                }
                                throw new Error(apiErr.response.data.message || t('common.review_inputs', 'يرجى مراجعة البيانات المدخلة.'));
                            }

                            if (apiErr.response?.status === 401) {
                                showToast({
                                    message: t('common.session_expired', 'انتهت جلستك، يرجى تسجيل الدخول مجدداً.'),
                                    type: 'error'
                                });
                                setTimeout(() => {
                                    window.location.href = '/mobile/login';
                                }, 800);
                                return;
                            }

                            throw new Error(apiErr.message || t('complete_profile.save_error', 'فشل الاتصال بالخادم لحفظ الملف الطبي.'));
                        }
                    }

                    showToast({
                        message: t('complete_profile.save_success', 'تم حفظ بياناتك الطبية بنجاح! مرحباً بك'),
                        type: 'success'
                    });

                    setTimeout(() => {
                        const urlParams = new URLSearchParams(window.location.search);
                        const rawReturnTo = urlParams.get('return_to') || document.getElementById('complete-profile-return-to')?.value;
                        let safeReturn = null;
                        if (rawReturnTo) {
                            try {
                                const parsed = new URL(rawReturnTo, window.location.origin);
                                if (parsed.origin === window.location.origin && parsed.pathname.startsWith('/mobile/')) {
                                    safeReturn = parsed.pathname + parsed.search;
                                }
                            } catch (_) {}
                        }

                        if (safeReturn) {
                            window.location.href = safeReturn;
                            return;
                        }

                        if (clinicId && isPositiveInteger(clinicId)) {
                            window.location.href = `/mobile/active-doctor?clinic_id=${clinicId}`;
                        } else {
                            window.location.href = '/mobile/scan-qr';
                        }
                    }, 600);

                } catch (error) {
                    console.error('[CompleteProfilePage] Error:', error);
                    showToast({
                        message: error.message || t('common.general_error', 'حدث خطأ أثناء حفظ البيانات.'),
                        type: 'error'
                    });
                } finally {
                    this.isSubmitting = false;
                    submitBtn.disabled = false;
                    if (submitText) submitText.textContent = t('complete_profile.btn_submit', 'حفظ وبدء استخدام التطبيق');
                    if (submitIcon) {
                        submitIcon.textContent = '';
                        submitIcon.classList.remove('animate-spin');
                        submitIcon.classList.add('!hidden', 'hidden');
                        submitIcon.style.display = 'none';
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

