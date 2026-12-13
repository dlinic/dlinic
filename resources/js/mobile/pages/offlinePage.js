/**
 * ==============================================================================
 * 📴 offlinePage.js — the page shown when the app has no internet
 * ==============================================================================
 *
 * Patient: their upcoming bookings saved on the phone, each with its ticket QR.
 * Clinic team: scan a patient's ticket, check it with no internet, and keep the
 * check-in until the internet is back.
 */

import { t } from '../services/i18n.js';
import { escapeHtml } from '../services/toastManager.js';
import {
    getSnapshot, getPendingCheckIns, queueOfflineCheckIn, markScannedToday, currentIdentity, todayYmd,
} from '../services/offlineStore.js';
import { scanTicketQr, verifyTicketOffline, renderScanResult } from '../services/ticketScanner.js';

function formatSavedAt(iso) {
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) return '';
    return date.toLocaleString(document.documentElement.lang === 'ar' ? 'ar-EG' : 'en-GB', {
        day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit',
    });
}

async function qrSvg(text) {
    const { BrowserQRCodeSvgWriter } = await import('@zxing/browser');
    const svg = new BrowserQRCodeSvgWriter().write(text, 220, 220);
    svg.setAttribute('class', 'mx-auto bg-white rounded-xl');
    return svg;
}

async function renderBookings(snapshot) {
    const section = document.getElementById('offline-patient');
    const list = document.getElementById('offline-bookings');
    if (!section || !list) return;
    section.classList.remove('hidden');
    document.getElementById('offline-saved-at').textContent = snapshot.saved_at
        ? t('offline.last_updated', 'Last updated: :time', { time: formatSavedAt(snapshot.saved_at) })
        : '';

    // Only what is still ahead: a booking drops off once its time is over (the copy may be hours old).
    const now = new Date();
    const today = todayYmd();
    const hhmm = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
    const bookings = (snapshot.bookings || []).filter(b => !b.date || b.date > today
        || (b.date === today && (b.ends || b.time || '99:99') > hhmm));
    if (!bookings.length) {
        list.innerHTML = `<p class="rounded-2xl border border-dashed border-clinic-border p-4 text-center text-xs font-bold text-clinic-muted">${escapeHtml(t('offline.no_bookings', 'No bookings are saved on this phone.'))}</p>`;
        return;
    }

    list.innerHTML = '';
    for (const b of bookings) {
        const card = document.createElement('article');
        card.className = 'rounded-3xl border border-clinic-border bg-clinic-card p-4 space-y-3';
        const when = [b.date ? `<bdi>${escapeHtml(b.date)}</bdi>` : '', b.time ? `<bdi>${escapeHtml(b.time)}</bdi>` : '']
            .filter(Boolean).join(' · ');
        card.innerHTML = `
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <div class="text-sm font-black text-clinic-text">${escapeHtml(b.doctor || b.clinic || '')}</div>
                    <div class="text-[11px] font-bold text-clinic-muted">${escapeHtml([b.clinic, b.branch].filter(Boolean).join(' - '))}</div>
                    ${b.for_member ? `<div class="text-[11px] font-black text-clinic-primary">${escapeHtml(t('offline.for_member', 'For :name', { name: b.for_member }))}</div>` : ''}
                </div>
                ${b.queue_number ? `<span class="shrink-0 rounded-xl bg-clinic-primary/10 px-2.5 py-1 text-[11px] font-black text-clinic-primary">${escapeHtml(t('offline.queue_number', 'Number :number', { number: b.queue_number }))}</span>` : ''}
            </div>
            <div class="text-xs font-black text-clinic-text">${when}</div>
            ${b.service ? `<div class="text-[11px] font-bold text-clinic-muted">${escapeHtml(b.service)}</div>` : ''}
            <div data-qr></div>`;
        list.appendChild(card);

        const qrHolder = card.querySelector('[data-qr]');
        if (b.qr) {
            try {
                qrHolder.appendChild(await qrSvg(b.qr));
                const hint = document.createElement('p');
                hint.className = 'text-center text-[11px] font-bold text-clinic-muted mt-2';
                hint.textContent = t('offline.show_code', 'Show this code at reception');
                qrHolder.appendChild(hint);
            } catch {
                qrHolder.remove();
            }
        } else if (b.awaiting_approval) {
            qrHolder.className = 'rounded-2xl bg-amber-50 dark:bg-amber-500/10 p-3 text-center text-[11px] font-black text-amber-700 dark:text-amber-300';
            qrHolder.textContent = t('offline.awaiting_approval', 'Waiting for the clinic to approve');
        }
    }
}

function renderPending() {
    const box = document.getElementById('offline-pending');
    const list = document.getElementById('offline-pending-list');
    if (!box || !list) return;
    const identity = currentIdentity();
    const pending = getPendingCheckIns().filter(p => !identity || identity === 'guest' || p.identity === identity);
    box.classList.toggle('hidden', pending.length === 0);
    list.innerHTML = pending.map(p => `
        <li class="flex items-center justify-between rounded-xl bg-white/70 dark:bg-slate-900/40 px-3 py-2 text-[11px] font-bold text-clinic-text">
            <span>${escapeHtml(p.name || '')}</span>
            <span class="text-clinic-muted">${p.queueNumber ? escapeHtml(t('offline.queue_number', 'Number :number', { number: p.queueNumber })) : (p.time ? `<bdi>${escapeHtml(p.time)}</bdi>` : '')}</span>
        </li>`).join('');
}

function setupStaff(snapshot) {
    const staff = snapshot.staff;
    if (!staff?.can_check_in) return;
    document.getElementById('offline-staff')?.classList.remove('hidden');
    renderPending();

    const result = document.getElementById('offline-scan-result');
    document.getElementById('offline-scan')?.addEventListener('click', async () => {
        const code = await scanTicketQr();
        if (!code) return;
        const outcome = await verifyTicketOffline(code, staff);
        if (outcome.status === 'valid') {
            markScannedToday(outcome.payload.i);
            queueOfflineCheckIn({
                appointmentId: outcome.payload.i,
                code,
                name: outcome.payload.n,
                queueNumber: outcome.payload.q,
                time: outcome.payload.t,
            });
            outcome.note = t('offline.saved_for_sync', 'Their check-in will be sent once you are back online.');
            renderPending();
        }
        renderScanResult(result, outcome);
    });
}

export function initOfflinePage() {
    const root = document.getElementById('offline-page-root');
    if (!root || root.dataset.ready) return;
    root.dataset.ready = '1';

    // The page the user was trying to open (same site only); home when unknown.
    const wanted = new URLSearchParams(location.search).get('return') || '';
    const target = /^\/(?!\/)/.test(wanted) && !/^\/mobile\/(logout|set-locale)/.test(wanted) ? wanted
        : (location.pathname === '/mobile/offline' ? '/mobile/home' : location.href);
    const goBack = () => { location.href = target; };
    document.getElementById('offline-retry')?.addEventListener('click', goBack);
    // Back online: open the page the user asked for.
    window.addEventListener('online', () => setTimeout(goBack, 600));

    const snapshot = getSnapshot();
    if (!snapshot) return;
    if (snapshot.kind === 'staff') setupStaff(snapshot);
    if (snapshot.kind === 'patient') renderBookings(snapshot);
}
