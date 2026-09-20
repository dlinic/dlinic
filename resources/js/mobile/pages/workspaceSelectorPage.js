/**
 * 🏥 Workspace Selector Screen Page Controller
 * Handles doctor workspace selection, active UI states, theme switching, and navigation.
 */

import { initSimulatorClock } from '../services/simulatorClock.js';
import { initTheme, toggleThemeMode } from '../services/themeManager.js';
import { setClinicId } from '../services/apiService.js';

class WorkspaceSelectorPage {
    constructor() {
        this.selectedDoctorId = '1';
        this.cards = [];
        this.submitBtn = null;
    }

    init() {
        // 1. Initialize Simulator Clock
        initSimulatorClock();

        // 2. Initialize Theme Management
        initTheme();
        this.setupThemeToggle();

        // 3. Cache DOM Elements
        this.cards = Array.from(document.querySelectorAll('.workspace-doctor-card'));
        this.submitBtn = document.getElementById('submit-workspace-btn');

        // 4. Retrieve stored active doctor or default to selected radio
        const storedId = localStorage.getItem('active_doctor_id') || localStorage.getItem('myclinic_clinic_id');
        const checkedRadio = document.querySelector('input[name="active_doctor"]:checked');

        if (storedId && this.cards.some(c => c.getAttribute('data-doctor-id') === storedId)) {
            this.selectedDoctorId = storedId;
        } else if (checkedRadio) {
            this.selectedDoctorId = checkedRadio.value;
        }

        // Apply initial visual state
        this.updateActiveCardUI(this.selectedDoctorId);

        // 5. Setup Card Click Listeners
        this.cards.forEach(card => {
            card.addEventListener('click', (e) => {
                const doctorId = card.getAttribute('data-doctor-id');
                if (doctorId) {
                    this.selectDoctor(doctorId);
                }
            });
        });

        // 6. Setup Radio Change Listeners
        const radios = document.querySelectorAll('input[name="active_doctor"]');
        radios.forEach(radio => {
            radio.addEventListener('change', (e) => {
                if (e.target.checked) {
                    this.selectDoctor(e.target.value);
                }
            });
        });

        // 7. Setup Submit Action Button
        if (this.submitBtn) {
            this.submitBtn.addEventListener('click', () => {
                this.submitSelection();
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

    selectDoctor(doctorId) {
        this.selectedDoctorId = doctorId;
        setClinicId(doctorId);

        // Update radio input state
        const radio = document.querySelector(`input[name="active_doctor"][value="${doctorId}"]`);
        if (radio) {
            radio.checked = true;
        }

        // Update cards UI classes
        this.updateActiveCardUI(doctorId);
    }

    updateActiveCardUI(selectedId) {
        this.cards.forEach(card => {
            const cardId = card.getAttribute('data-doctor-id');
            const isSelected = cardId === selectedId;
            const avatarBox = card.querySelector('.relative.shrink-0 > div');
            const doctorTitle = card.querySelector('h3');
            const radioIcon = card.querySelector('.workspace-radio-icon span');
            const radioWrapper = card.querySelector('.workspace-radio-icon');

            if (isSelected) {
                card.classList.remove('border-clinic-border');
                card.classList.add('border-2', 'border-clinic-primary', 'bg-clinic-primary-light/15', 'shadow-sm', 'shadow-clinic-primary/10');
                if (avatarBox) {
                    avatarBox.classList.remove('border-clinic-border');
                    avatarBox.classList.add('border-clinic-primary', 'shadow-xs');
                }
                if (doctorTitle) {
                    doctorTitle.classList.remove('font-bold');
                    doctorTitle.classList.add('font-black');
                }
                if (radioIcon) radioIcon.textContent = 'radio_button_checked';
                if (radioWrapper) {
                    radioWrapper.classList.remove('text-slate-300', 'dark:text-slate-600');
                    radioWrapper.classList.add('text-clinic-primary', 'scale-105');
                }
            } else {
                card.classList.remove('border-2', 'border-clinic-primary', 'bg-clinic-primary-light/15', 'shadow-sm', 'shadow-clinic-primary/10');
                card.classList.add('border', 'border-clinic-border', 'shadow-2xs');
                if (avatarBox) {
                    avatarBox.classList.remove('border-clinic-primary', 'shadow-xs');
                    avatarBox.classList.add('border-clinic-border');
                }
                if (doctorTitle) {
                    doctorTitle.classList.remove('font-black');
                    doctorTitle.classList.add('font-bold');
                }
                if (radioIcon) radioIcon.textContent = 'radio_button_unchecked';
                if (radioWrapper) {
                    radioWrapper.classList.remove('text-clinic-primary', 'scale-105');
                    radioWrapper.classList.add('text-slate-300', 'dark:text-slate-600');
                }
            }
        });
    }

    submitSelection() {
        const targetUrl = this.submitBtn ? this.submitBtn.getAttribute('data-target-url') || '/mobile/home' : '/mobile/home';
        const url = new URL(targetUrl, window.location.origin);
        url.searchParams.set('clinic_id', this.selectedDoctorId);

        window.location.href = url.toString();
    }
}

export function initWorkspaceSelectorPage() {
    const page = new WorkspaceSelectorPage();
    page.init();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initWorkspaceSelectorPage);
} else {
    initWorkspaceSelectorPage();
}

document.addEventListener('mobile:navigated', () => {
    if (window.location.pathname.includes('/workspaces')) {
        initWorkspaceSelectorPage();
    }
});

