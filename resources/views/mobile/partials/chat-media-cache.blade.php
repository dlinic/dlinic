@php
    $__mcCacheStaff = auth('staff')->user();
    $__mcCachePatient = auth('patient')->user();
    $__mcCacheClinicId = (int) ($__mcCacheStaff?->clinic_id ?? $__mcCachePatient?->clinic_id ?? session('active_clinic_id') ?? ($data['clinic_id'] ?? 0));
    $__mcCacheScope = $__mcCacheStaff
        ? 'c'.$__mcCacheClinicId.'_s'.$__mcCacheStaff->id
        : ($__mcCachePatient ? 'c'.$__mcCacheClinicId.'_p'.$__mcCachePatient->id : 'c'.$__mcCacheClinicId.'_guest');
@endphp
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    const CACHE_SCOPE = @json($__mcCacheScope);
    if (window.MyClinicChatMedia) {
        if (typeof window.MyClinicChatMedia.setScope === 'function') {
            window.MyClinicChatMedia.setScope(CACHE_SCOPE);
        }
        return;
    }

    const DB_NAME = 'MyClinicChatMediaV1';
    const STORE_NAME = 'attachments';
    const memoryRequests = new Map();
    const confirmedMessages = new Set();
    let activeScope = CACHE_SCOPE;
    let dbPromise = null;

    function openMediaDb() {
        if (!('indexedDB' in window)) return Promise.resolve(null);
        if (dbPromise) return dbPromise;
        dbPromise = new Promise(resolve => {
            try {
                const req = indexedDB.open(DB_NAME, 1);
                req.onupgradeneeded = event => {
                    const db = event.target.result;
                    if (!db.objectStoreNames.contains(STORE_NAME)) {
                        db.createObjectStore(STORE_NAME, { keyPath: 'key' });
                    }
                };
                req.onsuccess = () => {
                    const db = req.result;
                    db.onclose = () => { dbPromise = null; };
                    resolve(db);
                };
                req.onerror = () => {
                    dbPromise = null;
                    resolve(null);
                };
            } catch (e) {
                dbPromise = null;
                resolve(null);
            }
        });
        return dbPromise;
    }

    function extractMessageId(url, explicitId = null) {
        if (explicitId) return String(explicitId);
        if (!url) return null;
        const match = String(url).match(/\/(?:attachments|messages)\/(\d+)/);
        return match ? match[1] : null;
    }

    function storageKey(messageId, url) {
        const id = extractMessageId(url, messageId);
        const suffix = id ? `msg_${id}` : `url_${String(url || '')}`;
        return `${activeScope}_${suffix}`;
    }

    async function readFromDb(key) {
        const db = await openMediaDb();
        if (!db) return null;
        return new Promise(resolve => {
            try {
                const tx = db.transaction(STORE_NAME, 'readonly');
                const store = tx.objectStore(STORE_NAME);
                const req = store.get(key);
                req.onsuccess = () => resolve(req.result || null);
                req.onerror = () => resolve(null);
            } catch (e) {
                resolve(null);
            }
        });
    }

    async function writeToDb(key, payload) {
        const db = await openMediaDb();
        if (!db) return false;
        return new Promise(resolve => {
            try {
                const tx = db.transaction(STORE_NAME, 'readwrite');
                const store = tx.objectStore(STORE_NAME);
                store.put({
                    key,
                    dataUrl: payload.dataUrl,
                    filename: payload.filename || null,
                    mimeType: payload.mimeType || null,
                    savedAt: Date.now(),
                });
                tx.oncomplete = () => resolve(true);
                tx.onerror = () => resolve(false);
                tx.onabort = () => resolve(false);
            } catch (e) {
                resolve(false);
            }
        });
    }

    function fileToDataUrl(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = () => resolve(reader.result);
            reader.onerror = reject;
            reader.readAsDataURL(file);
        });
    }

    async function sendAck(confirmUrl, headers, messageId) {
        const ackKey = `${activeScope}_${String(messageId)}`;
        if (!confirmUrl || confirmedMessages.has(ackKey)) return;
        confirmedMessages.add(ackKey);
        try {
            const res = await fetch(confirmUrl, {
                method: 'POST',
                headers,
                credentials: 'same-origin',
            });
            if (!res.ok) {
                confirmedMessages.delete(ackKey);
            }
        } catch (e) {
            confirmedMessages.delete(ackKey);
        }
    }

    window.MyClinicChatMedia = {
        extractMessageId,
        setScope(scope) {
            if (scope) activeScope = String(scope);
        },
        async getCachedEntry(messageId, url = null) {
            return readFromDb(storageKey(messageId, url));
        },
        async cacheLocalFile(messageId, file, url = null) {
            if (!messageId || !file) return false;
            try {
                const dataUrl = await fileToDataUrl(file);
                return await writeToDb(storageKey(messageId, url), {
                    dataUrl,
                    filename: file.name || 'attachment',
                    mimeType: file.type || 'application/octet-stream',
                });
            } catch (e) {
                return false;
            }
        },
        async fetchAndCache({ url, messageId = null, headers = {}, credentials = 'same-origin', confirmUrl = null, isRecipient = false, isPurged = false }) {
            if (!url) throw new Error(@json(__('mobile.telehealth.chat.file_url_unavailable')));
            if (url.startsWith('data:') || url.startsWith('blob:')) return url;

            const resolvedId = extractMessageId(url, messageId);
            const key = storageKey(resolvedId, url);

            const cached = await readFromDb(key);
            if (cached?.dataUrl) {
                if (isRecipient && confirmUrl && !isPurged) {
                    sendAck(confirmUrl, headers, resolvedId);
                }
                return cached.dataUrl;
            }

            if (isPurged) {
                throw new Error(@json(__('mobile.telehealth.chat.attachment_purged')));
            }

            if (memoryRequests.has(key)) return memoryRequests.get(key);

            const request = (async () => {
                const safeUrl = new URL(url, window.location.href);
                safeUrl.searchParams.set('format', 'json');
                const response = await fetch(safeUrl.toString(), { headers, credentials });
                const data = await response.json().catch(() => ({}));
                // Large files are not sent as JSON: download the raw file from the same address.
                if (response.status === 413 && data.raw) {
                    const raw = await fetch(new URL(url, window.location.href).toString(), { headers, credentials });
                    if (!raw.ok) {
                        throw new Error(@json(__('mobile.telehealth.chat.attachment_load_failed')));
                    }
                    const blob = await raw.blob();
                    data.success = true;
                    data.data_url = await fileToDataUrl(blob);
                    data.mime_type = blob.type || null;
                }
                if (!data.success || !data.data_url) {
                    throw new Error(data.message || @json(__('mobile.telehealth.chat.attachment_load_failed')));
                }

                // Persist to IndexedDB first; only send server purge ACK if local storage succeeded.
                const storedLocally = await writeToDb(key, {
                    dataUrl: data.data_url,
                    filename: data.filename || null,
                    mimeType: data.mime_type || null,
                });

                if (storedLocally && isRecipient && confirmUrl) {
                    await sendAck(confirmUrl, headers, resolvedId);
                }

                return data.data_url;
            })();

            memoryRequests.set(key, request);
            try {
                return await request;
            } finally {
                memoryRequests.delete(key);
            }
        },
    };
})();
</script>
