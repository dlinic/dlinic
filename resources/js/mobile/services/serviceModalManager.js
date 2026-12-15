/**
 * ==============================================================================
 * 🏥 serviceModalManager.js — Doctor Specialized Services Bottom Sheet Controller
 * ==============================================================================
 *
 * Handles smooth bottom sheet opening, populating dynamic medical details,
 * touch swipe-down to dismiss, and seamless booking redirection.
 */

import { t } from './i18n.js';

export function initServiceModal() {
    const modal = document.getElementById('service-modal');
    const backdrop = document.getElementById('service-modal-backdrop');
    const sheet = document.getElementById('service-modal-sheet');
    const closeBtn = document.getElementById('service-modal-close-btn');
    const expandBtn = document.getElementById('service-modal-expand-btn');
    const expandIcon = document.getElementById('service-modal-expand-icon');
    const handle = document.getElementById('service-modal-handle');

    let isExpanded = false;

    function setExpandState(expanded) {
        isExpanded = expanded;
        if (isExpanded) {
            sheet.style.height = '94%';
            if (expandIcon) expandIcon.textContent = 'close_fullscreen';
            if (expandBtn) expandBtn.title = t('js.service_modal.shrink', 'Collapse Sheet');
        } else {
            sheet.style.height = '';
            if (expandIcon) expandIcon.textContent = 'open_in_full';
            if (expandBtn) expandBtn.title = t('js.service_modal.expand', 'Expand Sheet');
        }
    }

    function toggleExpandState() {
        setExpandState(!isExpanded);
    }

    // Content Elements
    const iconEl = document.getElementById('service-modal-icon');
    const iconContainerEl = document.getElementById('service-modal-icon-container');
    const titleEl = document.getElementById('service-modal-title');
    const subtitleEl = document.getElementById('service-modal-subtitle');
    const durationEl = document.getElementById('service-modal-duration');
    const priceEl = document.getElementById('service-modal-price');
    const descEl = document.getElementById('service-modal-description');
    const instructionsListEl = document.getElementById('service-modal-instructions');
    const bookingBtnEl = document.getElementById('service-modal-booking-btn');

    if (!modal || !sheet) return;

    /**
     * Open Modal with Service Data
     */
    function openModal(serviceData) {
        if (!serviceData) return;

        // 1. Populate Header & Icon
        if (titleEl) titleEl.textContent = serviceData.title || '';
        if (subtitleEl) subtitleEl.textContent = serviceData.description || '';
        if (iconEl) iconEl.textContent = serviceData.icon || 'medical_services';

        // 2. Icon color accents
        const isAccent = (serviceData.type === 'accent');
        if (iconContainerEl) {
            if (isAccent) {
                iconContainerEl.className = 'w-11 h-11 rounded-2xl bg-clinic-accent-soft text-clinic-accent flex items-center justify-center border border-clinic-accent/25 shrink-0 shadow-2xs';
            } else {
                iconContainerEl.className = 'w-11 h-11 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/25 shrink-0 shadow-2xs';
            }
        }

        // 3. Populate Meta Badges
        // Only what the clinic set: no made-up duration or price.
        const showMeta = (el, value) => {
            if (el) el.textContent = value || '—';
        };
        showMeta(durationEl, serviceData.duration);
        showMeta(priceEl, serviceData.price);

        // 4. Populate Detailed Description
        if (descEl) descEl.textContent = serviceData.full_description || serviceData.description || '';

        // 5. Populate Instructions
        if (instructionsListEl) {
            instructionsListEl.innerHTML = '';
            const instructions = Array.isArray(serviceData.instructions) ? serviceData.instructions : [];
            if (instructions.length > 0) {
                instructions.forEach(item => {
                    const li = document.createElement('li');
                    li.className = 'flex items-start gap-2 leading-relaxed text-xs text-clinic-text/90 font-medium text-start';
                    li.innerHTML = `
                        <span class="material-symbols-outlined text-[16px] text-amber-500 shrink-0 mt-0.5">check_circle</span>
                        <span>${item}</span>
                    `;
                    instructionsListEl.appendChild(li);
                });
            } else {
                const li = document.createElement('li');
                li.className = 'text-clinic-muted text-xs';
                li.textContent = t('js.service_modal.no_instructions', 'No special preparation instructions required for this service.');
                instructionsListEl.appendChild(li);
            }
        }

        // 6. Populate Booking URL
        if (bookingBtnEl) {
            const clinicParam = serviceData.clinic_id ? `&clinic_id=${serviceData.clinic_id}` : '';
            bookingBtnEl.href = serviceData.booking_url || `/mobile/booking?service_id=${serviceData.id || ''}${clinicParam}`;
        }

        // 7. Show with Animation
        modal.classList.remove('pointer-events-none', 'opacity-0');
        modal.classList.add('opacity-100');
        modal.setAttribute('aria-hidden', 'false');

        requestAnimationFrame(() => {
            sheet.classList.remove('translate-y-full');
            sheet.classList.add('translate-y-0');
        });
    }

    /**
     * Close Modal with Animation
     */
    function closeModal() {
        sheet.classList.remove('translate-y-0');
        sheet.classList.add('translate-y-full');

        setTimeout(() => {
            modal.classList.remove('opacity-100');
            modal.classList.add('opacity-0', 'pointer-events-none');
            modal.setAttribute('aria-hidden', 'true');
            setExpandState(false);
        }, 250);
    }

    // Touch Drag handling for smooth dismiss & expand
    let startY = 0;
    let currentY = 0;
    let isDragging = false;

    if (handle) {
        handle.addEventListener('click', () => {
            toggleExpandState();
        });

        handle.addEventListener('touchstart', (e) => {
            startY = e.touches[0].clientY;
            isDragging = true;
        }, { passive: true });

        handle.addEventListener('touchmove', (e) => {
            if (!isDragging) return;
            currentY = e.touches[0].clientY;
        }, { passive: true });

        handle.addEventListener('touchend', () => {
            if (!isDragging) return;
            isDragging = false;
            const diffY = currentY - startY;
            if (diffY > 50) {
                if (isExpanded) {
                    setExpandState(false);
                } else {
                    closeModal();
                }
            } else if (diffY < -40 && !isExpanded) {
                setExpandState(true);
            }
        });
    }

    // Bind Expand Button, Close Button & Backdrop Clicks
    if (expandBtn) expandBtn.addEventListener('click', toggleExpandState);
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (backdrop) backdrop.addEventListener('click', closeModal);

    // Close on Escape Key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('pointer-events-none')) {
            e.preventDefault(); // tells the Android back button the sheet was closed
            closeModal();
        }
    });

    // Delegate Click on Service Cards or Details Buttons
    document.addEventListener('click', (e) => {
        // If clicking a booking link or other action button, don't open modal
        if (e.target.closest('a') || (e.target.closest('button') && !e.target.closest('[data-open-service-details]'))) {
            return;
        }

        const card = e.target.closest('[data-service-card]');
        if (card) {
            try {
                const rawJson = card.getAttribute('data-service-json');
                if (rawJson) {
                    const data = JSON.parse(rawJson);
                    openModal(data);
                }
            } catch (err) {
                console.error('[ServiceModal] Failed to parse service data:', err);
            }
        }
    });

    // Also listen to custom event
    document.addEventListener('openServiceModal', (e) => {
        if (e.detail) openModal(e.detail);
    });
}
