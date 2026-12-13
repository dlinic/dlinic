/**
 * ==============================================================================
 * 🎫 ticketScanner.js — reading and checking a patient's ticket QR
 * ==============================================================================
 *
 * The QR holds the booking's details signed by the server ("DLQ1.<data>.<signature>").
 * With the public key kept on the phone, the clinic team can tell a real ticket from a
 * changed or made-up one with no internet.
 */

import { platformCamera } from './nativePlatformAdapter.js';
import { t } from './i18n.js';
import { escapeHtml } from './toastManager.js';
import { todayYmd, wasScannedToday } from './offlineStore.js';

const PREFIX = 'DLQ1';

function fromBase64Url(text) {
    const padded = text.replace(/-/g, '+').replace(/_/g, '/') + '='.repeat((4 - (text.length % 4)) % 4);
    const binary = atob(padded);
    const bytes = new Uint8Array(binary.length);
    for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
    return bytes;
}

async function importKey(spkiBase64) {
    const der = Uint8Array.from(atob(spkiBase64), c => c.charCodeAt(0));
    return crypto.subtle.importKey('spki', der, { name: 'ECDSA', namedCurve: 'P-256' }, false, ['verify']);
}

/**
 * Check a scanned text with no internet.
 * @returns {Promise<{status: 'valid'|'forged'|'not_today'|'other_clinic'|'already'|'plain', payload?: object}>}
 */
export async function verifyTicketOffline(text, staff) {
    const parts = String(text || '').trim().split('.');
    if (parts[0] !== PREFIX) {
        return { status: 'plain' };
    }
    if (!staff?.qr_public_key || !crypto?.subtle) {
        // This phone has not saved the clinic's check key yet (or cannot check signatures).
        return { status: 'no_key' };
    }
    if (parts.length !== 3) {
        return { status: 'forged' };
    }
    let payload;
    try {
        const key = await importKey(staff.qr_public_key);
        const ok = await crypto.subtle.verify(
            { name: 'ECDSA', hash: 'SHA-256' },
            key,
            fromBase64Url(parts[2]),
            new TextEncoder().encode(`${parts[0]}.${parts[1]}`)
        );
        if (!ok) return { status: 'forged' };
        payload = JSON.parse(new TextDecoder().decode(fromBase64Url(parts[1])));
    } catch {
        return { status: 'forged' };
    }

    if (Number(payload.k) !== Number(staff.clinic_id)) return { status: 'other_clinic', payload };
    if (payload.d !== todayYmd()) return { status: 'not_today', payload };
    if (wasScannedToday(payload.i)) return { status: 'already', payload };
    return { status: 'valid', payload };
}

/** Result card for a checked ticket. */
export function renderScanResult(container, result) {
    if (!container) return;
    const tone = {
        valid: 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300',
        forged: 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300',
    }[result.status] || 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300';
    const icon = { valid: 'verified', forged: 'gpp_bad' }[result.status] || 'warning';
    const title = {
        valid: t('offline.valid', 'Valid ticket'),
        forged: t('offline.forged', 'Fake or changed code'),
        not_today: t('offline.not_today', 'This booking is not today (:date)', { date: result.payload?.d || '' }),
        other_clinic: t('offline.other_clinic', 'This booking is not at this clinic'),
        no_key: t('offline.no_key', 'Open the queue page once with internet so this phone can check tickets offline.'),
        already: t('offline.already_scanned', 'This ticket was already scanned'),
        plain: t('offline.old_ticket', 'An older code that cannot be checked offline.'),
    }[result.status];

    const p = result.payload || {};
    const lines = [];
    if (p.n) lines.push(`<div class="text-sm font-black">${escapeHtml(p.n)}</div>`);
    const meta = [];
    if (p.q) meta.push(escapeHtml(t('offline.queue_number', 'Number :number', { number: p.q })));
    if (p.t) meta.push(`<bdi>${escapeHtml(p.t)}</bdi>`);
    if (p.d) meta.push(`<bdi>${escapeHtml(p.d)}</bdi>`);
    if (meta.length) lines.push(`<div class="text-[11px] font-bold opacity-80">${meta.join(' · ')}</div>`);
    if (result.status === 'valid' && result.note) {
        lines.push(`<div class="text-[11px] font-bold">${escapeHtml(result.note)}</div>`);
    }

    container.innerHTML = `
        <div class="mt-1 rounded-2xl border p-3 flex gap-3 items-start ${tone}">
            <span class="material-symbols-outlined text-[24px]" aria-hidden="true">${icon}</span>
            <div class="space-y-1 min-w-0">
                <div class="text-xs font-black">${escapeHtml(title)}</div>
                ${lines.join('')}
            </div>
        </div>`;
}

/**
 * Open the camera full-screen and read one QR.
 * @returns {Promise<string|null>} the text, or null when closed or the camera failed
 */
export function scanTicketQr() {
    return new Promise(resolve => {
        const overlay = document.createElement('div');
        overlay.className = 'fixed inset-0 z-[200] bg-black flex flex-col';
        overlay.innerHTML = `
            <video class="flex-1 w-full object-cover" playsinline muted autoplay></video>
            <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                <div class="w-60 h-60 rounded-3xl border-4 border-white/80"></div>
            </div>
            <button type="button" class="absolute bottom-8 left-1/2 -translate-x-1/2 rounded-2xl bg-white/90 px-6 py-3 text-xs font-black text-slate-900">
                ${escapeHtml(t('offline.close_camera', 'Close camera'))}
            </button>`;
        document.body.appendChild(overlay);
        const video = overlay.querySelector('video');
        let finished = false;
        const finish = value => {
            if (finished) return;
            finished = true;
            try { platformCamera.stopScanning(); } catch (_) {}
            overlay.remove();
            resolve(value);
        };
        overlay.querySelector('button').addEventListener('click', () => finish(null));

        platformCamera.scanQr({ videoElement: video, facingMode: 'environment' }).then(result => {
            if (result?.success && result.code) {
                finish(result.code);
            } else {
                if (result && result.status !== 'cancelled') {
                    import('./toastManager.js').then(m => m.showToast(t('offline.camera_error', 'The camera could not start.'), 'error'));
                }
                finish(null);
            }
        }).catch(() => finish(null));
    });
}
