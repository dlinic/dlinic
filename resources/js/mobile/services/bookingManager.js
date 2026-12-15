/**
 * ==============================================================================
 * 🌟 bookingManager.js — Mobile Booking Wizard Controller
 * Multi-Step Booking Engine with dynamic Branch/Service auto-detection,
 * configurable Time Slot / FIFO mode, Egyptian Mobile validation, and Live Backend Sync.
 * ==============================================================================
 */

import { api, getAuthUser } from './apiService.js';
import { showToast } from './toastManager.js';
import { t, getLocale } from './i18n.js';

function parseTimeTo24H(timeStr) {
    if (!timeStr) return '10:00';
    const trimmed = String(timeStr).trim();
    if (/^\d{2}:\d{2}(:\d{2})?$/.test(trimmed)) {
        return trimmed.substring(0, 5);
    }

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

function getLocalizedMonthName(dateStr) {
    if (!dateStr) return '';
    try {
        const parts = String(dateStr).split('-');
        if (parts.length >= 2) {
            const monthIdx = parseInt(parts[1], 10) - 1;
            if (monthIdx >= 0 && monthIdx < 12) {
                return t(`js.booking.months.${monthIdx + 1}`, new Intl.DateTimeFormat(getLocale() === 'ar' ? 'ar-EG' : 'en-US', { month: 'long' }).format(new Date(2026, monthIdx, 1)));
            }
        }
        const d = new Date(dateStr);
        if (!isNaN(d.getTime())) {
            const monthIdx = d.getMonth();
            return t(`js.booking.months.${monthIdx + 1}`, new Intl.DateTimeFormat(getLocale() === 'ar' ? 'ar-EG' : 'en-US', { month: 'long' }).format(d));
        }
    } catch (_) {}
    return '';
}

function formatBookingDate(dayName, dayNumber, dateStr) {
    const month = getLocalizedMonthName(dateStr);
    const parts = [dayName, dayNumber, month].filter(Boolean);
    return parts.join(' ');
}

export function initBookingManager() {
    const wizardWrapper = document.getElementById('booking-wizard-wrapper');
    if (!wizardWrapper) return;
    if (wizardWrapper.dataset.initialized === 'true') {
        return;
    }
    wizardWrapper.dataset.initialized = 'true';

    // Views
    const stepView1 = document.getElementById('step-view-1');
    const stepView2 = document.getElementById('step-view-2');
    const stepView3 = document.getElementById('step-view-3');
    const doctorHeroWrapper = document.getElementById('doctor-hero-wrapper');

    // Dynamic Step Mode (3-Step vs 2-Step if branch/service are single/auto-selected)
    const hasStep1 = wizardWrapper.dataset.hasStep1 !== 'false' && !!stepView1;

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
    
    // Time slot container
    const timeSlotsContainer = document.getElementById('time-slots-container');

    // Patient Form elements
    const patientNameInput = document.getElementById('booking-patient-name');
    const patientPhoneInput = document.getElementById('booking-patient-phone');
    const patientNotesInput = document.getElementById('booking-notes');
    
    // Summary Bar elements
    const summaryPriceEl = document.getElementById('summary-price-value');
    const confirmBtn = document.getElementById('confirm-booking-btn');
    const confirmBtnText = document.getElementById('confirm-booking-btn-text');
    
    // Step 3 Review Elements
    const reviewBranchNameEl = document.getElementById('review-branch-name');
    const reviewBranchAddressEl = document.getElementById('review-branch-address');
    const reviewServiceTitleEl = document.getElementById('review-service-title');
    const reviewServiceDescEl = document.getElementById('review-service-desc');
    const reviewDateEl = document.getElementById('review-date');
    const reviewTimeEl = document.getElementById('review-time');
    const reviewPatientNameEl = document.getElementById('review-patient-name');
    const reviewPatientPhoneEl = document.getElementById('review-patient-phone');
    const reviewPriceValueEl = document.getElementById('review-price-value');
    const editBookingDetailsBtn = document.getElementById('edit-booking-details-btn');

    // Step 3 Confirmation Sheet Elements
    const successBackdrop = document.getElementById('booking-success-modal');
    const successCloseBtn = document.getElementById('booking-success-close');
    const confirmedCodeEl = document.getElementById('confirmed-booking-code');
    const confirmedBranchNameEl = document.getElementById('confirmed-branch-name');
    const confirmedBranchAddressEl = document.getElementById('confirmed-branch-address');
    const confirmedDateEl = document.getElementById('confirmed-date');
    const confirmedTimeEl = document.getElementById('confirmed-time');
    const confirmedServiceTitleEl = document.getElementById('confirmed-service-title');
    const confirmedServicePriceEl = document.getElementById('confirmed-service-price');

    // Header Back Link
    const headerBackBtn = document.getElementById('header-back-btn')
        || document.querySelector('[data-header-back]')
        || document.querySelector('header a[title="Back"], header a[title="الرجوع"]');

    // --- State Initialization ---
    let currentStep = hasStep1 ? 1 : 2;

    let state = {
        shiftStart: '', // capacity mode: start time of the picked shift
        branchId: '',
        branchName: '',
        branchAddress: '',
        
        serviceId: '',
        serviceTitle: '',
        serviceDescription: '',
        servicePrice: 0,
        followupFee: null,
        servicePriceFormatted: '--',

        date: '',
        dateDayName: '',
        dateDayNumber: '',
        
        slotId: '',
        time: '',
        
        patientName: '',
        patientPhone: '',
        notes: '',
        consultationType: wizardWrapper.dataset.visitType || 'in_clinic',

        isSubmitting: false
    };

    // --- 1. Auto-Detect Single Branch if branch section is omitted ---
    const autoBranch = document.getElementById('selected-branch-auto');
    if (autoBranch) {
        state.branchId = autoBranch.dataset.branchId || '';
        state.branchName = autoBranch.dataset.branchName || '';
        state.branchAddress = autoBranch.dataset.branchAddress || '';
    } else {
        const initialBranch = document.querySelector('.booking-branch-card[aria-checked="true"]') ||
                              document.querySelector('.booking-branch-card');
        if (initialBranch) {
            state.branchId = initialBranch.dataset.branchId || '';
            state.branchName = initialBranch.dataset.branchName || '';
            state.branchAddress = initialBranch.dataset.branchAddress || '';
            initialBranch.setAttribute('aria-checked', 'true');
        }
    }

    // --- 2. Auto-Detect Single Service if service section is omitted ---
    const currencyLabel = t('js.booking.currency_egp', 'EGP');
    const fifoLabel = t('js.booking.fifo_label', 'First-Come, First-Served');
    const patientFallbackLabel = t('js.booking.patient_fallback', 'Patient');

    const autoService = document.getElementById('selected-service-auto');
    if (autoService) {
        state.serviceId = autoService.dataset.serviceId || '';
        state.serviceTitle = autoService.dataset.serviceTitle || '';
        state.serviceDescription = autoService.dataset.serviceDescription || '';
        state.servicePrice = parseInt(autoService.dataset.servicePrice, 10) || 0;
        state.servicePriceFormatted = autoService.dataset.servicePriceFormatted || `0 ${currencyLabel}`;
        if (summaryPriceEl) summaryPriceEl.textContent = String(effectivePrice());
    } else {
        const initialService = document.querySelector('.booking-service-card[aria-checked="true"]') ||
                               document.querySelector('.booking-service-card');
        if (initialService) {
            state.serviceId = initialService.dataset.serviceId || '';
            state.serviceTitle = initialService.dataset.serviceTitle || '';
            state.serviceDescription = initialService.dataset.serviceDescription || '';
            state.servicePrice = parseInt(initialService.dataset.servicePrice, 10) || 0;
            state.servicePriceFormatted = initialService.dataset.servicePriceFormatted || `0 ${currencyLabel}`;
            initialService.setAttribute('aria-checked', 'true');
            if (summaryPriceEl) summaryPriceEl.textContent = String(effectivePrice());
        } else {
            if (summaryPriceEl) summaryPriceEl.textContent = '--';
        }
    }

    // The day shown on opening came with the page: take its follow-up fee from the page too.
    const initialFollowupFeeEl = document.getElementById('booking-initial-followup-fee');
    if (initialFollowupFeeEl && initialFollowupFeeEl.dataset.fee !== '') {
        const fee = Number(initialFollowupFeeEl.dataset.fee);
        if (Number.isFinite(fee)) applyFollowupFee(fee);
    }

    // --- 3. Initial Date Selection ---
    const initialDate = document.querySelector('.booking-date-chip[class*="from-clinic-primary"]') ||
                        document.querySelector('.booking-date-chip:not([disabled])');
    if (initialDate && initialDate.dataset.date) {
        state.date = initialDate.dataset.date;
        state.dateDayName = initialDate.dataset.dayName || '';
        state.dateDayNumber = initialDate.dataset.dayNumber || '';
    }

    // --- 4. Initial Slot / FIFO Mode ---
    const isInitialTimeSlotEnabled = timeSlotsContainer ? (timeSlotsContainer.dataset.isTimeSlotEnabled !== 'false') : true;
    if (!isInitialTimeSlotEnabled) {
        // Capacity mode: load the day's shifts (with places left) so the patient can pick one.
        state.time = '';
        state.slotId = '';
        setTimeout(() => fetchSlotsForDate(state.date, state.branchId), 0);
    } else {
        const initialSelectedSlot = document.querySelector('.booking-slot-btn[class*="from-clinic-primary"]') ||
                                    document.querySelector('.booking-slot-btn[aria-checked="true"]');
        if (initialSelectedSlot) {
            state.slotId = initialSelectedSlot.dataset.slotId || '';
            state.time = initialSelectedSlot.dataset.time || '';
        } else {
            state.slotId = '';
            state.time = '';
        }
    }

    // Auto-fill authenticated patient info if available
    const authUser = getAuthUser();
    if (patientNameInput) {
        if (!patientNameInput.value && authUser?.name) {
            patientNameInput.value = authUser.name;
        }
        state.patientName = patientNameInput.value.trim();
        patientNameInput.addEventListener('input', (e) => {
            state.patientName = e.target.value.trim();
            if (reviewPatientNameEl) reviewPatientNameEl.textContent = state.patientName || patientFallbackLabel;
        });
    }
    if (patientPhoneInput) {
        if (!patientPhoneInput.value && authUser?.phone) {
            patientPhoneInput.value = authUser.phone;
        }
        state.patientPhone = patientPhoneInput.value.trim();
        patientPhoneInput.addEventListener('input', (e) => {
            state.patientPhone = e.target.value.trim();
            if (reviewPatientPhoneEl) reviewPatientPhoneEl.textContent = state.patientPhone || '';
        });
    }
    // "Book for": the account itself or a family member (their own file; in-clinic visits only).
    state.familyLinkId = '';
    const bookingForWrapper = document.getElementById('booking-for-wrapper');
    const selectBookingFor = (chip) => {
        if (!bookingForWrapper || !chip) return;
        const linkId = chip.dataset.bookingFor || '';
        state.familyLinkId = linkId;
        bookingForWrapper.querySelectorAll('.booking-for-chip').forEach((c) => {
            const on = c === chip;
            c.setAttribute('aria-checked', on ? 'true' : 'false');
            c.classList.toggle('bg-clinic-primary', on);
            c.classList.toggle('text-white', on);
            c.classList.toggle('border-clinic-primary', on);
            c.classList.toggle('font-black', on);
            c.classList.toggle('bg-clinic-bg-subtle', !on);
            c.classList.toggle('text-clinic-text', !on);
            c.classList.toggle('border-clinic-border', !on);
        });
        const name = linkId ? (chip.dataset.name || '') : (bookingForWrapper.dataset.selfName || '');
        // A member without a phone of their own: the clinic calls the account holder.
        const phone = linkId ? (chip.dataset.phone || bookingForWrapper.dataset.selfPhone || '') : (bookingForWrapper.dataset.selfPhone || '');
        if (patientNameInput) {
            patientNameInput.value = name;
            patientNameInput.readOnly = !!linkId;
            patientNameInput.dispatchEvent(new Event('input'));
        }
        if (patientPhoneInput) {
            patientPhoneInput.value = phone;
            patientPhoneInput.dispatchEvent(new Event('input'));
        }
        document.getElementById('booking-for-note')?.classList.toggle('hidden', !linkId);
    };
    if (bookingForWrapper) {
        bookingForWrapper.querySelectorAll('.booking-for-chip').forEach((chip) => {
            chip.addEventListener('click', () => { if (!chip.disabled) selectBookingFor(chip); });
        });
    }

    if (patientNotesInput) {
        state.notes = patientNotesInput.value.trim();
        patientNotesInput.addEventListener('input', (e) => {
            state.notes = e.target.value.trim();
        });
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
        if (hasStep1) {
            // 3-Step Flow
            if (stepProgressLine) {
                if (currentStep === 1) stepProgressLine.style.width = '0%';
                else if (currentStep === 2) stepProgressLine.style.width = '50%';
                else if (currentStep === 3) stepProgressLine.style.width = '100%';
            }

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
        } else {
            // 2-Step Flow (Branch & Service auto-selected in background)
            if (stepProgressLine) {
                stepProgressLine.style.width = currentStep === 3 ? '100%' : '0%';
            }

            if (stepCircle2) {
                if (currentStep === 2) {
                    stepCircle2.className = 'w-8 h-8 rounded-full bg-gradient-to-r from-clinic-primary to-clinic-primary-hover text-white font-black text-xs flex items-center justify-center shadow-xs border-2 border-clinic-primary ring-4 ring-clinic-primary/15 transition-all';
                    stepCircle2.innerHTML = '<span>1</span>';
                    if (stepLabel2) stepLabel2.className = 'text-[10px] font-black text-clinic-primary transition-colors';
                } else {
                    stepCircle2.className = 'w-8 h-8 rounded-full bg-clinic-primary text-white font-bold text-xs flex items-center justify-center shadow-xs transition-all';
                    stepCircle2.innerHTML = '<span class="material-symbols-outlined text-[16px] font-black">check</span>';
                    if (stepLabel2) stepLabel2.className = 'text-[10px] font-bold text-clinic-text transition-colors';
                }
            }

            if (stepCircle3) {
                if (currentStep === 3) {
                    stepCircle3.className = 'w-8 h-8 rounded-full bg-gradient-to-r from-clinic-primary to-clinic-primary-hover text-white font-black text-xs flex items-center justify-center shadow-xs border-2 border-clinic-primary ring-4 ring-clinic-primary/15 transition-all';
                    stepCircle3.innerHTML = '<span>2</span>';
                    if (stepLabel3) stepLabel3.className = 'text-[10px] font-black text-clinic-primary transition-colors';
                } else {
                    stepCircle3.className = 'w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted font-bold text-xs flex items-center justify-center border-2 border-clinic-border transition-all shadow-2xs';
                    stepCircle3.innerHTML = '<span>2</span>';
                    if (stepLabel3) stepLabel3.className = 'text-[10px] font-bold text-clinic-muted transition-colors';
                }
            }
        }

        // 4. Update Summary Bar CTA
        if (currentStep === 1) {
            if (confirmBtnText) confirmBtnText.textContent = t('js.booking.step1_cta', 'Continue to Select Time');
        } else if (currentStep === 2) {
            if (confirmBtnText) confirmBtnText.textContent = t('js.booking.step2_cta', 'Review Booking');
        } else if (currentStep === 3) {
            if (confirmBtnText) confirmBtnText.textContent = document.getElementById('booking-wizard-wrapper')?.dataset.rescheduleId
                ? t('js.booking.step3_reschedule_cta', 'Confirm new time')
                : t('js.booking.step3_cta', 'Continue to Payment');
            populateReviewCard();
        }

        // Scroll to top of viewport on step transition
        const scrollContainer = document.querySelector('main');
        if (scrollContainer) scrollContainer.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // --- Populate Step 3 Review Card ---
    // An online consultation has no service: the review names the consultation itself.
    function reviewServiceTitle() {
        return state.consultationType === 'video_call'
            ? t('js.booking.online_video_title', 'Online Video Consultation')
            : state.serviceTitle;
    }

    function populateReviewCard() {
        if (reviewBranchNameEl) reviewBranchNameEl.textContent = state.branchName;
        if (reviewBranchAddressEl) reviewBranchAddressEl.textContent = state.branchAddress;
        if (reviewServiceTitleEl) reviewServiceTitleEl.textContent = reviewServiceTitle();
        if (reviewServiceDescEl) reviewServiceDescEl.textContent = state.consultationType === 'video_call' ? '' : (state.serviceDescription || '');
        if (reviewDateEl) reviewDateEl.textContent = formatBookingDate(state.dateDayName, state.dateDayNumber, state.date);
        if (reviewTimeEl) reviewTimeEl.textContent = state.time || t('js.booking.fifo_by_arrival', 'By arrival order');
        if (reviewPatientNameEl) reviewPatientNameEl.textContent = state.patientName || (patientNameInput ? patientNameInput.value.trim() : '') || patientFallbackLabel;
        if (reviewPatientPhoneEl) reviewPatientPhoneEl.textContent = state.patientPhone || (patientPhoneInput ? patientPhoneInput.value.trim() : '') || '';
        if (reviewPriceValueEl) reviewPriceValueEl.textContent = String(effectivePrice()); // the card prints the currency itself
        if (summaryPriceEl) summaryPriceEl.textContent = String(effectivePrice());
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
        state.serviceDescription = card.dataset.serviceDescription || '';
        state.servicePrice = parseInt(card.dataset.servicePrice, 10) || 0;
        state.servicePriceFormatted = card.dataset.servicePriceFormatted || `0 ${currencyLabel}`;

        // The "in clinic" card shows the price of the chosen service, not the first one.
        const inClinicCard = document.querySelector('.booking-type-card[data-type-id="in_clinic"]');
        if (inClinicCard) {
            inClinicCard.dataset.price = String(state.servicePrice);
            const inClinicPrice = inClinicCard.querySelector('.type-price-label');
            if (inClinicPrice) inClinicPrice.textContent = `${state.servicePrice.toLocaleString('en-US')} ${currencyLabel}`;
        }

        if (summaryPriceEl) summaryPriceEl.textContent = String(effectivePrice());
        if (reviewPriceValueEl) reviewPriceValueEl.textContent = String(effectivePrice()); // the card prints the currency itself
        if (reviewServiceTitleEl) reviewServiceTitleEl.textContent = reviewServiceTitle();
        if (reviewServiceDescEl) reviewServiceDescEl.textContent = state.consultationType === 'video_call' ? '' : (state.serviceDescription || '');
    }

    // An online consultation has no service and no branch to pick: hide both while it is chosen.
    // The default branch is still sent with the booking, as the clinic's own record.
    function toggleServicesForType(typeId) {
        const isOnline = typeId === 'video_call';
        ['step-service-container', 'step-branch-container', 'review-branch-row'].forEach((id) => {
            document.getElementById(id)?.classList.toggle('hidden', isOnline);
        });
        document.querySelectorAll('[data-guidelines-for]').forEach((block) => {
            block.classList.toggle('hidden', block.dataset.guidelinesFor !== (isOnline ? 'video_call' : 'in_clinic'));
        });
    }
    toggleServicesForType(state.consultationType);

    // 0. Consultation Type Selector Handler (In-Clinic vs Online Video Consultation)
    function handleConsultationTypeSelect(card) {
        if (!card) return;
        const allTypeCards = document.querySelectorAll('.booking-type-card');
        allTypeCards.forEach(c => {
            c.classList.remove('bg-clinic-primary-soft/60', 'border-2', 'border-clinic-primary', 'shadow-xs');
            c.classList.add('bg-clinic-card', 'border-clinic-border');
            const iconBox = c.querySelector('.type-icon-box');
            if (iconBox) {
                iconBox.className = 'type-icon-box w-9 h-9 rounded-xl flex items-center justify-center mb-3 border bg-clinic-primary-soft text-clinic-primary border-clinic-primary/20';
            }
            const priceLabel = c.querySelector('.type-price-label');
            if (priceLabel) {
                priceLabel.className = 'type-price-label text-xs font-black text-clinic-text font-mono';
            }
            const badge = c.querySelector('.type-badge');
            if (badge) {
                badge.className = 'type-badge absolute top-2.5 end-2.5 text-[9px] font-black px-2 py-0.5 rounded-lg bg-clinic-bg-subtle text-clinic-muted border border-clinic-border/60';
            }
        });

        card.classList.remove('bg-clinic-card', 'border-clinic-border');
        card.classList.add('bg-clinic-primary-soft/60', 'border-2', 'border-clinic-primary', 'shadow-xs');
        const activeIcon = card.querySelector('.type-icon-box');
        if (activeIcon) {
            activeIcon.className = 'type-icon-box w-9 h-9 rounded-xl flex items-center justify-center mb-3 border bg-clinic-primary text-white border-clinic-primary shadow-2xs';
        }
        const activePrice = card.querySelector('.type-price-label');
        if (activePrice) {
            activePrice.className = 'type-price-label text-xs font-black text-clinic-primary font-mono';
        }
        const activeBadge = card.querySelector('.type-badge');
        if (activeBadge) {
            activeBadge.className = 'type-badge absolute top-2.5 end-2.5 text-[9px] font-black px-2 py-0.5 rounded-lg bg-clinic-primary text-white shadow-2xs';
        }

        const typeId = card.dataset.typeId || 'in_clinic';
        state.consultationType = typeId;
        wizardWrapper.dataset.visitType = typeId;

        const typePrice = parseInt(card.dataset.price, 10);
        if (typeId === 'video_call' && !isNaN(typePrice) && typePrice > 0) {
            state.servicePrice = typePrice;
            state.servicePriceFormatted = `${typePrice} ${currencyLabel}`;
            if (summaryPriceEl) summaryPriceEl.textContent = String(typePrice);
            if (reviewPriceValueEl) reviewPriceValueEl.textContent = String(effectivePrice()); // the card prints the currency itself
            if (reviewServiceTitleEl) reviewServiceTitleEl.textContent = t('js.booking.online_video_title', 'Online Video Consultation');
            state.serviceDescription = '';
            if (reviewServiceDescEl) reviewServiceDescEl.textContent = '';
        } else if (typeId === 'in_clinic') {
            const activeService = document.querySelector('.booking-service-card[aria-checked="true"]') || document.getElementById('selected-service-auto');
            if (activeService) {
                const sPrice = parseInt(activeService.dataset.servicePrice, 10) || 0;
                state.servicePrice = sPrice;
                state.servicePriceFormatted = activeService.dataset.servicePriceFormatted || `${sPrice} ${currencyLabel}`;
                state.serviceTitle = activeService.dataset.serviceTitle || t('js.booking.in_clinic_title', 'In-Clinic Consultation');
                state.serviceDescription = activeService.dataset.serviceDescription || '';
                if (summaryPriceEl) summaryPriceEl.textContent = String(sPrice);
                if (reviewPriceValueEl) reviewPriceValueEl.textContent = String(effectivePrice()); // the card prints the currency itself
                if (reviewServiceTitleEl) reviewServiceTitleEl.textContent = state.serviceTitle;
                if (reviewServiceDescEl) reviewServiceDescEl.textContent = state.serviceDescription || '';
            }
        }

        toggleServicesForType(typeId);

        // Dynamically reload calendar days & slots for the chosen consultation type
        fetchCalendarDays(state.branchId || (autoBranch ? autoBranch.dataset.branchId : ''));
    }

    // 1. Direct Click Listeners on Initial Branch & Service Cards
    branchCards.forEach((c) => {
        c.addEventListener('click', () => handleBranchSelect(c));
    });
    serviceCards.forEach((c) => {
        c.addEventListener('click', () => handleServiceSelect(c));
    });

    // 2. Global Delegated Click Listener as universal fallback
    document.addEventListener('click', (e) => {
        const typeCard = e.target.closest('.booking-type-card');
        if (typeCard) {
            handleConsultationTypeSelect(typeCard);
            return;
        }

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

        const dateChip = e.target.closest('.booking-date-chip');
        if (dateChip) {
            handleDateSelect(dateChip);
            return;
        }

        const slotBtn = e.target.closest('.booking-slot-btn');
        if (slotBtn) {
            handleSlotSelect(slotBtn);
            return;
        }
    });

    // --- 3. Date Selection Handler ---
    function handleDateSelect(chip) {
        if (!chip) return;
        if (chip.disabled || chip.dataset.isAvailable === 'false') {
            const reason = chip.dataset.statusText || t('js.booking.weekly_off_fallback', 'Clinic weekly day off');
            showToast(t('js.booking.date_unavailable', `This date is unavailable (${reason}). Please pick another available day`, { reason }), 'info');
            return;
        }

        const allDateChips = document.querySelectorAll('.booking-date-chip');
        allDateChips.forEach((c) => {
            if (c.disabled || c.dataset.isAvailable === 'false') return;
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

        // Reset slot selection when date changes so user picks a slot for the selected date
        state.slotId = '';
        state.time = '';
        if (reviewTimeEl) {
            reviewTimeEl.textContent = '--';
        }

        if (reviewDateEl) {
            reviewDateEl.textContent = formatBookingDate(state.dateDayName, state.dateDayNumber, state.date);
        }

        // Dynamically fetch and update slots for the selected date & branch
        fetchSlotsForDate(state.date, state.branchId);
    }

    // --- 4. Time Slot Selection Handler ---
    function handleSlotSelect(btn) {
        if (!btn) return;
        if (btn.disabled) {
            showToast(t('js.booking.slot_already_booked', 'This slot is already booked. Please choose another available time'), 'info');
            return;
        }

        const allSlots = document.querySelectorAll('.booking-slot-btn');
        allSlots.forEach((b) => {
            if (b.disabled) return;
            b.className = 'booking-slot-btn py-2.5 px-1.5 rounded-2xl text-xs font-black transition-all duration-200 flex items-center justify-center gap-1 border active:scale-95 bg-clinic-card border-clinic-border text-clinic-text hover:border-clinic-primary/40 hover:bg-clinic-bg-subtle/60 shadow-2xs cursor-pointer';
            const icon = b.querySelector('.material-symbols-outlined');
            if (icon) {
                icon.classList.remove('text-white');
                icon.classList.add('text-clinic-muted');
            }
        });

        btn.className = 'booking-slot-btn py-2.5 px-1.5 rounded-2xl text-xs font-black transition-all duration-200 flex items-center justify-center gap-1 border active:scale-95 bg-gradient-to-r from-clinic-primary to-clinic-primary-hover text-white border-clinic-primary shadow-xs';
        const activeIcon = btn.querySelector('.material-symbols-outlined');
        if (activeIcon) {
            activeIcon.classList.remove('text-clinic-muted');
            activeIcon.classList.add('text-white');
        }

        state.slotId = btn.dataset.slotId || '';
        state.time = btn.dataset.time || '';

        if (reviewTimeEl) {
            reviewTimeEl.textContent = state.time;
        }
    }

    // A newer choice (another day, branch or visit type) cancels the request still on its way,
    // so a slow older answer can never replace the times of the day the patient picked last.
    let slotsRequest = null;
    let daysRequest = null;

    function showSlotsLoadError(container) {
        if (!container) return;
        container.innerHTML = `<p class="w-full py-3 text-center text-xs font-bold text-clinic-muted">${escapeHtml(t('js.booking.slots_load_failed', 'Could not load the times. Check your connection and pick the day again.'))}</p>`;
    }

    function fetchSlotsForDate(date, branchId) {
        if (!date) return;
        const branchParam = branchId ? `&branch_id=${encodeURIComponent(branchId)}` : '';
        const visitTypeParam = state.consultationType ? `&visit_type=${encodeURIComponent(state.consultationType)}` : '';
        const rescheduleId = document.getElementById('booking-wizard-wrapper')?.dataset.rescheduleId;
        const rescheduleParam = rescheduleId ? `&reschedule_id=${encodeURIComponent(rescheduleId)}` : '';
        slotsRequest?.abort();
        const request = new AbortController();
        slotsRequest = request;
        const container = document.getElementById('time-slots-container');
        if (container) {
            // Placeholder rows while the times load (the old day's times are not tappable meanwhile).
            container.innerHTML = '<div class="dl-sk dl-sk-row w-full" aria-hidden="true"></div><div class="dl-sk dl-sk-row w-full" aria-hidden="true"></div>';
            container.setAttribute('aria-busy', 'true');
        }
        fetch(`/mobile/booking/slots?date=${encodeURIComponent(date)}${branchParam}${visitTypeParam}${rescheduleParam}`, { signal: request.signal })
            .then(res => res.json())
            .then(res => {
                if (request.signal.aborted) return;
                if (res?.status === 'success' && res?.data) {
                    applyFollowupFee(res.data.followup_fee);
                    renderTimeSlots(res.data);
                    showClinicZoneNote(res.clinic_timezone);
                } else {
                    showSlotsLoadError(container);
                }
            })
            .catch((error) => {
                if (error?.name !== 'AbortError') showSlotsLoadError(container);
            })
            .finally(() => {
                if (slotsRequest === request) {
                    slotsRequest = null;
                    container?.removeAttribute('aria-busy');
                }
            });
    }

    function fetchCalendarDays(branchId) {
        const bId = branchId || state.branchId || (autoBranch ? autoBranch.dataset.branchId : '');
        if (!bId) return;
        const visitTypeParam = state.consultationType ? `&visit_type=${encodeURIComponent(state.consultationType)}` : '';
        daysRequest?.abort();
        const request = new AbortController();
        daysRequest = request;
        fetch(`/mobile/booking/calendar-days?branch_id=${encodeURIComponent(bId)}${visitTypeParam}`, { signal: request.signal })
            .then(res => res.json())
            .then(res => {
                if (request.signal.aborted) return;
                if (res?.status === 'success' && Array.isArray(res?.data?.days)) {
                    renderCalendarDays(res.data.days);
                }
            })
            .catch(() => {})
            .finally(() => {
                if (daysRequest === request) daysRequest = null;
            });
    }

    function renderCalendarDays(days) {
        const container = document.getElementById('date-strip-container');
        if (!container || !Array.isArray(days)) return;

        // No bookable days for this type (e.g. online with no online hours): never keep the
        // previous type's days and times on screen, or the patient could pick a time that isn't there.
        if (days.length === 0) {
            container.innerHTML = `<p class="w-full py-3 text-center text-xs font-bold text-clinic-muted">${escapeHtml(t('js.booking.no_days_title', 'No appointments are available for this consultation type right now'))}</p>`;
            state.date = '';
            state.time = '';
            if (reviewDateEl) reviewDateEl.textContent = '';
            renderTimeSlots({ morning: [], evening: [], is_time_slot_enabled: true });
            return;
        }

        let firstAvailableDay = null;
        let html = '';

        days.forEach(day => {
            const dateStr = day.date_string || day.date || '';
            const dayName = day.day_name || '';
            const dayNum = day.day_number || day.dayNum || '';
            const isAvailable = day.is_available ?? true;

            if (isAvailable && !firstAvailableDay) {
                firstAvailableDay = day;
            }

            const isSelected = firstAvailableDay && (firstAvailableDay.date_string === dateStr);

            html += `
                <button type="button" 
                    data-date="${dateStr}" 
                    data-day-name="${dayName}"
                    data-day-number="${dayNum}"
                    data-is-available="${isAvailable ? 'true' : 'false'}"
                    data-status-text="${day.status_text || ''}"
                    ${!isAvailable ? 'disabled' : ''} 
                    class="booking-date-chip flex-shrink-0 w-16 py-3 rounded-2xl flex flex-col items-center justify-center gap-1 transition-all duration-200 cursor-pointer border active:scale-95 ${!isAvailable ? 'bg-clinic-card/40 border-dashed border-clinic-border/60 opacity-40 cursor-not-allowed' : (isSelected ? 'bg-gradient-to-b from-clinic-primary to-clinic-primary-hover text-white border-clinic-primary shadow-xs font-bold' : 'bg-clinic-card border-clinic-border hover:border-clinic-primary/50 text-clinic-text hover:bg-clinic-bg-subtle/60 shadow-2xs')}">
                    <span class="chip-day-label text-[10px] font-bold ${isSelected ? 'text-white/90' : 'text-clinic-muted'}">${dayName}</span>
                    <span class="chip-day-number text-base font-black ${isSelected ? 'text-white' : 'text-clinic-text'} font-mono">${dayNum}</span>
                    <span class="chip-dot w-1.5 h-1.5 rounded-full ${isSelected ? 'bg-white' : ''} mt-0.5"></span>
                </button>
            `;
        });

        container.innerHTML = html;

        if (firstAvailableDay) {
            state.date = firstAvailableDay.date_string;
            state.dateDayName = firstAvailableDay.day_name;
            state.dateDayNumber = firstAvailableDay.day_number;
            if (reviewDateEl) {
                reviewDateEl.textContent = formatBookingDate(state.dateDayName, state.dateDayNumber, state.date);
            }
            fetchSlotsForDate(state.date, state.branchId);
        } else {
            state.date = '';
            renderTimeSlots({ morning: [], evening: [], is_time_slot_enabled: true });
        }
    }

    // A recent visit with this doctor makes the booking a follow-up at the clinic's follow-up fee.
    function effectivePrice() {
        return typeof state.followupFee === 'number' ? state.followupFee : state.servicePrice;
    }

    function applyFollowupFee(fee) {
        const next = typeof fee === 'number' ? fee : null;
        const changed = next !== state.followupFee;
        state.followupFee = next;
        if (summaryPriceEl) summaryPriceEl.textContent = String(effectivePrice());
        if (reviewPriceValueEl) reviewPriceValueEl.textContent = String(effectivePrice());
        if (changed && next !== null) {
            showToast(next > 0
                ? t('js.booking.followup_price', 'This is a follow-up visit: :price').replace(':price', `${next} ${currencyLabel}`)
                : t('js.booking.followup_free', 'This is a free follow-up visit'), 'success');
        }
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    // Times are the clinic's own clock; say so only when this phone is set to another zone.
    function showClinicZoneNote(clinicZone) {
        const container = document.getElementById('time-slots-container');
        if (!container || !clinicZone) return;
        let note = document.getElementById('slots-timezone-note');
        let phoneZone = '';
        try { phoneZone = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) { phoneZone = ''; }
        if (!phoneZone || phoneZone === clinicZone) {
            note?.remove();
            return;
        }
        if (!note) {
            note = document.createElement('p');
            note.id = 'slots-timezone-note';
            note.className = 'mb-2 text-center text-[11px] font-bold text-clinic-muted';
            container.parentNode.insertBefore(note, container);
        }
        note.textContent = t('js.booking.clinic_time_note', 'Times are shown in the clinic\'s local time');
    }

    function renderTimeSlots(data) {
        const container = document.getElementById('time-slots-container');
        if (!container) return;

        const isTimeSlotEnabled = data?.is_time_slot_enabled !== false;
        container.dataset.isTimeSlotEnabled = isTimeSlotEnabled ? 'true' : 'false';

        if (!isTimeSlotEnabled) {
            // Capacity mode: one card per shift with the places left; the patient picks one.
            const shifts = Array.isArray(data?.shifts) ? data.shifts : [];
            container.dataset.hasShifts = shifts.length > 0 ? 'true' : 'false';
            const open = shifts.filter((s) => !s.is_full);
            const wrapper = document.getElementById('booking-wizard-wrapper');
            const keepTime = (wrapper?.dataset.rescheduleTime || '').slice(0, 5);
            const keep = open.find((s) => s.start_time === state.shiftStart)
                || open.find((s) => keepTime && s.start_time <= keepTime && keepTime < s.end_time)
                || (open.length === 1 ? open[0] : null);
            state.shiftStart = keep ? keep.start_time : '';
            state.time = keep ? keep.label : '';
            state.slotId = keep ? `shift:${keep.start_time}` : '';
            if (reviewTimeEl) reviewTimeEl.textContent = state.time || '--';

            const shiftCards = shifts.map((s) => {
                const picked = state.shiftStart === s.start_time;
                const left = s.is_full
                    ? t('js.booking.shift_full', 'Full')
                    : (s.remaining === null || s.remaining === undefined
                        ? t('js.booking.shift_open', 'Open')
                        : t('js.booking.shift_places_left', ':count places left').replace(':count', s.remaining));
                const cls = s.is_full
                    ? 'opacity-50 cursor-not-allowed border-dashed border-clinic-border'
                    : (picked ? 'border-clinic-primary bg-clinic-primary-soft' : 'border-clinic-border/80 bg-clinic-card');
                return `
                    <button type="button" class="booking-shift-btn w-full p-3 rounded-2xl border ${cls} flex items-center justify-between gap-3 text-start"
                        data-shift-start="${s.start_time}" data-shift-label="${s.label}" ${s.is_full ? 'disabled' : ''}>
                        <span class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[18px] ${picked ? 'text-clinic-primary' : 'text-clinic-muted'}">${picked ? 'radio_button_checked' : 'radio_button_unchecked'}</span>
                            <span class="text-xs font-black text-clinic-text whitespace-nowrap">${s.label}</span>
                        </span>
                        <span class="text-[10px] font-black whitespace-nowrap ${s.is_full ? 'text-rose-500' : 'text-emerald-600 dark:text-emerald-400'}">${left}</span>
                    </button>`;
            }).join('');

            container.innerHTML = `
                <div class="p-4 rounded-2xl bg-clinic-card border border-clinic-border/80 shadow-xs space-y-3 select-none">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                                <span class="material-symbols-outlined text-[18px]">schedule</span>
                            </div>
                            <h4 class="text-xs font-black text-clinic-text">${t('js.booking.shift_pick_title', 'Choose your shift')}</h4>
                        </div>
                        <span class="text-[10px] font-black text-emerald-600 bg-emerald-500/10 px-2.5 py-1 rounded-full border border-emerald-500/20">
                            ${fifoLabel}
                        </span>
                    </div>
                    ${shifts.length ? `<div class="space-y-2" id="capacity-shifts-list">${shiftCards}</div>` : `
                        <p class="text-[11px] text-clinic-muted">${t('js.booking.no_slots_title', 'No consultation slots available on this day')}</p>`}
                    <div class="p-3 rounded-xl bg-clinic-bg-subtle/80 border border-clinic-border/50 text-[11px] text-clinic-muted leading-relaxed">
                        <p class="font-medium">
                            ${t('js.booking.fifo_desc_prefix', 'The clinic operates on a ')}<strong class="text-clinic-text font-bold">${t('js.booking.fifo_desc_strong', 'First-Come, First-Served')}</strong>${t('js.booking.fifo_desc_suffix', ' basis.')}
                        </p>
                    </div>
                </div>
            `;
            container.querySelectorAll('.booking-shift-btn:not([disabled])').forEach((btn) => {
                btn.addEventListener('click', () => {
                    state.shiftStart = btn.dataset.shiftStart;
                    renderTimeSlots(data);
                });
            });
            return;
        }

        // Reset slot selection when new slots are rendered for dynamic date
        state.slotId = '';
        state.time = '';
        if (reviewTimeEl) {
            reviewTimeEl.textContent = '--';
        }

        const morningSlots = Array.isArray(data?.morning) ? data.morning : [];
        const eveningSlots = Array.isArray(data?.evening) ? data.evening : [];
        const hasMorning = morningSlots.length > 0;
        const hasEvening = eveningSlots.length > 0;

        let html = '';

        if (hasMorning) {
            html += `
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between px-0.5">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center border border-amber-500/20">
                                <span class="material-symbols-outlined text-[16px]">wb_sunny</span>
                            </div>
                            <span class="text-xs font-black text-clinic-text">${t('js.booking.morning_period', 'Morning Session')}</span>
                        </div>
                        <span class="text-[10px] text-clinic-muted font-bold">${t('js.booking.morning_short', 'AM')}</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2" id="morning-slots-grid">
                        ${renderSlotGridHtml(morningSlots, 'wb_sunny')}
                    </div>
                </div>
            `;
        }

        if (hasEvening) {
            html += `
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between px-0.5">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center border border-indigo-500/20">
                                <span class="material-symbols-outlined text-[16px]">nights_stay</span>
                            </div>
                            <span class="text-xs font-black text-clinic-text">${t('js.booking.evening_period', 'Evening Session')}</span>
                        </div>
                        <span class="text-[10px] text-clinic-muted font-bold">${t('js.booking.evening_short', 'PM')}</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2" id="evening-slots-grid">
                        ${renderSlotGridHtml(eveningSlots, 'nights_stay')}
                    </div>
                </div>
            `;
        }

        if (!hasMorning && !hasEvening) {
            html = `
                <div class="p-4 rounded-2xl bg-clinic-card/60 border border-dashed border-clinic-border text-center space-y-1.5">
                    <span class="material-symbols-outlined text-[24px] text-clinic-muted block mx-auto">event_busy</span>
                    <p class="text-xs font-bold text-clinic-text">${data?.vacation_mode ? escapeHtml(data.vacation_message || '') : t('js.booking.no_slots_title', 'No consultation slots available on this day')}</p>
                    ${data?.vacation_mode ? '' : `<p class="text-[11px] text-clinic-muted">${t('js.booking.no_slots_desc', 'Please select another day from the date strip above')}</p>`}
                </div>
            `;
        }

        container.innerHTML = html;
    }

    // While moving a booking, its current time is picked again when the patient
    // comes back to its day and branch.
    function isRescheduleSlot(slotId) {
        const wrapper = document.getElementById('booking-wizard-wrapper');
        const time = wrapper?.dataset.rescheduleTime;
        if (!time || state.slotId) return false;
        return slotId === time
            && state.date === wrapper.dataset.rescheduleDate
            && String(state.branchId || '') === String(wrapper.dataset.rescheduleBranch || '');
    }

    function renderSlotGridHtml(slots, iconName) {
        return slots.map((slot, index) => {
            const slotId = slot.id || slot.value || slot.time || `slot_${index}`;
            const slotTime = slot.time || '';
            const isAvailable = slot.is_available ?? true;
            const isSelected = isAvailable && (state.slotId === slotId || state.time === slotTime || isRescheduleSlot(slotId));

            if (isSelected) {
                state.slotId = slotId;
                state.time = slotTime;
            }

            const activeClass = isSelected
                ? 'bg-gradient-to-r from-clinic-primary to-clinic-primary-hover text-white border-clinic-primary shadow-xs'
                : 'bg-clinic-card border-clinic-border text-clinic-text hover:border-clinic-primary/40 hover:bg-clinic-bg-subtle/60 shadow-2xs cursor-pointer';

            const disabledClass = !isAvailable
                ? 'bg-clinic-card/40 border-dashed border-clinic-border/60 text-clinic-muted/40 line-through cursor-not-allowed opacity-40'
                : activeClass;

            const iconClass = isSelected ? 'text-white' : 'text-clinic-muted';

            return `
                <button type="button"
                    data-slot-id="${slotId}"
                    data-time="${slotTime}"
                    ${!isAvailable ? 'disabled' : ''}
                    class="booking-slot-btn py-2.5 px-1.5 rounded-2xl text-xs font-black transition-all duration-200 flex items-center justify-center gap-1 border active:scale-95 ${disabledClass}">
                    <span class="material-symbols-outlined text-[14px] shrink-0 ${iconClass}">${iconName}</span>
                    <span class="font-mono whitespace-nowrap">${slotTime}</span>
                </button>
            `;
        }).join('');
    }

    // --- Granular Per-Step Validation & Visual Feedback ---
    function highlightError(element) {
        if (!element) return;
        element.scrollIntoView({ behavior: 'smooth', block: 'center' });
        element.classList.remove('validation-gentle-shake');
        void element.offsetWidth;
        element.classList.add('validation-gentle-shake');
        setTimeout(() => {
            element.classList.remove('validation-gentle-shake');
        }, 1200);
    }

    function validateStep(step) {
        if (step === 1) {
            if (!hasStep1) return true;
            if (!state.branchId) {
                showToast(t('js.booking.select_branch_err', 'Please select your preferred clinic branch first'), 'warning');
                const branchSection = document.getElementById('step-branch-container');
                highlightError(branchSection);
                return false;
            }
            if (!state.serviceId && state.consultationType !== 'video_call') {
                showToast(t('js.booking.select_service_err', 'Please select a consultation or medical service first'), 'warning');
                const serviceSection = document.getElementById('step-service-container');
                highlightError(serviceSection);
                return false;
            }
            return true;
        }

        if (step === 2) {
            // Must satisfy Step 1 first if step 1 exists
            if (hasStep1 && !validateStep(1)) {
                updateStepUI(1);
                return false;
            }

            if (!state.date) {
                showToast(t('js.booking.select_date_err', 'Please select an appointment date to continue'), 'warning');
                const dateStrip = document.getElementById('booking-date-strip') || document.querySelector('.booking-date-chip')?.parentElement;
                highlightError(dateStrip);
                return false;
            }

            const container = document.getElementById('time-slots-container');
            const isTimeSlotEnabled = container ? (container.dataset.isTimeSlotEnabled !== 'false') : true;

            if (isTimeSlotEnabled) {
                const availableSlotBtns = container ? container.querySelectorAll('.booking-slot-btn:not([disabled])') : [];
                if (availableSlotBtns.length === 0) {
                    showToast(t('js.booking.no_slots_day_err', 'Sorry, no slots are available on this day. Please choose another date'), 'warning');
                    const dateStrip = document.getElementById('booking-date-strip') || document.querySelector('.booking-date-chip')?.parentElement;
                    highlightError(dateStrip);
                    return false;
                }

                if (!state.time || !state.slotId || state.time === fifoLabel || state.slotId === 'fifo') {
                    showToast(t('js.booking.select_slot_err', 'Please pick a suitable time slot from the available times to continue'), 'warning');
                    const slotContainer = document.getElementById('time-slots-container') ||
                                          document.getElementById('morning-slots-grid')?.parentElement ||
                                          document.getElementById('evening-slots-grid')?.parentElement ||
                                          document.querySelector('.booking-slot-btn')?.parentElement;
                    highlightError(slotContainer);
                    return false;
                }
            } else {
                // Capacity mode: a shift must be picked (state.shiftStart is set by the shift cards).
                if (!state.shiftStart) {
                    const anyOpen = container ? container.querySelector('.booking-shift-btn:not([disabled])') : null;
                    showToast(anyOpen
                        ? t('js.booking.shift_pick_err', 'Please choose a shift to continue')
                        : t('js.booking.no_slots_day_err', 'Sorry, no slots are available on this day. Please choose another date'), 'warning');
                    highlightError(container);
                    return false;
                }
            }

            const nameVal = patientNameInput ? patientNameInput.value.trim() : '';
            if (!nameVal || nameVal.length < 3) {
                if (patientNameInput) patientNameInput.focus();
                showToast(t('js.booking.invalid_name_err', 'Please enter full patient name (at least 3 characters)'), 'warning');
                highlightError(patientNameInput);
                return false;
            }

            const phoneVal = patientPhoneInput ? patientPhoneInput.value.trim() : '';
            const egPhoneRegex = /^01[0125][0-9]{8}$/;
            if (!phoneVal || !egPhoneRegex.test(phoneVal)) {
                if (patientPhoneInput) patientPhoneInput.focus();
                showToast(t('js.booking.invalid_phone_err', 'Please enter a valid 11-digit Egyptian mobile number starting with 01'), 'warning');
                highlightError(patientPhoneInput);
                return false;
            }

            // Save Inputs to state
            state.patientName = nameVal;
            state.patientPhone = phoneVal;
            state.notes = patientNotesInput ? patientNotesInput.value.trim() : '';

            return true;
        }

        return true;
    }

    // --- 5. Step Indicator Clicks ---
    if (stepIndicator1) {
        stepIndicator1.addEventListener('click', () => {
            if (hasStep1) {
                updateStepUI(1);
            }
        });
    }
    if (stepIndicator2) {
        stepIndicator2.addEventListener('click', () => {
            if (!hasStep1 || validateStep(1)) {
                updateStepUI(2);
            }
        });
    }
    if (stepIndicator3) {
        stepIndicator3.addEventListener('click', () => {
            if (validateStep(1) && validateStep(2)) {
                updateStepUI(3);
            }
        });
    }
    if (editBookingDetailsBtn) {
        editBookingDetailsBtn.addEventListener('click', () => {
            updateStepUI(hasStep1 ? 1 : 2);
        });
    }

    // --- 6. Confirm Booking CTA & Step Transitions ---
    function handleFinalSubmit() {
        if (state.isSubmitting) return;
        if (!validateStep(1) || !validateStep(2)) return;

        state.isSubmitting = true;
        const step3ConfirmBtn = document.getElementById('step-3-confirm-btn');
        if (confirmBtn) confirmBtn.disabled = true;
        if (step3ConfirmBtn) step3ConfirmBtn.disabled = true;

        const originalConfirmHtml = confirmBtn ? confirmBtn.innerHTML : '';
        const originalStep3Html = step3ConfirmBtn ? step3ConfirmBtn.innerHTML : '';

        const spinnerHtml = `
            <span class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
            <span>${t('js.booking.submitting', 'Confirming your appointment...')}</span>
        `;
        if (confirmBtn) confirmBtn.innerHTML = spinnerHtml;
        if (step3ConfirmBtn) step3ConfirmBtn.innerHTML = spinnerHtml;

        // Resolve numeric branch ID to send
        let branchIdToSend = parseInt(state.branchId, 10);
        if (isNaN(branchIdToSend) || branchIdToSend <= 0) {
            branchIdToSend = null;
        }

        // Resolve numeric service ID to send
        let serviceIdToSend = parseInt(state.serviceId, 10);
        if (isNaN(serviceIdToSend) || serviceIdToSend <= 0 || state.consultationType === 'video_call') {
            serviceIdToSend = null;
        }

        const container = document.getElementById('time-slots-container');
        const isTimeSlotEnabled = container ? (container.dataset.isTimeSlotEnabled !== 'false') : true;

        const rescheduleIdForPayload = document.getElementById('booking-wizard-wrapper')?.dataset.rescheduleId;
        const payload = {
            branch_id: branchIdToSend,
            appointment_date: state.date || new Date().toISOString().split('T')[0],
            start_time: isTimeSlotEnabled ? parseTimeTo24H(state.time || state.slotId) : (state.shiftStart || null),
            service_id: serviceIdToSend,
            consultation_type: state.consultationType || (state.serviceId === 'telehealth' ? 'video_call' : (document.getElementById('booking-wizard-wrapper')?.dataset.visitType || 'in_clinic')),
            visit_address: document.getElementById('booking-visit-address')?.value?.trim() || null,
            patient_name: state.patientName || (authUser?.name ?? t('js.booking.patient_clinic_fallback', 'Clinic Patient')),
            patient_phone: state.patientPhone || authUser?.phone || null,
            notes: state.notes || null,
            family_link_id: state.familyLinkId ? Number(state.familyLinkId) : undefined,
            // The booking only becomes real once the patient chooses how to pay (next screen).
            payment_method: rescheduleIdForPayload ? undefined : 'not_chosen',
        };

        const rescheduleId = document.getElementById('booking-wizard-wrapper')?.dataset.rescheduleId;
        const request = rescheduleId
            ? api.post(`/v1/appointments/${encodeURIComponent(rescheduleId)}/reschedule`, payload)
            : api.post('/v1/appointments', payload);
        request
            .then((res) => {
                const bookingCode = res?.booking_code || res?.data?.booking_code || '';
                const appointmentId = res?.data?.id || '';

                try {
                    sessionStorage.setItem('last_booked_appointment', JSON.stringify({
                        booking_code: bookingCode,
                        id: appointmentId,
                        branch_name: state.branchName,
                        branch_address: state.branchAddress,
                        service_title: state.serviceTitle,
                        service_price: typeof state.followupFee === 'number' ? `${state.followupFee} ${currencyLabel}` : state.servicePriceFormatted,
                        date: formatBookingDate(state.dateDayName, state.dateDayNumber, state.date),
                        time: state.time || t('js.booking.fifo_by_arrival', 'By arrival order'),
                        patient_name: state.patientName,
                        patient_phone: state.patientPhone,
                        timestamp: new Date().toISOString()
                    }));
                } catch (e) {
                    console.warn('Could not save booked appointment to sessionStorage', e);
                }

                if (confirmedCodeEl) confirmedCodeEl.textContent = bookingCode;
                if (confirmedBranchNameEl) confirmedBranchNameEl.textContent = state.branchName;
                if (confirmedBranchAddressEl) confirmedBranchAddressEl.textContent = state.branchAddress;
                if (confirmedDateEl) confirmedDateEl.textContent = formatBookingDate(state.dateDayName, state.dateDayNumber, state.date);
                if (confirmedTimeEl) confirmedTimeEl.textContent = state.time || t('js.booking.fifo_by_arrival', 'By arrival order');
                if (confirmedServiceTitleEl) confirmedServiceTitleEl.textContent = state.serviceTitle;
                if (confirmedServicePriceEl) confirmedServicePriceEl.textContent = state.servicePriceFormatted;

                // A reschedule can leave a refund or a difference to pay: show what the server said.
                showToast(rescheduleId
                    ? (res?.message || t('js.booking.booking_confirmed', 'Appointment booked successfully with no conflicts!'))
                    : t('js.booking.slot_held', 'Your time is held. Choose how to pay to complete the booking.'), 'success');

                setTimeout(() => {
                    window.location.href = rescheduleId
                        ? `/mobile/booking/appointment-details?appointment_id=${encodeURIComponent(rescheduleId)}`
                        : `/mobile/booking/payment?booking_code=${encodeURIComponent(bookingCode)}&appointment_id=${encodeURIComponent(appointmentId)}`;
                }, 500);
            })
            .catch((error) => {
                console.error('Booking submission error:', error);
                state.isSubmitting = false;
                if (confirmBtn) {
                    confirmBtn.disabled = false;
                    confirmBtn.innerHTML = originalConfirmHtml;
                }
                if (step3ConfirmBtn) {
                    step3ConfirmBtn.disabled = false;
                    step3ConfirmBtn.innerHTML = originalStep3Html;
                }

                // If validation failed on start_time or appointment_date, smoothly guide user back to step 2
                const validationErrors = error?.errors || error?.data?.errors;
                if (validationErrors?.start_time || validationErrors?.appointment_date) {
                    const errorMsg = validationErrors?.start_time?.[0] || validationErrors?.appointment_date?.[0] || t('js.booking.pick_valid_slot', 'Please choose a valid available time slot to continue.');
                    showToast(errorMsg, 'warning');
                    updateStepUI(2);
                    return;
                }

                const message = error?.message || t('js.booking.submit_error', 'Sorry, an error occurred while confirming your booking. Please check details or choose another slot.');
                showToast(message, 'error');
            });
    }

    function handleNextStep() {
        if (state.isSubmitting) return;

        if (hasStep1 && currentStep === 1) {
            if (!validateStep(1)) return;
            updateStepUI(2);
        } else if (currentStep === 2) {
            if (!validateStep(2)) return;
            updateStepUI(3);
        } else if (currentStep === 3) {
            handleFinalSubmit();
        }
    }

    if (confirmBtn) {
        confirmBtn.addEventListener('click', handleNextStep);
    }

    const step1NextBtn = document.getElementById('step-1-next-btn');
    if (step1NextBtn) {
        step1NextBtn.addEventListener('click', () => {
            if (!validateStep(1)) return;
            updateStepUI(2);
        });
    }

    const step2NextBtn = document.getElementById('step-2-next-btn');
    if (step2NextBtn) {
        step2NextBtn.addEventListener('click', () => {
            if (!validateStep(2)) return;
            updateStepUI(3);
        });
    }

    const step2PrevBtn = document.getElementById('step-2-prev-btn');
    if (step2PrevBtn) {
        step2PrevBtn.addEventListener('click', () => {
            if (hasStep1) {
                updateStepUI(1);
            } else if (window.history.length > 1) {
                window.history.back();
            }
        });
    }

    const step3ConfirmBtn = document.getElementById('step-3-confirm-btn');
    if (step3ConfirmBtn) {
        step3ConfirmBtn.addEventListener('click', handleFinalSubmit);
    }

    const step3PrevBtn = document.getElementById('step-3-prev-btn');
    if (step3PrevBtn) {
        step3PrevBtn.addEventListener('click', () => {
            updateStepUI(2);
        });
    }

    // --- Header Back Button Handler ---
    if (headerBackBtn) {
        headerBackBtn.addEventListener('click', (e) => {
            if (hasStep1 && currentStep > 1) {
                e.preventDefault();
                updateStepUI(currentStep - 1);
            } else if (!hasStep1 && currentStep === 3) {
                e.preventDefault();
                updateStepUI(2);
            } else if (currentStep === 1 || (!hasStep1 && currentStep === 2)) {
                if (window.history.length > 1) {
                    e.preventDefault();
                    window.history.back();
                }
            }
        });
    }

    // Modal Close
    if (successBackdrop) {
        successBackdrop.addEventListener('click', (e) => {
            if (e.target === successBackdrop) {
                successBackdrop.classList.add('hidden');
            }
        });
    }
    if (successCloseBtn) {
        successCloseBtn.addEventListener('click', () => {
            if (successBackdrop) successBackdrop.classList.add('hidden');
        });
    }

    // Initial UI Setup
    updateStepUI(currentStep);
}
