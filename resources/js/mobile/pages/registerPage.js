import { initSimulatorClock } from '../services/simulatorClock.js';
import { initTheme, toggleThemeMode } from '../services/themeManager.js';
import { showToast } from '../services/toastManager.js';
import { t, getLocale } from '../services/i18n.js';
import { authService, getClinicId, setClinicId, normalizePhone, isValidEgyptianPhone, isPositiveInteger, STORAGE_KEYS, clearAuthData, clearClinicContext } from '../services/apiService.js';
import { setFieldError, clearFieldError, clearAllErrors, applyBackendErrors } from '../services/formValidation.js';

class RegisterPage {
    constructor() {
        this.isPasswordVisible = false;
        this.isSubmitting = false;
    }

    init() {
        // Clear any previous authenticated session so new registration starts fresh
        const urlParams = new URLSearchParams(window.location.search);
        const urlClinic = urlParams.get('clinic_id');
        let pendingJoin = null;
        try {
            pendingJoin = sessionStorage.getItem('myclinic_pending_workspace_join');
        } catch (_) {}

        if (!urlClinic && !pendingJoin) {
            clearClinicContext();
        }
        clearAuthData({ keepClinic: Boolean(urlClinic || pendingJoin) });

        // 1. Initialize Simulator Clock & Theme
        initSimulatorClock();
        initTheme();
        this.setupThemeToggle();

        // 2. Setup Custom Gender Dropdown
        this.setupGenderDropdown();

        // 3. Setup Custom Arabic Birth Date Picker
        this.setupBirthDatePicker();

        // 4. Setup Password Visibility Toggle
        this.setupPasswordToggle();

        // 5. Setup Terms & Medical Consent Drawer
        this.setupTermsModal();

        // 6. Pre-fill phone if available in query
        this.prefillSavedPhone();

        // 7. National ID / passport (fills birth date and gender from the ID)
        this.setupIdentityField();

        // 8. Setup Form Submission & Validation
        this.setupRegisterForm();
    }

    prefillSavedPhone() {
        const phoneInput = document.getElementById('register-phone-input');
        const urlParams = new URLSearchParams(window.location.search);
        const urlPhone = urlParams.get('phone');
        const savedPhone = urlPhone || sessionStorage.getItem(STORAGE_KEYS.SAVED_PHONE);

        if (phoneInput && savedPhone) {
            phoneInput.value = savedPhone;
        }
    }

    setupGenderDropdown() {
        const trigger = document.getElementById('register-gender-trigger');
        const menu = document.getElementById('register-gender-menu');
        const input = document.getElementById('register-gender-input');
        const label = document.getElementById('register-gender-label');
        const chevron = document.getElementById('register-gender-chevron');
        const items = document.querySelectorAll('.gender-option-item, .register-gender-item');

        if (!trigger || !menu || !input) return;

        const toggleMenu = (open) => {
            if (open) {
                menu.classList.remove('hidden');
                setTimeout(() => {
                    menu.classList.remove('opacity-0', 'scale-95');
                    menu.classList.add('opacity-100', 'scale-100');
                    if (chevron) chevron.classList.add('rotate-180');
                }, 10);
            } else {
                menu.classList.remove('opacity-100', 'scale-100');
                menu.classList.add('opacity-0', 'scale-95');
                if (chevron) chevron.classList.remove('rotate-180');
                setTimeout(() => {
                    menu.classList.add('hidden');
                }, 150);
            }
        };

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const isOpen = !menu.classList.contains('hidden');
            toggleMenu(!isOpen);
        });

        items.forEach((item) => {
            item.addEventListener('click', (e) => {
                e.stopPropagation();
                const val = item.getAttribute('data-gender-val') || item.getAttribute('data-value') || 'male';
                const labelSpan = item.querySelector('div > span:not(.material-symbols-outlined)') || item.querySelector('span:not(.material-symbols-outlined)');
                const text = labelSpan ? labelSpan.textContent.trim() : (item.getAttribute('data-label') || item.textContent.trim());

                input.value = val;
                if (label) label.textContent = text;
                clearFieldError('register-gender-trigger');

                items.forEach((i) => {
                    const checkIcon = i.querySelector('.gender-check-icon') || i.querySelector('.material-symbols-outlined:last-child');
                    if (i === item) {
                        i.classList.add('bg-clinic-primary-light', 'text-clinic-primary');
                        i.classList.remove('text-clinic-text');
                        if (checkIcon) {
                            checkIcon.classList.remove('opacity-0');
                            checkIcon.classList.add('opacity-100');
                        }
                    } else {
                        i.classList.remove('bg-clinic-primary-light', 'text-clinic-primary');
                        i.classList.add('text-clinic-text');
                        if (checkIcon) {
                            checkIcon.classList.remove('opacity-100');
                            checkIcon.classList.add('opacity-0');
                        }
                    }
                });

                toggleMenu(false);
            });
        });

        document.addEventListener('click', () => {
            toggleMenu(false);
        });
    }

    setupBirthDatePicker() {
        const trigger = document.getElementById('register-birthdate-trigger');
        const menu = document.getElementById('register-birthdate-menu');
        const input = document.getElementById('register-birth-date-input');
        const label = document.getElementById('register-birthdate-label');
        const chevron = document.getElementById('register-birthdate-chevron');

        const headerTitle = document.getElementById('cal-header-title');
        const toggleViewBtn = document.getElementById('cal-toggle-view-btn');
        const toggleIcon = document.getElementById('cal-toggle-icon');
        const prevMonthBtn = document.getElementById('cal-prev-month-btn');
        const nextMonthBtn = document.getElementById('cal-next-month-btn');

        const daysView = document.getElementById('cal-days-view');
        const daysGrid = document.getElementById('cal-days-grid');

        const monthYearView = document.getElementById('cal-month-year-view');
        const viewYearLabel = document.getElementById('cal-view-year-label');
        const yearPrevBtn = document.getElementById('cal-year-prev');
        const yearNextBtn = document.getElementById('cal-year-next');
        const monthsGrid = document.getElementById('cal-months-grid');

        const todayBtn = document.getElementById('cal-today-btn');
        const confirmBtn = document.getElementById('cal-confirm-btn');

        if (!trigger || !menu || !input || !daysGrid) return;

        const isEnglish = getLocale() === 'en';
        const monthsList = Array.from({ length: 12 }, (_, i) => {
            return new Intl.DateTimeFormat(isEnglish ? 'en-US' : 'ar-EG', { month: isEnglish ? 'short' : 'long' }).format(new Date(2025, i, 1));
        });

        // State
        let currentDate = input.value ? new Date(input.value) : new Date();
        if (isNaN(currentDate.getTime())) currentDate = new Date();

        let viewYear = currentDate.getFullYear();
        let viewMonth = currentDate.getMonth();
        let selectedYear = input.value ? currentDate.getFullYear() : null;
        let selectedMonth = input.value ? currentDate.getMonth() : null;
        let selectedDay = input.value ? currentDate.getDate() : null;
        let isMonthYearMode = false;

        const pad = (n) => String(n).padStart(2, '0');
        const formatDate = (y, m, d) => `${y}-${pad(m + 1)}-${pad(d)}`;

        const updateInputAndLabel = () => {
            const formatted = formatDate(selectedYear, selectedMonth, selectedDay);
            input.value = formatted;
            if (label) label.textContent = formatted;
            clearFieldError('register-birthdate-trigger');
        };

        const renderMonthsGrid = () => {
            if (!monthsGrid) return;
            if (viewYearLabel) viewYearLabel.textContent = String(viewYear);
            monthsGrid.innerHTML = '';

            monthsList.forEach((mName, mIdx) => {
                const isSelected = selectedYear === viewYear && selectedMonth === mIdx;
                const isCurrentView = viewMonth === mIdx;
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = `py-2 rounded-xl text-xs font-bold transition-all cursor-pointer ${
                    isSelected
                        ? 'bg-clinic-primary text-white shadow-xs font-black'
                        : isCurrentView
                            ? 'bg-clinic-primary-light text-clinic-primary font-black border border-clinic-primary/30'
                            : 'bg-clinic-bg-subtle/70 text-clinic-text hover:bg-clinic-primary-light hover:text-clinic-primary'
                }`;
                btn.textContent = mName;
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    viewMonth = mIdx;
                    setMode(false);
                    renderCalendar();
                });
                monthsGrid.appendChild(btn);
            });
        };

        const renderCalendar = () => {
            if (headerTitle) {
                headerTitle.textContent = `${monthsList[viewMonth]} ${viewYear}`;
            }

            daysGrid.innerHTML = '';

            // First day of month
            const firstDay = new Date(viewYear, viewMonth, 1).getDay();
            const dayOffset = (firstDay + 1) % 7;

            const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
            const daysInPrevMonth = new Date(viewYear, viewMonth, 0).getDate();

            // Prev month padding
            for (let i = dayOffset - 1; i >= 0; i--) {
                const dNum = daysInPrevMonth - i;
                const cell = document.createElement('button');
                cell.type = 'button';
                cell.className = 'w-8 h-8 flex items-center justify-center rounded-xl text-clinic-muted/30 font-semibold cursor-pointer hover:bg-clinic-bg-subtle';
                cell.textContent = dNum;
                cell.addEventListener('click', (e) => {
                    e.stopPropagation();
                    viewMonth--;
                    if (viewMonth < 0) {
                        viewMonth = 11;
                        viewYear--;
                    }
                    selectedYear = viewYear;
                    selectedMonth = viewMonth;
                    selectedDay = dNum;
                    updateInputAndLabel();
                    renderCalendar();
                    toggleMenu(false);
                });
                daysGrid.appendChild(cell);
            }

            // Current month days
            for (let d = 1; d <= daysInMonth; d++) {
                const isSelected = selectedYear === viewYear && selectedMonth === viewMonth && selectedDay === d;
                const cell = document.createElement('button');
                cell.type = 'button';
                cell.className = `w-8 h-8 flex items-center justify-center rounded-xl text-xs font-bold transition-all cursor-pointer ${
                    isSelected
                        ? 'bg-clinic-primary text-white shadow-xs font-black scale-105'
                        : 'text-clinic-text hover:bg-clinic-primary-light hover:text-clinic-primary'
                }`;
                cell.textContent = d;
                cell.addEventListener('click', (e) => {
                    e.stopPropagation();
                    selectedYear = viewYear;
                    selectedMonth = viewMonth;
                    selectedDay = d;
                    updateInputAndLabel();
                    renderCalendar();
                    toggleMenu(false);
                });
                daysGrid.appendChild(cell);
            }

            // Next month padding
            const totalCells = dayOffset + daysInMonth;
            const nextPadding = (7 - (totalCells % 7)) % 7;
            for (let j = 1; j <= nextPadding; j++) {
                const cell = document.createElement('button');
                cell.type = 'button';
                cell.className = 'w-8 h-8 flex items-center justify-center rounded-xl text-clinic-muted/30 font-semibold cursor-pointer hover:bg-clinic-bg-subtle';
                cell.textContent = j;
                cell.addEventListener('click', (e) => {
                    e.stopPropagation();
                    viewMonth++;
                    if (viewMonth > 11) {
                        viewMonth = 0;
                        viewYear++;
                    }
                    selectedYear = viewYear;
                    selectedMonth = viewMonth;
                    selectedDay = j;
                    updateInputAndLabel();
                    renderCalendar();
                    toggleMenu(false);
                });
                daysGrid.appendChild(cell);
            }
        };

        const setMode = (monthYearMode) => {
            isMonthYearMode = monthYearMode;
            if (isMonthYearMode) {
                if (daysView) daysView.classList.add('hidden');
                if (monthYearView) monthYearView.classList.remove('hidden');
                if (toggleIcon) toggleIcon.textContent = 'calendar_view_day';
                renderMonthsGrid();
            } else {
                if (daysView) daysView.classList.remove('hidden');
                if (monthYearView) monthYearView.classList.add('hidden');
                if (toggleIcon) toggleIcon.textContent = 'expand_more';
            }
        };

        const toggleMenu = (open) => {
            if (open) {
                menu.classList.remove('hidden');
                setTimeout(() => {
                    menu.classList.remove('opacity-0', 'scale-95');
                    menu.classList.add('opacity-100', 'scale-100');
                    if (chevron) chevron.classList.add('rotate-180');
                }, 10);
                renderCalendar();
            } else {
                menu.classList.remove('opacity-100', 'scale-100');
                menu.classList.add('opacity-0', 'scale-95');
                if (chevron) chevron.classList.remove('rotate-180');
                setTimeout(() => {
                    menu.classList.add('hidden');
                }, 150);
            }
        };

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const isOpen = !menu.classList.contains('hidden');
            toggleMenu(!isOpen);
        });

        if (prevMonthBtn) {
            prevMonthBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                viewMonth--;
                if (viewMonth < 0) {
                    viewMonth = 11;
                    viewYear--;
                }
                renderCalendar();
            });
        }

        if (nextMonthBtn) {
            nextMonthBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                viewMonth++;
                if (viewMonth > 11) {
                    viewMonth = 0;
                    viewYear++;
                }
                renderCalendar();
            });
        }

        if (toggleViewBtn) {
            toggleViewBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                setMode(!isMonthYearMode);
            });
        }

        if (yearPrevBtn) {
            yearPrevBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                viewYear--;
                renderMonthsGrid();
            });
        }

        if (yearNextBtn) {
            yearNextBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                viewYear++;
                renderMonthsGrid();
            });
        }

        if (todayBtn) {
            todayBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                const now = new Date();
                selectedYear = now.getFullYear();
                selectedMonth = now.getMonth();
                selectedDay = now.getDate();
                viewYear = selectedYear;
                viewMonth = selectedMonth;
                updateInputAndLabel();
                renderCalendar();
                toggleMenu(false);
            });
        }

        if (confirmBtn) {
            confirmBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                updateInputAndLabel();
                toggleMenu(false);
            });
        }

        document.addEventListener('click', () => {
            toggleMenu(false);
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

    setupPasswordToggle() {
        // Main Password Toggle
        const toggleBtn = document.getElementById('toggle-register-password-btn') || document.getElementById('toggle-password-btn');
        const passwordInput = document.getElementById('register-password-input');
        const visibilityIcon = document.getElementById('register-password-icon') || document.getElementById('password-icon');

        if (toggleBtn && passwordInput && visibilityIcon) {
            toggleBtn.addEventListener('click', () => {
                this.isPasswordVisible = !this.isPasswordVisible;
                passwordInput.type = this.isPasswordVisible ? 'text' : 'password';
                visibilityIcon.textContent = this.isPasswordVisible ? 'visibility_off' : 'visibility';
            });
        }

        // Confirmation Password Toggle
        const toggleConfBtn = document.getElementById('toggle-register-password-conf-btn');
        const passwordConfInput = document.getElementById('register-password-conf-input');
        const visibilityConfIcon = document.getElementById('register-password-conf-icon');

        if (toggleConfBtn && passwordConfInput && visibilityConfIcon) {
            let isConfVisible = false;
            toggleConfBtn.addEventListener('click', () => {
                isConfVisible = !isConfVisible;
                passwordConfInput.type = isConfVisible ? 'text' : 'password';
                visibilityConfIcon.textContent = isConfVisible ? 'visibility_off' : 'visibility';
            });
        }
    }

    setupTermsModal() {
        const openTermsBtn = document.getElementById('open-terms-btn');
        const openConsentBtn = document.getElementById('open-consent-btn');
        const closeTermsBtn = document.getElementById('close-terms-modal-btn');
        const expandTermsBtn = document.getElementById('expand-terms-modal-btn');
        const expandTermsIcon = document.getElementById('expand-terms-icon');
        const acceptTermsBtn = document.getElementById('accept-terms-btn');
        const termsContainer = document.getElementById('terms-modal-container');
        const termsBackdrop = document.getElementById('terms-modal-backdrop');
        const termsCard = document.getElementById('terms-modal-card');
        const dragArea = document.getElementById('terms-modal-drag-area');
        const dragHint = document.getElementById('terms-modal-drag-hint');
        const checkbox = document.getElementById('terms-checkbox');

        let isExpanded = false;

        const setExpanded = (expanded) => {
            isExpanded = expanded;
            if (!termsCard) return;

            if (isExpanded) {
                termsCard.classList.remove('h-[65%]');
                termsCard.classList.add('h-[94%]');
                if (expandTermsIcon) expandTermsIcon.textContent = 'close_fullscreen';
                if (dragHint) dragHint.textContent = t('register.terms_drag_down', 'اسحب للأسفل للتصغير');
            } else {
                termsCard.classList.remove('h-[94%]');
                termsCard.classList.add('h-[65%]');
                if (expandTermsIcon) expandTermsIcon.textContent = 'open_in_full';
                if (dragHint) dragHint.textContent = t('register.terms_drag_up', 'اسحب للأعلى لتوسيع القراءة');
            }
        };

        const openModal = () => {
            if (termsContainer && termsCard && termsBackdrop) {
                setExpanded(false);
                termsContainer.classList.remove('hidden');
                setTimeout(() => {
                    termsContainer.classList.remove('pointer-events-none');
                    termsBackdrop.classList.remove('opacity-0');
                    termsBackdrop.classList.add('opacity-100');
                    termsCard.classList.remove('translate-y-full');
                    termsCard.classList.add('translate-y-0');
                }, 10);
            }
        };

        const closeModal = () => {
            if (termsContainer && termsCard && termsBackdrop) {
                termsCard.classList.remove('translate-y-0');
                termsCard.classList.add('translate-y-full');
                termsBackdrop.classList.remove('opacity-100');
                termsBackdrop.classList.add('opacity-0');
                termsContainer.classList.add('pointer-events-none');
                setTimeout(() => {
                    termsContainer.classList.add('hidden');
                    setExpanded(false);
                }, 300);
            }
        };

        if (openTermsBtn) openTermsBtn.addEventListener('click', openModal);
        if (openConsentBtn) openConsentBtn.addEventListener('click', openModal);
        if (closeTermsBtn) closeTermsBtn.addEventListener('click', closeModal);
        if (termsBackdrop) termsBackdrop.addEventListener('click', closeModal);

        if (expandTermsBtn) {
            expandTermsBtn.addEventListener('click', () => {
                setExpanded(!isExpanded);
            });
        }

        if (dragArea) {
            let startY = 0;
            let currentY = 0;

            dragArea.addEventListener('click', () => {
                setExpanded(!isExpanded);
            });

            dragArea.addEventListener('touchstart', (e) => {
                startY = e.touches[0].clientY;
                currentY = startY;
            }, { passive: true });

            dragArea.addEventListener('touchmove', (e) => {
                currentY = e.touches[0].clientY;
            }, { passive: true });

            dragArea.addEventListener('touchend', () => {
                const deltaY = currentY - startY;
                // Swipe up -> expand
                if (deltaY < -30 && !isExpanded) {
                    setExpanded(true);
                }
                // Swipe down -> collapse or close
                else if (deltaY > 50) {
                    if (isExpanded) {
                        setExpanded(false);
                    } else {
                        closeModal();
                    }
                }
            });
        }

        if (acceptTermsBtn) {
            acceptTermsBtn.addEventListener('click', () => {
                if (checkbox) checkbox.checked = true;
                showToast({
                    message: t('register.terms_accepted', 'تمت الموافقة على الشروط والأحكام الطبية'),
                    type: 'success'
                });
                closeModal();
            });
        }
    }

    /** Egyptian national ID → { birth: 'YYYY-MM-DD', gender } or null. The server checks it again. */
    static parseNationalId(raw) {
        const id = RegisterPage.digits(raw);
        const m = id.match(/^([23])(\d{2})(\d{2})(\d{2})(\d{2})\d{3}(\d)\d$/);
        if (!m) return null;
        const governorates = ['01', '02', '03', '04', '11', '12', '13', '14', '15', '16', '17', '18', '19', '21', '22', '23', '24', '25', '26', '27', '28', '29', '31', '32', '33', '34', '35', '88'];
        const year = (m[1] === '2' ? 1900 : 2000) + Number(m[2]);
        const month = Number(m[3]);
        const day = Number(m[4]);
        const d = new Date(year, month - 1, day);
        if (d.getFullYear() !== year || d.getMonth() !== month - 1 || d.getDate() !== day || d > new Date() || !governorates.includes(m[5])) return null;
        return { birth: `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`, gender: Number(m[6]) % 2 === 1 ? 'male' : 'female' };
    }

    static digits(raw) {
        return String(raw || '').replace(/[٠-٩]/g, (c) => String('٠١٢٣٤٥٦٧٨٩'.indexOf(c))).replace(/[\s-]/g, '').toUpperCase();
    }

    static wordCount(name) {
        return String(name || '').trim().split(/\s+/).filter(Boolean).length;
    }

    setupIdentityField() {
        const typeInput = document.getElementById('register-id-type-input');
        const idInput = document.getElementById('register-national-id-input');
        const label = document.getElementById('register-national-id-label');
        const derived = document.getElementById('register-national-id-derived');
        const row = document.getElementById('register-gender-birth-row');
        const birthInput = document.getElementById('register-birth-date-input');
        const birthLabel = document.getElementById('register-birthdate-label');
        const genderInput = document.getElementById('register-gender-input');
        const genderLabel = document.getElementById('register-gender-label');
        const nameLabel = document.querySelector('label[for="register-name-input"]');
        const nameInput = document.getElementById('register-name-input');
        if (!typeInput || !idInput) return;

        const isAr = getLocale() !== 'en';
        const texts = {
            national: isAr ? 'الرقم القومي *' : 'National ID *',
            passport: isAr ? 'رقم جواز السفر *' : 'Passport number *',
            nameNational: isAr ? 'الاسم رباعي كما في البطاقة *' : 'Full four-part name as on your ID *',
            namePassport: isAr ? 'الاسم كاملاً كما في جواز السفر *' : 'Full name as in your passport *',
            born: isAr ? 'مواليد' : 'Born',
            male: isAr ? 'ذكر' : 'Male',
            female: isAr ? 'أنثى' : 'Female',
        };

        const fillFromId = () => {
            if (typeInput.value !== 'national_id') return;
            const parsed = RegisterPage.parseNationalId(idInput.value);
            if (!parsed) {
                derived?.classList.add('hidden');
                if (birthInput) birthInput.value = '';
                if (genderInput) genderInput.value = '';
                return;
            }
            clearFieldError(idInput);
            if (birthInput) birthInput.value = parsed.birth;
            if (birthLabel) birthLabel.textContent = parsed.birth;
            if (genderInput) genderInput.value = parsed.gender;
            if (genderLabel) genderLabel.textContent = parsed.gender === 'male' ? texts.male : texts.female;
            if (derived) {
                derived.textContent = `${texts.born} \u2066${parsed.birth}\u2069 • ${parsed.gender === 'male' ? texts.male : texts.female}`;
                derived.classList.remove('hidden');
            }
        };

        const setType = (type) => {
            typeInput.value = type;
            document.querySelectorAll('.register-id-type-btn').forEach((btn) => {
                const on = btn.dataset.idType === type;
                btn.classList.toggle('bg-clinic-primary', on);
                btn.classList.toggle('text-white', on);
                btn.classList.toggle('text-clinic-muted', !on);
            });
            const passport = type === 'passport';
            if (label) label.textContent = passport ? texts.passport : texts.national;
            if (nameLabel) nameLabel.textContent = passport ? texts.namePassport : texts.nameNational;
            idInput.placeholder = passport ? idInput.dataset.placeholderPassport : idInput.dataset.placeholderNational;
            idInput.inputMode = passport ? 'text' : 'numeric';
            idInput.maxLength = passport ? 20 : 14;
            idInput.value = '';
            clearFieldError(idInput);
            derived?.classList.add('hidden');
            row?.classList.toggle('hidden', !passport);
            if (birthInput) birthInput.value = '';
            if (genderInput) genderInput.value = '';
            if (!passport && nameInput) nameInput.placeholder = isAr ? 'مثال: محمد أحمد محمود علي' : 'e.g. Mohamed Ahmed Mahmoud Ali';
        };

        document.querySelectorAll('.register-id-type-btn').forEach((btn) => {
            btn.addEventListener('click', () => setType(btn.dataset.idType));
        });
        idInput.addEventListener('input', fillFromId);
    }

    setupRegisterForm() {
        const form = document.getElementById('register-form');
        const nameInput = document.getElementById('register-name-input');
        const phoneInput = document.getElementById('register-phone-input');
        const birthDateInput = document.getElementById('register-birth-date-input');
        const genderInput = document.getElementById('register-gender-input');
        const emailInput = document.getElementById('register-email-input');
        const passwordInput = document.getElementById('register-password-input');
        const passwordConfInput = document.getElementById('register-password-conf-input');
        const termsCheckbox = document.getElementById('terms-checkbox');
        const submitBtn = document.getElementById('register-submit-btn');
        const submitText = document.getElementById('register-submit-text');
        const submitIcon = document.getElementById('register-submit-icon');

        if (termsCheckbox) {
            termsCheckbox.addEventListener('change', () => {
                if (termsCheckbox.checked) {
                    clearFieldError('terms-checkbox');
                }
            });
        }

        if (form && submitBtn) {
            if (form.dataset.registerBound === 'true') {
                return;
            }
            form.dataset.registerBound = 'true';

            const handleSubmit = async (e) => {
                if (e) e.preventDefault();

                if (this.isSubmitting || form.dataset.isSubmitting === 'true') return;

                const name = nameInput ? nameInput.value.trim() : '';
                const rawPhone = phoneInput ? phoneInput.value.trim() : '';
                const normPhone = normalizePhone(rawPhone);
                const birthDate = birthDateInput ? birthDateInput.value.trim() : '';
                const gender = genderInput ? genderInput.value : '';
                const email = emailInput ? emailInput.value.trim() : null;
                const password = passwordInput ? passwordInput.value : '';
                const passwordConf = passwordConfInput ? passwordConfInput.value : '';
                const isTermsChecked = termsCheckbox ? termsCheckbox.checked : false;
                const idType = document.getElementById('register-id-type-input')?.value === 'passport' ? 'passport' : 'national_id';
                const idInput = document.getElementById('register-national-id-input');
                const nationalId = RegisterPage.digits(idInput ? idInput.value : '');

                clearAllErrors(form);

                let hasClientError = false;

                if (!name || name.length < 3) {
                    setFieldError(nameInput, t('register.validation.name_required', 'يرجى إدخال الاسم كاملاً (3 أحرف على الأقل).'));
                    nameInput.focus();
                    hasClientError = true;
                }

                if (!hasClientError && RegisterPage.wordCount(name) < (idType === 'passport' ? 2 : 4)) {
                    setFieldError(nameInput, idType === 'passport'
                        ? t('register.validation.name_passport', 'اكتب الاسم كاملاً كما في جواز السفر.')
                        : t('register.validation.name_four_parts', 'اكتب الاسم رباعياً كما في البطاقة.'));
                    nameInput.focus();
                    hasClientError = true;
                }

                if (!nationalId) {
                    setFieldError(idInput, idType === 'passport'
                        ? t('register.validation.passport_required', 'يرجى إدخال رقم جواز السفر.')
                        : t('register.validation.national_id_required', 'يرجى إدخال الرقم القومي.'));
                    if (!hasClientError) idInput.focus();
                    hasClientError = true;
                } else if (idType === 'national_id' && !RegisterPage.parseNationalId(nationalId)) {
                    setFieldError(idInput, t('register.validation.national_id_invalid', 'الرقم القومي غير صحيح (14 رقماً).'));
                    if (!hasClientError) idInput.focus();
                    hasClientError = true;
                } else if (idType === 'passport' && !/^[A-Z0-9]{6,20}$/.test(nationalId)) {
                    setFieldError(idInput, t('register.validation.passport_invalid', 'رقم جواز السفر غير صحيح.'));
                    if (!hasClientError) idInput.focus();
                    hasClientError = true;
                }

                if (!rawPhone) {
                    setFieldError(phoneInput, t('register.validation.phone_required', 'يرجى إدخال رقم الهاتف المحمول.'));
                    if (!hasClientError) phoneInput.focus();
                    hasClientError = true;
                } else if (normPhone.length !== 11 || !isValidEgyptianPhone(normPhone)) {
                    setFieldError(phoneInput, t('register.validation.phone_invalid', 'رقم الهاتف غير صالح. يجب أن يتكون من 11 رقماً ويبدأ بـ 01 (010، 011، 012، 015).'));
                    if (!hasClientError) phoneInput.focus();
                    hasClientError = true;
                }

                if (!birthDate && idType === 'passport') {
                    setFieldError('register-birthdate-trigger', t('register.validation.birth_date_required', 'يرجى اختيار تاريخ الميلاد.'));
                    if (!hasClientError) document.getElementById('register-birthdate-trigger')?.focus();
                    hasClientError = true;
                }

                if (!password) {
                    setFieldError(passwordInput, t('register.validation.password_required', 'يرجى كتابة كلمة المرور.'));
                    if (!hasClientError) passwordInput.focus();
                    hasClientError = true;
                } else if (password.length < 6) {
                    setFieldError(passwordInput, t('register.validation.password_min', 'كلمة المرور يجب أن تتكون من 6 أحرف على الأقل.'));
                    if (!hasClientError) passwordInput.focus();
                    hasClientError = true;
                }

                if (!passwordConf) {
                    setFieldError(passwordConfInput, t('new_password.confirm_required', 'يرجى تأكيد كلمة المرور.'));
                    if (!hasClientError) passwordConfInput.focus();
                    hasClientError = true;
                } else if (password !== passwordConf) {
                    setFieldError(passwordConfInput, t('new_password.mismatch_error', 'كلمتا المرور غير متطابقتين.'));
                    if (!hasClientError) passwordConfInput.focus();
                    hasClientError = true;
                }

                if (!isTermsChecked) {
                    setFieldError('terms-checkbox', t('register.validation.terms_required', 'يجب الموافقة على الشروط والأحكام للمتابعة.'));
                    hasClientError = true;
                }

                if (hasClientError) {
                    return;
                }

                // 1. Resolve Active Clinic ID context only if explicitly provided via URL or pending QR scan
                let clinicId = null;
                const urlParams = new URLSearchParams(window.location.search);
                const urlClinic = urlParams.get('clinic_id');
                if (urlClinic && isPositiveInteger(urlClinic)) {
                    clinicId = urlClinic;
                } else {
                    let pendingJoin = null;
                    try {
                        const rawPending = sessionStorage.getItem('myclinic_pending_workspace_join');
                        if (rawPending) pendingJoin = JSON.parse(rawPending);
                    } catch (_) {}
                    if (pendingJoin && pendingJoin.clinic_id && isPositiveInteger(pendingJoin.clinic_id)) {
                        clinicId = String(pendingJoin.clinic_id);
                    }
                }

                // Calculate approximate age from birth date if available
                let age = null;
                if (birthDate) {
                    const birthYear = new Date(birthDate).getFullYear();
                    if (!isNaN(birthYear)) {
                        age = Math.max(0, new Date().getFullYear() - birthYear);
                    }
                }

                // Loading State
                this.isSubmitting = true;
                form.dataset.isSubmitting = 'true';
                submitBtn.disabled = true;
                if (submitText) submitText.textContent = t('register.creating_account', 'جاري إنشاء الحساب وإرسال الـ OTP...');
                if (submitIcon) {
                    submitIcon.textContent = 'progress_activity';
                    submitIcon.classList.remove('!hidden', 'hidden');
                    submitIcon.style.display = 'inline-block';
                    submitIcon.classList.add('animate-spin');
                }

                try {
                    sessionStorage.setItem(STORAGE_KEYS.SAVED_PHONE, normPhone);

                    const res = await authService.registerStep1({
                        phone: normPhone,
                        name,
                        email,
                        password,
                        password_confirmation: passwordConf,
                        birth_date: birthDate,
                        age,
                        gender,
                        terms_accepted: Boolean(isTermsChecked),
                        clinic_id: clinicId || undefined,
                        id_document_type: idType,
                        national_id: nationalId,
                    });

                    const activeClinicId = res?.clinic_id || clinicId;
                    if (activeClinicId && isPositiveInteger(activeClinicId)) {
                        setClinicId(activeClinicId);
                    }

                    showToast({
                        message: res?.message || t('otp.resent_success', 'تم إرسال كود التحقق بنجاح!'),
                        type: 'success'
                    });

                    setTimeout(() => {
                        const urlParams = new URLSearchParams(window.location.search);
                        const rawReturnTo = urlParams.get('return_to');
                        let safeReturn = null;
                        if (rawReturnTo) {
                            try {
                                const parsed = new URL(rawReturnTo, window.location.origin);
                                if (parsed.origin === window.location.origin && parsed.pathname.startsWith('/mobile/')) {
                                    safeReturn = parsed.pathname + parsed.search;
                                }
                            } catch (_) {}
                        }

                        const targetClinic = activeClinicId || clinicId;
                        let otpUrl = (targetClinic && isPositiveInteger(targetClinic))
                            ? `/mobile/login-otp?phone=${encodeURIComponent(normPhone)}&flow=register&clinic_id=${targetClinic}`
                            : `/mobile/login-otp?phone=${encodeURIComponent(normPhone)}&flow=register`;

                        if (safeReturn) {
                            otpUrl += `&return_to=${encodeURIComponent(safeReturn)}`;
                        }

                        window.location.href = otpUrl;
                    }, 500);

                } catch (error) {
                    console.error('[RegisterPage] Registration error:', error);
                    let errMessage = error.message;

                    if (error.status === 422 && error.errors) {
                        applyBackendErrors(form, error.errors, {
                            national_id: idInput,
                            name: nameInput,
                            phone: phoneInput,
                            password: passwordInput,
                            password_confirmation: passwordConfInput,
                            gender: 'register-gender-trigger',
                            birth_date: 'register-birthdate-trigger',
                            terms_accepted: 'terms-checkbox',
                        });
                        errMessage = null; // Do NOT show toast: errors are rendered directly under inputs with danger borders
                    } else if (error.status === 429) {
                        errMessage = t('register.error_429', 'تجاوزت الحد المسموح لمحاولات التسجيل. يرجى الانتظار قليلاً والمحاولة لاحقاً.');
                    }

                    if (errMessage) {
                        showToast({
                            message: errMessage || t('register.error', 'فشل إتمام خطوة التسجيل، يرجى المحاولة مرة أخرى.'),
                            type: 'error'
                        });
                    }
                } finally {
                    this.isSubmitting = false;
                    delete form.dataset.isSubmitting;
                    submitBtn.disabled = false;
                    if (submitText) submitText.textContent = t('register.submit_btn', 'إنشاء الحساب والمتابعة');
                    if (submitIcon) {
                        submitIcon.textContent = '';
                        submitIcon.classList.remove('animate-spin');
                        submitIcon.classList.add('!hidden', 'hidden');
                        submitIcon.style.display = 'none';
                    }
                }
            };

            form.addEventListener('submit', handleSubmit);
            submitBtn.addEventListener('click', (e) => {
                if (form.dataset.isSubmitting === 'true') {
                    e.preventDefault();
                    return;
                }
                if (submitBtn.form !== form) {
                    e.preventDefault();
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit();
                    } else {
                        handleSubmit(e);
                    }
                }
            });
        }
    }
}

export function initRegisterPage() {
    const form = document.getElementById('register-form');
    if (!form || form.dataset.registerInitialized === 'true') {
        return;
    }
    form.dataset.registerInitialized = 'true';

    const page = new RegisterPage();
    page.init();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initRegisterPage);
} else {
    initRegisterPage();
}

document.addEventListener('mobile:navigated', () => {
    if (window.location.pathname.includes('/register')) {
        initRegisterPage();
    }
});
