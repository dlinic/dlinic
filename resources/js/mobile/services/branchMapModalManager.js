/**
 * ==============================================================================
 * 🗺️ branchMapModalManager.js — Expandable In-App Google Maps & Directions
 * ==============================================================================
 *
 * Supports native-style bottom sheet snap points (Half ~62% and Fullscreen ~94%),
 * touch/drag gestures, GPS location detection, and live Google Maps route embedding.
 */

import { showToast, clearToasts } from './toastManager.js';
import { t, getLocale } from './i18n.js';

export function initBranchMapModal() {
    const modal = document.getElementById('branch-map-modal');
    const backdrop = document.getElementById('branch-map-backdrop');
    const sheet = document.getElementById('branch-map-sheet');
    const dragHandle = document.getElementById('branch-map-drag-handle');
    const expandBtn = document.getElementById('branch-map-expand-btn');
    const expandIcon = document.getElementById('branch-map-expand-icon');
    const closeBtn = document.getElementById('branch-map-close-btn');

    // Content Elements
    const iconContainerEl = document.getElementById('branch-map-icon-container');
    const iconEl = document.getElementById('branch-map-icon');
    const titleEl = document.getElementById('branch-map-title');
    const addressEl = document.getElementById('branch-map-address');
    const iframeEl = document.getElementById('branch-map-iframe');
    const loaderEl = document.getElementById('branch-map-loader');
    const gpsBtn = document.getElementById('branch-map-gps-btn');
    const gpsBtnText = document.getElementById('branch-map-gps-btn-text');
    const resetBtn = document.getElementById('branch-map-reset-btn');
    const routeInfoEl = document.getElementById('branch-map-route-info');
    const distanceTextEl = document.getElementById('branch-map-distance-text');
    const nativeBtn = document.getElementById('branch-map-native-btn');
    const bookingBtn = document.getElementById('branch-map-booking-btn');

    if (!modal || !sheet || !iframeEl) return;

    let currentBranch = null;
    let isExpanded = false;

    /**
     * Calculate approximate distance between two coordinates in Kilometers (Haversine formula)
     */
    function calculateDistanceKm(lat1, lon1, lat2, lon2) {
        const R = 6371; // Earth's radius in km
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLon = (lon2 - lon1) * Math.PI / 180;
        const a = 
            Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * 
            Math.sin(dLon / 2) * Math.sin(dLon / 2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        return (R * c).toFixed(1);
    }

    /**
     * Load Map Iframe with loading spinner handling
     */
    function loadMapUrl(url) {
        if (loaderEl) {
            loaderEl.style.opacity = '1';
            loaderEl.style.pointerEvents = 'auto';
        }

        iframeEl.onload = () => {
            if (loaderEl) {
                loaderEl.style.opacity = '0';
                loaderEl.style.pointerEvents = 'none';
            }
        };

        iframeEl.src = url;
    }

    /**
     * Set Snap State (Half: 62%, Expanded: 94%)
     */
    function setExpandState(expand) {
        isExpanded = expand;
        if (isExpanded) {
            sheet.style.height = '94%';
            if (expandIcon) expandIcon.textContent = 'close_fullscreen';
            if (expandBtn) expandBtn.title = t('js.map.shrink', 'Collapse Map');
        } else {
            sheet.style.height = '62%';
            if (expandIcon) expandIcon.textContent = 'open_in_full';
            if (expandBtn) expandBtn.title = t('js.map.expand', 'Expand Map to Full Screen');
        }
    }

    /**
     * Toggle Snap State
     */
    function toggleExpandState() {
        setExpandState(!isExpanded);
    }

    /**
     * Set Default Branch Location Map
     */
    function setBranchLocation(branch) {
        currentBranch = branch;
        const lat = branch.lat || 31.2156;
        const lng = branch.lng || 29.9553;

        // Reset Route Info & Buttons
        if (routeInfoEl) routeInfoEl.classList.add('hidden');
        if (resetBtn) resetBtn.classList.add('hidden');
        if (gpsBtnText) gpsBtnText.textContent = t('js.map.directions_btn', 'Directions & Route from Your Location');

        // Load Single Location View
        const embedUrl = `https://maps.google.com/maps?q=${lat},${lng}&hl=${getLocale()}&z=15&output=embed`;
        loadMapUrl(embedUrl);

        // Set Native App Direction Link
        if (nativeBtn) {
            nativeBtn.href = `https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}`;
        }
    }

    /**
     * Open Modal
     */
    function openModal(branchData) {
        if (!branchData) return;
        currentBranch = branchData;

        // 1. Populate Header & Icon
        if (titleEl) titleEl.textContent = branchData.name || t('js.map.branch_fallback', 'Clinic Branch');
        if (addressEl) addressEl.textContent = branchData.address || '';
        if (iconEl) iconEl.textContent = branchData.icon || 'apartment';

        // 2. Icon accent colors
        const isAccent = (branchData.type === 'accent');
        if (iconContainerEl) {
            if (isAccent) {
                iconContainerEl.className = 'w-10 h-10 rounded-2xl bg-clinic-accent-soft text-clinic-accent flex items-center justify-center border border-clinic-accent/25 shrink-0 shadow-2xs';
            } else {
                iconContainerEl.className = 'w-10 h-10 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/25 shrink-0 shadow-2xs';
            }
        }

        // 3. Set Booking Button
        if (bookingBtn) {
            bookingBtn.href = branchData.bookingUrl || `/booking?branch=${branchData.id || ''}`;
        }

        // 4. Default to Half-screen mode
        setExpandState(false);

        // 5. Load Map
        setBranchLocation(branchData);

        // 6. Open Modal Animation
        modal.classList.remove('pointer-events-none', 'opacity-0');
        modal.classList.add('opacity-100');
        modal.setAttribute('aria-hidden', 'false');

        requestAnimationFrame(() => {
            sheet.classList.remove('translate-y-full');
            sheet.classList.add('translate-y-0');
        });
    }

    /**
     * Close Modal
     */
    function closeModal() {
        sheet.classList.remove('translate-y-0');
        sheet.classList.add('translate-y-full');

        setTimeout(() => {
            modal.classList.remove('opacity-100');
            modal.classList.add('opacity-0', 'pointer-events-none');
            modal.setAttribute('aria-hidden', 'true');
            setExpandState(false);
            iframeEl.src = 'about:blank'; // Conserve memory
        }, 250);
    }

    /**
     * Handle Live GPS Route Calculation
     */
    function calculateLiveRoute() {
        if (!currentBranch) return;

        if (gpsBtnText) gpsBtnText.textContent = t('js.map.drawing_route', 'Calculating route...');

        if (!navigator.geolocation) {
            showToast({
                type: 'error',
                title: t('js.map.gps_title', 'GPS Location'),
                message: t('js.map.gps_unsupported', 'Your browser does not support GPS geolocation.')
            });
            if (gpsBtnText) gpsBtnText.textContent = t('js.map.directions_btn', 'Directions & Route from Your Location');
            return;
        }

        showToast({
            type: 'info',
            title: t('js.map.locating_title', 'Locating Your Position'),
            message: t('js.map.locating_desc', 'Fetching your current coordinates to calculate the driving route...'),
            duration: 2500,
            icon: 'my_location'
        });

        navigator.geolocation.getCurrentPosition(
            (position) => {
                const userLat = position.coords.latitude;
                const userLng = position.coords.longitude;

                const branchLat = currentBranch.lat || 31.2156;
                const branchLng = currentBranch.lng || 29.9553;

                // 1. Calculate approximate distance
                const distanceKm = calculateDistanceKm(userLat, userLng, branchLat, branchLng);

                // 2. Load Google Directions Embed
                const directionsUrl = `https://maps.google.com/maps?saddr=${userLat},${userLng}&daddr=${branchLat},${branchLng}&hl=${getLocale()}&output=embed`;
                loadMapUrl(directionsUrl);

                // 3. Update Route Info Badge & Reset Button
                if (distanceTextEl) distanceTextEl.textContent = t('js.map.distance_badge', `Distance: ~${distanceKm} km`, { km: distanceKm });
                if (routeInfoEl) routeInfoEl.classList.remove('hidden');
                if (resetBtn) resetBtn.classList.remove('hidden');

                if (gpsBtnText) gpsBtnText.textContent = t('js.map.recalculate', 'Recalculate Directions');

                // 4. Success Toast Notification
                showToast({
                    type: 'success',
                    title: t('js.map.route_ready_title', 'Route Ready'),
                    message: t('js.map.route_ready_desc', `Route calculated successfully! Estimated distance to the branch is about ${distanceKm} km.`, { km: distanceKm }),
                    duration: 4000,
                    icon: 'directions_car'
                });

                // 5. Update Native Navigation Link
                if (nativeBtn) {
                    nativeBtn.href = `https://www.google.com/maps/dir/?api=1&origin=${userLat},${userLng}&destination=${branchLat},${branchLng}`;
                }
            },
            (error) => {
                console.warn('[GPS Error]', error.message);
                clearToasts(); // Clear locating toast to avoid overlap
                showToast({
                    type: 'warning',
                    title: t('js.map.gps_denied_title', 'Unable to Access Location'),
                    message: t('js.map.gps_denied_desc', 'Please enable GPS permission and allow location access in browser settings to calculate directions.'),
                    duration: 5000,
                    icon: 'location_off'
                });
                if (gpsBtnText) gpsBtnText.textContent = t('js.map.directions_btn', 'Directions & Route from Your Location');
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
        );
    }

    // --- Touch / Drag Gestures Handling ---
    let startY = 0;
    let currentY = 0;
    let isDragging = false;

    if (dragHandle) {
        // Tap to toggle expand
        dragHandle.addEventListener('click', () => {
            toggleExpandState();
        });

        // Touch Drag Start
        dragHandle.addEventListener('touchstart', (e) => {
            startY = e.touches[0].clientY;
            isDragging = true;
        }, { passive: true });

        // Touch Drag Move
        dragHandle.addEventListener('touchmove', (e) => {
            if (!isDragging) return;
            currentY = e.touches[0].clientY;
        }, { passive: true });

        // Touch Drag End
        dragHandle.addEventListener('touchend', () => {
            if (!isDragging) return;
            isDragging = false;
            const diffY = currentY - startY;

            if (diffY < -40) {
                // Swiped UP -> Expand to Fullscreen
                setExpandState(true);
            } else if (diffY > 50) {
                // Swiped DOWN
                if (isExpanded) {
                    // Shrink back to half
                    setExpandState(false);
                } else {
                    // Close sheet
                    closeModal();
                }
            }
        });
    }

    // Bind Event Listeners
    if (expandBtn) expandBtn.addEventListener('click', toggleExpandState);
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (backdrop) backdrop.addEventListener('click', closeModal);
    if (gpsBtn) gpsBtn.addEventListener('click', calculateLiveRoute);
    if (resetBtn) resetBtn.addEventListener('click', () => {
        if (currentBranch) setBranchLocation(currentBranch);
    });

    // Close on Escape Key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('pointer-events-none')) {
            e.preventDefault(); // tells the Android back button the sheet was closed
            closeModal();
        }
    });

    // Delegate Click on Branch Map Buttons
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-branch-map-btn]');
        if (btn) {
            try {
                const rawJson = btn.getAttribute('data-branch-json');
                if (rawJson) {
                    const data = JSON.parse(rawJson);
                    openModal(data);
                }
            } catch (err) {
                console.error('[BranchMapModal] Failed to parse branch data:', err);
            }
        }
    });
}
