/**
 * 📝 Register Screen Page Controller
 * Handles registration form validation, password visibility toggle, terms modal drawer, and OTP redirection.
 */

import { initSimulatorClock } from '../services/simulatorClock.js';
import { initTheme, toggleThemeMode } from '../services/themeManager.js';
import { showToast } from '../services/toastManager.js';

class RegisterPage {
    constructor() {
        this.isPasswordVisible = false;
        this.isSubmitting = false;
    }

    init() {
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

        // 6. Setup Form Submission & Validation
        this.setupRegisterForm();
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

        const arabicMonths = [
            'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو',
            'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'
        ];

        // State
        let currentDate = input.value ? new Date(input.value) : new Date(1995, 4, 15);
        if (isNaN(currentDate.getTime())) currentDate = new Date(1995, 4, 15);

        let viewYear = currentDate.getFullYear();
        let viewMonth = currentDate.getMonth();
        let selectedYear = currentDate.getFullYear();
        let selectedMonth = currentDate.getMonth();
        let selectedDay = currentDate.getDate();
        let isMonthYearMode = false;

        const pad = (n) => String(n).padStart(2, '0');
        const formatDate = (y, m, d) => `${y}-${pad(m + 1)}-${pad(d)}`;

        const updateInputAndLabel = () => {
            const formatted = formatDate(selectedYear, selectedMonth, selectedDay);
            input.value = formatted;
            if (label) label.textContent = formatted;
        };

        const renderMonthsGrid = () => {
            if (!monthsGrid) return;
            if (viewYearLabel) viewYearLabel.textContent = String(viewYear);
            monthsGrid.innerHTML = '';

            arabicMonths.forEach((mName, mIdx) => {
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
                headerTitle.textContent = `${arabicMonths[viewMonth]} ${viewYear}`;
            }

            daysGrid.innerHTML = '';

            // First day of month
            const firstDay = new Date(viewYear, viewMonth, 1).getDay(); // 0 = Sun, 6 = Sat
            const dayOffset = (firstDay + 1) % 7; // Sat = 0, Sun = 1 ... Fri = 6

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
                });
                daysGrid.appendChild(cell);
            }

            // Current month days
            for (let d = 1; d <= daysInMonth; d++) {
                const isSelected = selectedYear === viewYear && selectedMonth === viewMonth && selectedDay === d;
                const cell = document.createElement('button');
                cell.type = 'button';
                cell.className = `w-8 h-8 flex items-center justify-center rounded-xl font-bold transition-all cursor-pointer ${
                    isSelected 
                        ? 'bg-clinic-primary text-white shadow-md shadow-clinic-primary/25 font-black scale-105' 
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
                });
                daysGrid.appendChild(cell);
            }
        };

        const setMode = (monthYearMode) => {
            isMonthYearMode = monthYearMode;
            if (isMonthYearMode) {
                if (daysView) daysView.classList.add('hidden');
                if (monthYearView) monthYearView.classList.remove('hidden');
                if (toggleIcon) toggleIcon.classList.add('rotate-180');
                renderMonthsGrid();
            } else {
                if (monthYearView) monthYearView.classList.add('hidden');
                if (daysView) daysView.classList.remove('hidden');
                if (toggleIcon) toggleIcon.classList.remove('rotate-180');
                renderCalendar();
            }
        };

        const toggleMenu = (open) => {
            const shouldOpen = open !== undefined ? open : menu.classList.contains('hidden');
            if (shouldOpen) {
                const genderMenu = document.getElementById('register-gender-menu');
                if (genderMenu) genderMenu.classList.add('hidden');

                menu.classList.remove('hidden');
                if (chevron) chevron.classList.add('rotate-180');
                setMode(false);
                renderCalendar();
            } else {
                menu.classList.add('hidden');
                if (chevron) chevron.classList.remove('rotate-180');
                setMode(false);
            }
        };

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            toggleMenu();
        });

        if (toggleViewBtn) {
            toggleViewBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                setMode(!isMonthYearMode);
            });
        }

        if (prevMonthBtn) {
            prevMonthBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (isMonthYearMode) {
                    viewYear--;
                    renderMonthsGrid();
                } else {
                    viewMonth--;
                    if (viewMonth < 0) {
                        viewMonth = 11;
                        viewYear--;
                    }
                    renderCalendar();
                }
            });
        }

        if (nextMonthBtn) {
            nextMonthBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (isMonthYearMode) {
                    viewYear++;
                    renderMonthsGrid();
                } else {
                    viewMonth++;
                    if (viewMonth > 11) {
                        viewMonth = 0;
                        viewYear++;
                    }
                    renderCalendar();
                }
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
                viewYear = now.getFullYear();
                viewMonth = now.getMonth();
                selectedYear = viewYear;
                selectedMonth = viewMonth;
                selectedDay = now.getDate();
                updateInputAndLabel();
                setMode(false);
                renderCalendar();
            });
        }

        if (confirmBtn) {
            confirmBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                toggleMenu(false);
            });
        }

        menu.addEventListener('click', (e) => {
            e.stopPropagation();
        });

        document.addEventListener('click', () => {
            toggleMenu(false);
        });

        // Initialize label & input
        updateInputAndLabel();
    }

    setupGenderDropdown() {
        const trigger = document.getElementById('register-gender-trigger');
        const menu = document.getElementById('register-gender-menu');
        const input = document.getElementById('register-gender-input');
        const label = document.getElementById('register-gender-label');
        const chevron = document.getElementById('register-gender-chevron');
        const items = document.querySelectorAll('.gender-option-item');

        if (!trigger || !menu) return;

        const toggleMenu = (open) => {
            const shouldOpen = open !== undefined ? open : menu.classList.contains('hidden');
            if (shouldOpen) {
                menu.classList.remove('hidden');
                if (chevron) chevron.classList.add('rotate-180');
            } else {
                menu.classList.add('hidden');
                if (chevron) chevron.classList.remove('rotate-180');
            }
        };

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            toggleMenu();
        });

        items.forEach(item => {
            item.addEventListener('click', (e) => {
                e.stopPropagation();
                const val = item.getAttribute('data-gender-val');
                if (input) input.value = val;
                if (label) label.textContent = val === 'female' ? 'أنثى' : 'ذكر';

                // Update active classes
                items.forEach(i => {
                    const check = i.querySelector('.gender-check-icon');
                    if (i === item) {
                        i.classList.add('bg-clinic-primary-light', 'text-clinic-primary');
                        i.classList.remove('text-clinic-text');
                        if (check) check.classList.remove('opacity-0');
                    } else {
                        i.classList.remove('bg-clinic-primary-light', 'text-clinic-primary');
                        i.classList.add('text-clinic-text');
                        if (check) check.classList.add('opacity-0');
                    }
                });

                toggleMenu(false);
            });
        });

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
        const toggleBtn = document.getElementById('toggle-register-password-btn');
        const passwordInput = document.getElementById('register-password-input');
        const visibilityIcon = document.getElementById('register-password-icon');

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
                if (dragHint) dragHint.textContent = 'اسحب للأسفل للتصغير ⬇️';
            } else {
                termsCard.classList.remove('h-[94%]');
                termsCard.classList.add('h-[65%]');
                if (expandTermsIcon) expandTermsIcon.textContent = 'open_in_full';
                if (dragHint) dragHint.textContent = 'اسحب للأعلى لتوسيع القراءة ⬆️';
            }
        };

        const openModal = () => {
            if (termsContainer && termsCard && termsBackdrop) {
                setExpanded(false); // Start at standard height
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
                termsContainer.classList.add('pointer-events-none');
                termsBackdrop.classList.add('opacity-0');
                termsBackdrop.classList.remove('opacity-100');
                termsCard.classList.add('translate-y-full');
                termsCard.classList.remove('translate-y-0');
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

        // 🔹 Interactive Swipe & Drag Up/Down Gesture Engine
        let startY = 0;
        let currentY = 0;
        let isDragging = false;

        const onTouchStart = (e) => {
            startY = e.touches ? e.touches[0].clientY : e.clientY;
            isDragging = true;
        };

        const onTouchMove = (e) => {
            if (!isDragging) return;
            currentY = e.touches ? e.touches[0].clientY : e.clientY;
        };

        const onTouchEnd = () => {
            if (!isDragging) return;
            isDragging = false;
            const deltaY = currentY - startY;

            // Swipe Up -> Expand
            if (deltaY < -40) {
                setExpanded(true);
            }
            // Swipe Down -> Collapse or Close
            else if (deltaY > 50) {
                if (isExpanded) {
                    setExpanded(false);
                } else {
                    closeModal();
                }
            }
            startY = 0;
            currentY = 0;
        };

        if (dragArea) {
            // Touch gestures
            dragArea.addEventListener('touchstart', onTouchStart, { passive: true });
            dragArea.addEventListener('touchmove', onTouchMove, { passive: true });
            dragArea.addEventListener('touchend', onTouchEnd);

            // Mouse drag gestures (Desktop simulation)
            dragArea.addEventListener('mousedown', onTouchStart);
            window.addEventListener('mousemove', onTouchMove);
            window.addEventListener('mouseup', onTouchEnd);

            // Click handle to toggle
            dragArea.addEventListener('click', (e) => {
                if (e.target.closest('#terms-modal-drag-handle') || e.target === dragArea) {
                    setExpanded(!isExpanded);
                }
            });
        }

        if (acceptTermsBtn) {
            acceptTermsBtn.addEventListener('click', () => {
                if (checkbox) checkbox.checked = true;
                showToast({
                    message: 'تمت الموافقة على الشروط والأحكام الطبية ✅',
                    type: 'success'
                });
                closeModal();
            });
        }
    }

    setupRegisterForm() {
        const form = document.getElementById('register-form');
        const nameInput = document.getElementById('register-name-input');
        const phoneInput = document.getElementById('register-phone-input');
        const birthDateInput = document.getElementById('register-birth-date-input');
        const passwordInput = document.getElementById('register-password-input');
        const passwordConfInput = document.getElementById('register-password-conf-input');
        const termsCheckbox = document.getElementById('terms-checkbox');
        const submitBtn = document.getElementById('register-submit-btn');
        const submitText = document.getElementById('register-submit-text');
        const submitIcon = document.getElementById('register-submit-icon');

        if (form && submitBtn) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();

                if (this.isSubmitting) return;

                const name = nameInput ? nameInput.value.trim() : '';
                const phone = phoneInput ? phoneInput.value.trim().replace(/\s+/g, '') : '';
                const birthDate = birthDateInput ? birthDateInput.value.trim() : '';
                const password = passwordInput ? passwordInput.value : '';
                const passwordConf = passwordConfInput ? passwordConfInput.value : '';
                const isTermsChecked = termsCheckbox ? termsCheckbox.checked : false;

                // Validation
                if (!name || name.length < 3) {
                    showToast({
                        message: 'يرجى إدخال اسم المريض ثلاثياً بشكل صحيح',
                        type: 'warning'
                    });
                    if (nameInput) nameInput.focus();
                    return;
                }

                if (!phone || phone.length < 10) {
                    showToast({
                        message: 'يرجى إدخال رقم هاتف محمول صالح (11 رقم)',
                        type: 'warning'
                    });
                    if (phoneInput) phoneInput.focus();
                    return;
                }

                if (!birthDate) {
                    showToast({
                        message: 'يرجى تحديد تاريخ الميلاد بشكل صحيح',
                        type: 'warning'
                    });
                    if (birthDateInput) birthDateInput.focus();
                    return;
                }

                if (!password || password.length < 6) {
                    showToast({
                        message: 'كلمة المرور يجب أن لا تقل عن 6 أحرف',
                        type: 'warning'
                    });
                    if (passwordInput) passwordInput.focus();
                    return;
                }

                if (password !== passwordConf) {
                    showToast({
                        message: 'كلمة المرور وتأكيدها غير متطابقين',
                        type: 'error'
                    });
                    if (passwordConfInput) passwordConfInput.focus();
                    return;
                }

                if (!isTermsChecked) {
                    showToast({
                        message: 'يرجى الموافقة على الشروط والأحكام الطبية للمتابعة',
                        type: 'error'
                    });
                    return;
                }

                // Loading State
                this.isSubmitting = true;
                submitBtn.disabled = true;
                if (submitText) submitText.textContent = 'جاري إنشاء الملف وإرسال الـ OTP...';
                if (submitIcon) {
                    submitIcon.textContent = 'progress_activity';
                    submitIcon.classList.add('animate-spin');
                }

                showToast({
                    message: 'جاري إنشاء ملفك الطبي وإرسال كود التحقق...',
                    type: 'info'
                });

                setTimeout(() => {
                    showToast({
                        message: 'تم إنشاء الحساب بنجاح! جاري التحقق من الهاتف 📲',
                        type: 'success'
                    });

                    setTimeout(() => {
                        window.location.href = `/mobile/login-otp?phone=${encodeURIComponent(phone)}&flow=register`;
                    }, 500);
                }, 900);
            });
        }
    }
}

// 🚀 Boot Page Controller on DOM Ready
document.addEventListener('DOMContentLoaded', () => {
    const page = new RegisterPage();
    page.init();
});
