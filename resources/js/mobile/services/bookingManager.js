/**
 * ==============================================================================
 * 📅 bookingManager.js — Mobile 3-Step Booking Wizard Engine
 * ==============================================================================
 * Handles:
 * 1. Multi-step navigation (المرحلة 1: الخدمة والفرع -> المرحلة 2: الموعد والتاريخ -> المرحلة 3: مراجعة وتأكيد الحجز).
 * 2. Real-time selection of branches, services, calendar dates, time slots.
 * 3. Step 3 comprehensive pre-confirmation review screen.
 * 4. In-App Validation & Egyptian Phone Verification.
 * 5. Final Confirmation & Digital Boarding Pass Ticket presentation.
 */

import { showToast } from './toastManager.js';
import { api, getAuthToken, getAuthUser, getClinicId } from './apiService.js';

/**
 * Helper to convert localized time string to HH:MM 24-hour format
 * (e.g., "10:30 ص" -> "10:30", "05:30 م" -> "17:30", "17:00:00" -> "17:00")
 */
function parseTimeTo24H(timeStr) {
    if (!timeStr) return '10:00';
    const trimmed = String(timeStr).trim();

    // 1. Matches "09:00:00" or "17:30:00"
    const matchFull = trimmed.match(/^(\d{1,2}):(\d{2}):\d{2}$/);
    if (matchFull) {
        return `${matchFull[1].padStart(2, '0')}:${matchFull[2]}`;
    }

    // 2. Matches "09:30" or "17:30" without Arabic/English markers
    const matchSimple = trimmed.match(/^(\d{1,2}):(\d{2})$/);
    if (matchSimple && !trimmed.includes('ص') && !trimmed.includes('م') && !trimmed.toLowerCase().includes('am') && !trimmed.toLowerCase().includes('pm')) {
        return `${matchSimple[1].padStart(2, '0')}:${matchSimple[2]}`;
    }

    // 3. Matches with AM/PM or Arabic markers (e.g. "10:30 ص" or "04:30 م")
    const match = trimmed.match(/(\d{1,2}):(\d{2})/);
    if (!match) return '10:00';
    let hours = parseInt(match[1], 10);
    const minutes = match[2];
    const isPM = trimmed.includes('م') || trimmed.toLowerCase().includes('pm');
    const isAM = trimmed.includes('ص') || trimmed.toLowerCase().includes('am');

    if (isPM && hours < 12) hours += 12;
    if (isAM && hours === 12) hours = 0;

    return `${String(hours).padStart(2, '0')}:${minutes}`;
}

export function initBookingManager() {
    // Views
    const stepView1 = document.getElementById('step-view-1');
    const stepView2 = document.getElementById('step-view-2');
    const stepView3 = document.getElementById('step-view-3');
    const doctorHeroWrapper = document.getElementById('doctor-hero-wrapper');

    // Step Indicator Elements
    const stepCircle1 = document.getElementById('step-circle-1');
    const stepLabel1 = document.getElementById('step-label-1');
    const stepCircle2 = document.getElementById('step-circle-2');
    const stepLabel2 = document.getElementById('step-label-2');
    const stepCircle3 = document.getElementById('step-circle-3');
    const stepLabel3 = document.getElementById('step-label-3');
    const stepProgressLine = document.getElementById('step-progress-line');
    const stepIndicator1 = document.getElementById('step-indicator-1');
    const stepIndicator2 = document.getElementById('step-indicator-2');
    const stepIndicator3 = document.getElementById('step-indicator-3');

    // Branch elements
    const branchCards = document.querySelectorAll('.booking-branch-card');
    
    // Service elements
    const serviceCards = document.querySelectorAll('.booking-service-card');
    
    // Date elements
    const dateChips = document.querySelectorAll('.booking-date-chip');
    
    // Time elements
    const slotButtons = document.querySelectorAll('.booking-slot-btn');
    
    // Patient Form elements
    const patientNameInput = document.getElementById('booking-patient-name');
    const patientPhoneInput = document.getElementById('booking-patient-phone');
    const patientNotesInput = document.getElementById('booking-notes');
    
    // Summary Bar elements
    const summaryPriceEl = document.getElementById('summary-price-value');
    const confirmBtn = document.getElementById('confirm-booking-btn');
    const confirmBtnText = document.getElementById('confirm-booking-btn-text');
    const confirmBtnIcon = document.getElementById('confirm-booking-icon');
    
    // Step 3 Review Elements
    const reviewBranchNameEl = document.getElementById('review-branch-name');
    const reviewBranchAddressEl = document.getElementById('review-branch-address');
    const reviewServiceTitleEl = document.getElementById('review-service-title');
    const reviewDateEl = document.getElementById('review-date');
    const reviewTimeEl = document.getElementById('review-time');
    const reviewPatientNameEl = document.getElementById('review-patient-name');
    const reviewPatientPhoneEl = document.getElementById('review-patient-phone');
    const reviewPriceValueEl = document.getElementById('review-price-value');
    const editBookingDetailsBtn = document.getElementById('edit-booking-details-btn');

    // Confirmation Modal elements
    const successModal = document.getElementById('booking-success-modal');
    const successBackdrop = document.getElementById('booking-success-backdrop');
    const successSheet = document.getElementById('booking-success-sheet');
    const confirmedCodeEl = document.getElementById('confirmed-booking-code');
    const confirmedBranchNameEl = document.getElementById('confirmed-branch-name');
    const confirmedBranchAddressEl = document.getElementById('confirmed-branch-address');
    const confirmedDateEl = document.getElementById('confirmed-date');
    const confirmedTimeEl = document.getElementById('confirmed-time');
    const confirmedServiceTitleEl = document.getElementById('confirmed-service-title');
    const confirmedServicePriceEl = document.getElementById('confirmed-service-price');

    // Header Back Link
    const headerBackBtn = document.querySelector('header a[title="الرجوع"]');

    if (!confirmBtn) return;

    // --- State Initialization ---
    let currentStep = 1;

    let state = {
        branchId: 'smouha',
        branchName: 'فرع سموحة',
        branchAddress: 'شارع فوزي معاذ، سموحة، الإسكندرية',
        
        serviceId: 'clinical-checkup',
        serviceTitle: 'كشف عيادة واستشارة أولى',
        servicePrice: 450,
        servicePriceFormatted: '450 ج.م',

        date: '2026-10-20',
        dateDayName: 'الإثنين',
        dateDayNumber: '20',
        
        slotId: '10:30 ص',
        time: '10:30 ص',
        
        patientName: '',
        patientPhone: '',
        notes: '',

        isSubmitting: false
    };

    // --- Initial Selection from DOM ---
    const initialBranch = document.querySelector('.booking-branch-card[aria-checked="true"]');
    if (initialBranch) {
        state.branchId = initialBranch.dataset.branchId || state.branchId;
        state.branchName = initialBranch.dataset.branchName || state.branchName;
        state.branchAddress = initialBranch.dataset.branchAddress || state.branchAddress;
    }

    const initialDate = document.querySelector('.booking-date-chip[class*="from-clinic-primary"]');
    if (initialDate && initialDate.dataset.date) {
        state.date = initialDate.dataset.date;
        state.dateDayName = initialDate.dataset.dayName || state.dateDayName;
        state.dateDayNumber = initialDate.dataset.dayNumber || state.dateDayNumber;
    }

    const initialSlot = document.querySelector('.booking-slot-btn[class*="from-clinic-primary"]');
    if (initialSlot) {
        state.slotId = initialSlot.dataset.slotId || state.slotId;
        state.time = initialSlot.dataset.time || state.time;
    }

    // Auto-fill authenticated patient info if available
    const authUser = getAuthUser();
    if (authUser) {
        if (patientNameInput && !patientNameInput.value) {
            patientNameInput.value = authUser.name || '';
            state.patientName = authUser.name || '';
        }
        if (patientPhoneInput && !patientPhoneInput.value) {
            patientPhoneInput.value = authUser.phone || '';
            state.patientPhone = authUser.phone || '';
        }
    }

    // --- Wizard UI Step Updater ---
    function updateStepUI(targetStep) {
        currentStep = targetStep;

        // 1. Toggle Step Containers
        if (stepView1) stepView1.classList.toggle('hidden', currentStep !== 1);
        if (stepView2) stepView2.classList.toggle('hidden', currentStep !== 2);
        if (stepView3) stepView3.classList.toggle('hidden', currentStep !== 3);

        // 2. Manage Doctor Hero visibility
        if (doctorHeroWrapper) {
            doctorHeroWrapper.style.display = currentStep === 3 ? 'none' : 'block';
        }

        // 3. Update Step Progress Indicator
        // --- Continuous Track Line Fill ---
        if (stepProgressLine) {
            if (currentStep === 1) {
                stepProgressLine.style.width = '0%';
            } else if (currentStep === 2) {
                stepProgressLine.style.width = '50%';
            } else if (currentStep === 3) {
                stepProgressLine.style.width = '100%';
            }
        }

        // --- Step 1 Indicator ---
        if (stepCircle1) {
            if (currentStep === 1) {
                stepCircle1.className = 'w-8 h-8 rounded-full bg-gradient-to-r from-clinic-primary to-clinic-primary-hover text-white font-black text-xs flex items-center justify-center shadow-xs border-2 border-clinic-primary ring-4 ring-clinic-primary/15 transition-all';
                stepCircle1.innerHTML = '<span>1</span>';
                if (stepLabel1) stepLabel1.className = 'text-[10px] font-black text-clinic-primary transition-colors';
            } else {
                stepCircle1.className = 'w-8 h-8 rounded-full bg-clinic-primary text-white font-bold text-xs flex items-center justify-center shadow-xs transition-all';
                stepCircle1.innerHTML = '<span class="material-symbols-outlined text-[16px] font-black">check</span>';
                if (stepLabel1) stepLabel1.className = 'text-[10px] font-bold text-clinic-text transition-colors';
            }
        }

        // --- Step 2 Indicator ---
        if (stepCircle2) {
            if (currentStep === 2) {
                stepCircle2.className = 'w-8 h-8 rounded-full bg-gradient-to-r from-clinic-primary to-clinic-primary-hover text-white font-black text-xs flex items-center justify-center shadow-xs border-2 border-clinic-primary ring-4 ring-clinic-primary/15 transition-all';
                stepCircle2.innerHTML = '<span>2</span>';
                if (stepLabel2) stepLabel2.className = 'text-[10px] font-black text-clinic-primary transition-colors';
            } else if (currentStep > 2) {
                stepCircle2.className = 'w-8 h-8 rounded-full bg-clinic-primary text-white font-bold text-xs flex items-center justify-center shadow-xs transition-all';
                stepCircle2.innerHTML = '<span class="material-symbols-outlined text-[16px] font-black">check</span>';
                if (stepLabel2) stepLabel2.className = 'text-[10px] font-bold text-clinic-text transition-colors';
            } else {
                stepCircle2.className = 'w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted font-bold text-xs flex items-center justify-center border-2 border-clinic-border transition-all shadow-2xs';
                stepCircle2.innerHTML = '<span>2</span>';
                if (stepLabel2) stepLabel2.className = 'text-[10px] font-bold text-clinic-muted transition-colors';
            }
        }

        // --- Step 3 Indicator ---
        if (stepCircle3) {
            if (currentStep === 3) {
                stepCircle3.className = 'w-8 h-8 rounded-full bg-gradient-to-r from-clinic-primary to-clinic-primary-hover text-white font-black text-xs flex items-center justify-center shadow-xs border-2 border-clinic-primary ring-4 ring-clinic-primary/15 transition-all';
                stepCircle3.innerHTML = '<span>3</span>';
                if (stepLabel3) stepLabel3.className = 'text-[10px] font-black text-clinic-primary transition-colors';
            } else {
                stepCircle3.className = 'w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted font-bold text-xs flex items-center justify-center border-2 border-clinic-border transition-all shadow-2xs';
                stepCircle3.innerHTML = '<span>3</span>';
                if (stepLabel3) stepLabel3.className = 'text-[10px] font-bold text-clinic-muted transition-colors';
            }
        }

        // 4. Update Summary Bar CTA
        if (currentStep === 1) {
            if (confirmBtnText) confirmBtnText.textContent = 'المتابعة لاختيار الموعد';
            if (confirmBtnIcon) confirmBtnIcon.textContent = 'arrow_back';
        } else if (currentStep === 2) {
            if (confirmBtnText) confirmBtnText.textContent = 'مراجعة وتأكيد الحجز';
            if (confirmBtnIcon) confirmBtnIcon.textContent = 'arrow_back';
        } else if (currentStep === 3) {
            if (confirmBtnText) confirmBtnText.textContent = 'تأكيد حجز الموعد الآن';
            if (confirmBtnIcon) confirmBtnIcon.textContent = 'verified';
            populateReviewCard();
        }

        // Scroll to top of viewport on step transition
        const scrollContainer = document.querySelector('main');
        if (scrollContainer) scrollContainer.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // --- Populate Step 3 Review Card ---
    function populateReviewCard() {
        if (reviewBranchNameEl) reviewBranchNameEl.textContent = state.branchName;
        if (reviewBranchAddressEl) reviewBranchAddressEl.textContent = state.branchAddress;
        if (reviewServiceTitleEl) reviewServiceTitleEl.textContent = state.serviceTitle;
        if (reviewDateEl) reviewDateEl.textContent = `${state.dateDayName} ${state.dateDayNumber} أكتوبر`;
        if (reviewTimeEl) reviewTimeEl.textContent = state.time;
        if (reviewPatientNameEl) reviewPatientNameEl.textContent = state.patientName || 'المريض (حساب مباشر)';
        if (reviewPatientPhoneEl) reviewPatientPhoneEl.textContent = state.patientPhone || '01012345678';
        if (reviewPriceValueEl) reviewPriceValueEl.textContent = state.servicePriceFormatted;
        if (summaryPriceEl) summaryPriceEl.textContent = String(state.servicePrice);
    }

    // --- 1. Branch Selection Handler ---
    function handleBranchSelect(card) {
        if (!card) return;
        const allBranches = document.querySelectorAll('.booking-branch-card');
        allBranches.forEach((c) => {
            c.setAttribute('aria-checked', 'false');
            c.className = 'booking-branch-card relative bg-clinic-card border-2 border-clinic-border hover:border-clinic-primary/40 rounded-2xl p-3.5 transition-all duration-200 cursor-pointer select-none active:scale-[0.98] group';
            const check = c.querySelector('.branch-radio-check');
            if (check) {
                check.className = 'branch-radio-check w-6 h-6 rounded-full border-2 border-clinic-subtle/40 bg-clinic-bg-subtle text-transparent flex items-center justify-center shrink-0 transition-all';
            }
            const badge = c.querySelector('.branch-city-badge');
            if (badge) {
                badge.className = 'branch-city-badge text-[9px] font-black px-2.5 py-0.5 rounded-full bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20 transition-all flex items-center gap-1.5';
                const dot = badge.querySelector('.branch-city-dot');
                if (dot) dot.className = 'branch-city-dot w-1.5 h-1.5 rounded-full bg-clinic-primary';
            }
        });

        card.setAttribute('aria-checked', 'true');
        card.className = 'booking-branch-card relative bg-clinic-card border-2 border-clinic-primary bg-clinic-primary-soft/10 shadow-xs clinic-glow-primary ring-2 ring-clinic-primary/30 rounded-2xl p-3.5 transition-all duration-200 cursor-pointer select-none active:scale-[0.98] group';
        const activeCheck = card.querySelector('.branch-radio-check');
        if (activeCheck) {
            activeCheck.className = 'branch-radio-check w-6 h-6 rounded-full border-2 border-clinic-primary bg-clinic-primary text-white shadow-xs flex items-center justify-center shrink-0 transition-all';
        }
        const activeBadge = card.querySelector('.branch-city-badge');
        if (activeBadge) {
            activeBadge.className = 'branch-city-badge text-[9px] font-black px-2.5 py-0.5 rounded-full bg-clinic-primary text-white transition-all flex items-center gap-1.5';
            const dot = activeBadge.querySelector('.branch-city-dot');
            if (dot) dot.className = 'branch-city-dot w-1.5 h-1.5 rounded-full bg-white';
        }

        state.branchId = card.dataset.branchId || '';
        state.branchName = card.dataset.branchName || '';
        state.branchAddress = card.dataset.branchAddress || '';
        if (reviewBranchNameEl) reviewBranchNameEl.textContent = state.branchName;
        if (reviewBranchAddressEl) reviewBranchAddressEl.textContent = state.branchAddress;
    }

    branchCards.forEach((card) => {
        card.addEventListener('click', () => handleBranchSelect(card));
    });

    // --- 2. Service Selection Handler ---
    function handleServiceSelect(card) {
        if (!card) return;
        const allServices = document.querySelectorAll('.booking-service-card');
        allServices.forEach((c) => {
            c.setAttribute('aria-checked', 'false');
            c.className = 'booking-service-card relative bg-clinic-card border-2 border-clinic-border hover:border-clinic-primary/40 rounded-2xl p-3.5 transition-all duration-200 cursor-pointer select-none active:scale-[0.98] group';
            const check = c.querySelector('.service-radio-check');
            if (check) {
                check.className = 'service-radio-check w-6 h-6 rounded-full border-2 border-clinic-subtle/40 bg-clinic-bg-subtle text-transparent flex items-center justify-center shrink-0 transition-all mt-0.5';
            }
        });

        card.setAttribute('aria-checked', 'true');
        card.className = 'booking-service-card relative bg-clinic-card border-2 border-clinic-primary bg-clinic-primary-soft/10 shadow-xs clinic-glow-primary ring-2 ring-clinic-primary/30 rounded-2xl p-3.5 transition-all duration-200 cursor-pointer select-none active:scale-[0.98] group';
        const activeCheck = card.querySelector('.service-radio-check');
        if (activeCheck) {
            activeCheck.className = 'service-radio-check w-6 h-6 rounded-full border-2 border-clinic-primary bg-clinic-primary text-white shadow-xs flex items-center justify-center shrink-0 transition-all mt-0.5';
        }

        state.serviceId = card.dataset.serviceId || '';
        state.serviceTitle = card.dataset.serviceTitle || '';
        state.servicePrice = parseInt(card.dataset.servicePrice, 10) || 450;
        state.servicePriceFormatted = card.dataset.servicePriceFormatted || '450 ج.م';

        const summaryPrice = document.getElementById('summary-price-value');
        if (summaryPrice) summaryPrice.textContent = String(state.servicePrice);
        if (reviewPriceValueEl) reviewPriceValueEl.textContent = state.servicePriceFormatted;
        if (reviewServiceTitleEl) reviewServiceTitleEl.textContent = state.serviceTitle;
    }

    serviceCards.forEach((card) => {
        card.addEventListener('click', () => handleServiceSelect(card));
    });

    // Delegated click listener on wizard wrapper to catch any clicks dynamically
    const wizardWrapper = document.getElementById('booking-wizard-wrapper') || document.body;
    wizardWrapper.addEventListener('click', (e) => {
        const serviceCard = e.target.closest('.booking-service-card');
        if (serviceCard) {
            handleServiceSelect(serviceCard);
            return;
        }

        const branchCard = e.target.closest('.booking-branch-card');
        if (branchCard) {
            handleBranchSelect(branchCard);
            return;
        }
    });

    // --- 3. Date Selection Handler ---
    dateChips.forEach((chip) => {
        chip.addEventListener('click', () => {
            if (chip.disabled) return;

            dateChips.forEach((c) => {
                c.className = 'booking-date-chip flex-shrink-0 w-16 py-3 rounded-2xl flex flex-col items-center justify-center gap-1 transition-all duration-200 cursor-pointer border active:scale-95 bg-clinic-card border-clinic-border hover:border-clinic-primary/50 text-clinic-text hover:bg-clinic-bg-subtle/60 shadow-2xs';
                const label = c.querySelector('.chip-day-label');
                const num = c.querySelector('.chip-day-number');
                const dot = c.querySelector('.chip-dot');
                if (label) label.className = 'chip-day-label text-[10px] font-bold text-clinic-muted';
                if (num) num.className = 'chip-day-number text-base font-black text-clinic-text font-mono';
                if (dot) dot.className = 'chip-dot w-1.5 h-1.5 mt-0.5';
            });

            chip.className = 'booking-date-chip flex-shrink-0 w-16 py-3 rounded-2xl flex flex-col items-center justify-center gap-1 transition-all duration-200 cursor-pointer border active:scale-95 bg-gradient-to-b from-clinic-primary to-clinic-primary-hover text-white border-clinic-primary shadow-xs font-bold';
            
            const activeLabel = chip.querySelector('.chip-day-label');
            const activeNum = chip.querySelector('.chip-day-number');
            const activeDot = chip.querySelector('.chip-dot');
            if (activeLabel) activeLabel.className = 'chip-day-label text-[10px] font-bold text-white/90';
            if (activeNum) activeNum.className = 'chip-day-number text-base font-black text-white font-mono';
            if (activeDot) activeDot.className = 'chip-dot w-1.5 h-1.5 rounded-full bg-white mt-0.5';

            state.date = chip.dataset.date || '';
            state.dateDayName = chip.dataset.dayName || '';
            state.dateDayNumber = chip.dataset.dayNumber || '';
        });
    });

    // --- 4. Time Slot Selection Handler ---
    slotButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (btn.disabled) return;

            slotButtons.forEach((b) => {
                b.className = 'booking-slot-btn py-2.5 px-3 rounded-2xl text-xs font-black transition-all duration-200 flex items-center justify-center gap-1.5 border active:scale-95 bg-clinic-card border-clinic-border text-clinic-text hover:border-clinic-primary/40 hover:bg-clinic-bg-subtle/60 shadow-2xs cursor-pointer';
                const icon = b.querySelector('.material-symbols-outlined');
                if (icon) {
                    icon.classList.remove('text-white');
                    icon.classList.add('text-clinic-muted');
                }
            });

            btn.className = 'booking-slot-btn py-2.5 px-3 rounded-2xl text-xs font-black transition-all duration-200 flex items-center justify-center gap-1.5 border active:scale-95 bg-gradient-to-r from-clinic-primary to-clinic-primary-hover text-white border-clinic-primary shadow-xs';
            const activeIcon = btn.querySelector('.material-symbols-outlined');
            if (activeIcon) {
                activeIcon.classList.remove('text-clinic-muted');
                activeIcon.classList.add('text-white');
            }

            state.slotId = btn.dataset.slotId || '';
            state.time = btn.dataset.time || '';
        });
    });

    // --- 5. Step Indicator Clicks ---
    if (stepIndicator1) {
        stepIndicator1.addEventListener('click', () => {
            updateStepUI(1);
        });
    }
    if (stepIndicator2) {
        stepIndicator2.addEventListener('click', () => {
            updateStepUI(2);
        });
    }
    if (stepIndicator3) {
        stepIndicator3.addEventListener('click', () => {
            if (currentStep >= 2) updateStepUI(3);
        });
    }
    if (editBookingDetailsBtn) {
        editBookingDetailsBtn.addEventListener('click', () => {
            updateStepUI(1);
        });
    }

    // --- 6. Confirm Booking CTA (Step Transition Handler) ---
    confirmBtn.addEventListener('click', () => {
        if (state.isSubmitting) return;

        if (currentStep === 1) {
            // Validate Step 1
            if (!state.branchId || !state.serviceId) {
                showToast('يرجى اختيار الفرع ونوع الكشف للمتابعة', 'warning');
                return;
            }
            updateStepUI(2);
        } else if (currentStep === 2) {
            // Validate Step 2
            if (patientNameInput && !patientNameInput.value.trim()) {
                patientNameInput.focus();
                showToast('يرجى إدخال اسم المريض ثلاثياً', 'warning');
                return;
            }
            if (patientPhoneInput) {
                const phoneVal = patientPhoneInput.value.trim();
                const egPhoneRegex = /^01[0125][0-9]{8}$/;
                if (!phoneVal || !egPhoneRegex.test(phoneVal)) {
                    patientPhoneInput.focus();
                    showToast('يرجى إدخال رقم هاتف مصري صحيح (11 رقم يبدأ بـ 01)', 'warning');
                    return;
                }
            }

            // Save Inputs
            state.patientName = patientNameInput ? patientNameInput.value.trim() : '';
            state.patientPhone = patientPhoneInput ? patientPhoneInput.value.trim() : '';
            state.notes = patientNotesInput ? patientNotesInput.value.trim() : '';

            updateStepUI(3);
        } else if (currentStep === 3) {
            // Final Submission via Live Backend API
            state.isSubmitting = true;
            confirmBtn.disabled = true;
            const originalHtml = confirmBtn.innerHTML;

            confirmBtn.innerHTML = `
                <span class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                <span>جاري تأكيد حجز الموعد...</span>
            `;

            // Resolve numeric branch ID to send
            let branchIdToSend = parseInt(state.branchId, 10);
            if (isNaN(branchIdToSend) || branchIdToSend <= 0) {
                branchIdToSend = 1;
            }

            const payload = {
                branch_id: branchIdToSend,
                appointment_date: state.date || new Date().toISOString().split('T')[0],
                start_time: parseTimeTo24H(state.time || state.slotId),
                service_id: state.serviceId || 'clinical-checkup',
                patient_name: state.patientName || (authUser?.name ?? 'مريض العيادة'),
                patient_phone: state.patientPhone || (authUser?.phone ?? '01000000000'),
                notes: state.notes || null,
            };

            api.post('/v1/appointments', payload)
                .then((res) => {
                    const bookingCode = res?.booking_code || res?.data?.booking_code || 'APT-2026-0001';
                    const appointmentId = res?.data?.id || '';

                    // Cache in sessionStorage for fast client-side ticket access
                    try {
                        sessionStorage.setItem('last_booked_appointment', JSON.stringify({
                            booking_code: bookingCode,
                            appointment_id: appointmentId,
                            branch_name: state.branchName,
                            branch_address: state.branchAddress,
                            date: state.date,
                            date_formatted: `${state.dateDayName} ${state.dateDayNumber}`,
                            time: state.time,
                            service_title: state.serviceTitle,
                            service_price: state.servicePriceFormatted,
                            patient_name: state.patientName,
                            patient_phone: state.patientPhone,
                        }));
                    } catch (e) {
                        console.warn('Could not cache booked appointment to sessionStorage', e);
                    }

                    // Populate Confirmation Sheet if modal elements exist
                    if (confirmedCodeEl) confirmedCodeEl.textContent = bookingCode;
                    if (confirmedBranchNameEl) confirmedBranchNameEl.textContent = state.branchName;
                    if (confirmedBranchAddressEl) confirmedBranchAddressEl.textContent = state.branchAddress;
                    if (confirmedDateEl) confirmedDateEl.textContent = `${state.dateDayName} ${state.dateDayNumber} أكتوبر`;
                    if (confirmedTimeEl) confirmedTimeEl.textContent = state.time;
                    if (confirmedServiceTitleEl) confirmedServiceTitleEl.textContent = state.serviceTitle;
                    if (confirmedServicePriceEl) confirmedServicePriceEl.textContent = state.servicePriceFormatted;

                    showToast('تم تأكيد حجز الموعد بنجاح دون أي تعارض!', 'success');

                    // Auto-redirect to 09_BookingSuccessScreen with appointment query parameters
                    setTimeout(() => {
                        window.location.href = `/mobile/booking/success?booking_code=${encodeURIComponent(bookingCode)}&appointment_id=${encodeURIComponent(appointmentId)}`;
                    }, 500);
                })
                .catch((error) => {
                    console.error('Booking submission error:', error);
                    state.isSubmitting = false;
                    confirmBtn.disabled = false;
                    confirmBtn.innerHTML = originalHtml;

                    const message = error?.message || 'عذراً، حدث خطأ أثناء تأكيد الحجز. يرجى اختيار موعد آخر أو التحقق من البيانات.';
                    showToast(message, 'error');
                });
        }
    });

    // --- Header Back Button Handler ---
    if (headerBackBtn) {
        headerBackBtn.addEventListener('click', (e) => {
            if (currentStep > 1) {
                e.preventDefault();
                updateStepUI(currentStep - 1);
            }
        });
    }

    // Modal Close
    if (successBackdrop) {
        successBackdrop.addEventListener('click', () => {
            if (successSheet) {
                successSheet.classList.remove('translate-y-0');
                successSheet.classList.add('translate-y-full');
            }
            setTimeout(() => {
                if (successModal) {
                    successModal.classList.remove('opacity-100', 'pointer-events-auto');
                    successModal.classList.add('opacity-0', 'pointer-events-none');
                }
            }, 300);
        });
    }
}
