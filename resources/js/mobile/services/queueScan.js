/**
 * "Scan patient code" on the queue page.
 * Online: the patient is checked in at once.
 * Offline (or the request cannot get through): the ticket is checked on the phone and the
 * check-in waits for the internet.
 */

import { t } from './i18n.js';
import { showToast } from './toastManager.js';
import { getSnapshot, queueOfflineCheckIn, markScannedToday } from './offlineStore.js';
import { scanTicketQr, verifyTicketOffline } from './ticketScanner.js';

async function checkInOffline(code) {
    const staff = getSnapshot()?.staff;
    const outcome = await verifyTicketOffline(code, staff);
    const name = outcome.payload?.n || '';
    switch (outcome.status) {
        case 'valid':
            markScannedToday(outcome.payload.i);
            queueOfflineCheckIn({
                appointmentId: outcome.payload.i,
                code,
                name,
                queueNumber: outcome.payload.q,
                time: outcome.payload.t,
            });
            showToast({
                type: 'success',
                duration: 6000,
                title: t('offline.valid', 'Valid ticket'),
                message: `${name}${outcome.payload.q ? ` — ${t('offline.queue_number', 'Number :number', { number: outcome.payload.q })}` : ''}. ${t('offline.saved_for_sync', 'Their check-in will be sent once you are back online.')}`,
            });
            break;
        case 'forged':
            showToast({ type: 'error', duration: 7000, message: t('offline.forged', 'Fake or changed code') });
            break;
        case 'not_today':
            showToast({ type: 'warning', duration: 7000, message: `${name}: ${t('offline.not_today', 'This booking is not today (:date)', { date: outcome.payload.d })}` });
            break;
        case 'no_key':
            showToast({ type: 'warning', duration: 9000, message: t('offline.no_key', 'Open the queue page once with internet so this phone can check tickets offline.') });
            break;
        case 'other_clinic':
            showToast({ type: 'warning', duration: 7000, message: t('offline.other_clinic', 'This booking is not at this clinic') });
            break;
        case 'already':
            showToast({ type: 'info', duration: 6000, message: `${name}: ${t('offline.already_scanned', 'This ticket was already scanned')}` });
            break;
        default:
            showToast({ type: 'warning', duration: 8000, message: t('offline.old_ticket', 'An older code that cannot be checked offline.') });
    }
}

export async function scanPatientForCheckIn() {
    const code = await scanTicketQr();
    if (!code) return;

    if (!navigator.onLine) {
        await checkInOffline(code);
        return;
    }

    let response;
    try {
        response = await fetch('/mobile/doctor-admin/queue/scan', {
            method: 'POST',
            offlineHandled: true,
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            },
            body: JSON.stringify({ code }),
        });
    } catch {
        // The connection dropped on the way: check it here and send it later.
        await checkInOffline(code);
        return;
    }

    const body = await response.json().catch(() => ({}));
    if (response.ok) {
        const name = body?.data?.patient_name || '';
        showToast({
            type: 'success',
            message: body.code === 'ALREADY_CHECKED_IN'
                ? body.message
                : t('offline.checked_in', ':name is checked in', { name }),
        });
        if (body.code !== 'ALREADY_CHECKED_IN') setTimeout(() => location.reload(), 900);
    } else {
        showToast({ type: 'error', duration: 7000, message: body.message || t('offline.forged', 'Fake or changed code') });
    }
}
